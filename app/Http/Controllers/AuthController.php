<?php

namespace App\Http\Controllers;

use App\Game\GameManager;
use App\Game\PlayerAccounts;
use App\Mail\ConfirmAddress;
use App\Models\User;
use App\Support\Audit;
use App\Support\BotCheck;
use App\Support\SiteUrl;
use App\Support\Settings;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/** Signing in, registering and a forgotten password. One e-mail address and password for the website and the game. */
class AuthController extends Controller
{
    /** Wrong passwords one account takes in an hour, whatever addresses they come from; then it waits. */
    private const TRIES_PER_ACCOUNT = 20;

    public function __construct(private PlayerAccounts $players, private GameManager $game) {}

    private function passwordRules(): array
    {
        return \App\Support\PasswordPolicy::rules($this->players->maxPasswordLength());
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        // One address is slowed by throttle:sign-in; guesses spread over many addresses are counted per account here.
        // The same answer for an address nobody registered, so this tells nobody which accounts exist.
        $tries = 'sign-in-account:'.hash('sha256', strtolower(trim($data['email'])));
        if (RateLimiter::tooManyAttempts($tries, self::TRIES_PER_ACCOUNT)) {
            Audit::log('Sign-in refused: too many wrong passwords', ['account' => strtolower(trim($data['email']))]);
            return back()->withInput($request->only('email'))->withErrors(['email' => __('Too many wrong passwords for this account. Try again in :minutes minutes, or choose a new password with "Forgot your password?".', ['minutes' => (int) ceil(RateLimiter::availableIn($tries) / 60)])]);
        }
        if (! $this->players->signIn($data['email'], $data['password'], $request->boolean('remember'))) {
            RateLimiter::hit($tries, 3600);
            Audit::log('Sign-in failed', ['account' => strtolower(trim($data['email']))]);
            return back()->withInput($request->only('email'))->withErrors(['email' => __('The e-mail address or the password is not right.')]);
        }
        RateLimiter::clear($tries);
        $request->session()->regenerate();
        if ($request->user()->isAdmin()) {
            Audit::log('Team member signed in', ['rank' => $request->user()->rankName()]);
        }
        $request->user()->forceFill(['last_seen_at' => now()])->save();

        return redirect()->intended(route('account'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function showRegister()
    {
        abort_unless(Settings::get('site.registration'), 404);
        return view('auth.register');
    }

    public function register(Request $request)
    {
        abort_unless(Settings::get('site.registration'), 404);
        // Programs first (App\Support\BotCheck), before the database is asked anything
        if ($problem = BotCheck::problem($request)) {
            return back()->withInput($request->except('password', 'password_confirmation', BotCheck::TRAP))->withErrors(['bot' => $problem]);
        }
        if (BotCheck::dayIsFull($request)) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['bot' => __('No more accounts can be made from your network today. Please try again tomorrow.')]);
        }
        $data = $request->validate([
            'name'     => ['required', 'string', 'min:3', 'max:24', 'regex:/^[A-Za-z0-9_]+$/', 'unique:users,name'],
            // With the confirmation mail on, a taken address gets the same answer as a new one (and its owner a mail)
            'email'    => ['required', 'email:rfc', 'max:255', ...(Settings::get('site.confirm_email') ? [] : ['unique:users,email'])],
            'password' => $this->passwordRules(),
            'rules'    => ['accepted'],
        ], ['name.regex' => __('The name may have letters, digits and the underscore only.')]);

        if (Settings::get('site.confirm_email')) {
            return $this->askToConfirm($request, $data);
        }

        try {
            $user = $this->players->register($data['name'], $data['email'], $data['password']);
        } catch (RuntimeException $e) {
            return back()->withInput($request->except('password', 'password_confirmation'))->withErrors(['email' => $e->getMessage()]);
        }
        BotCheck::count($request);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('account')->with('status', __('Welcome! Your account is ready: sign in to the game with the same e-mail address and password.'));
    }

    /**
     * With "confirm the e-mail address" on, nothing is made yet: what was typed waits for a day, sealed, under a key
     * only the e-mail holds. The game needs the password itself to make its account, so it waits too (encrypted).
     */
    private function askToConfirm(Request $request, array $data)
    {
        $said = redirect()->route('login')->with('status', __('Almost there: we sent a link to :email. Open it within a day and your account is made.', ['email' => strtolower($data['email'])]));
        try {
            $taken = User::where('email', strtolower($data['email']))->exists() || $this->game->driver()->accounts()->find($data['email']) !== null;
        } catch (Throwable $e) {
            report($e);
            $taken = false;   // the game server is asked again when the link is opened
        }
        if ($taken) {
            BotCheck::count($request);
            // At most one such mail an hour per address, so the form cannot be used to fill somebody's inbox
            if (Cache::add('already-mail:'.hash('sha256', strtolower($data['email'])), 1, 3600)) {
                rescue(fn () => Mail::to(strtolower($data['email']))->send(new \App\Mail\AlreadyRegistered(SiteUrl::to(route('login', [], false)), SiteUrl::to(route('password.request', [], false)))));
            }
            return $said;
        }

        $token = Str::random(56);
        $key = 'sign-up:'.hash('sha256', $token);
        Cache::put($key, Crypt::encrypt(['name' => $data['name'], 'email' => strtolower($data['email']), 'password' => $data['password']]), now()->addDay());
        try {
            Mail::to($data['email'])->send(new ConfirmAddress($data['name'], SiteUrl::to(route('register.confirm', $token, false))));
        } catch (Throwable $e) {
            report($e);
            Cache::forget($key);
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => __('The e-mail with your confirmation link could not be sent. Please try again later.')]);
        }
        BotCheck::count($request);

        return $said;
    }

    /** The link from the e-mail: now the two accounts are made. */
    public function confirm(Request $request, string $token)
    {
        abort_unless(Settings::get('site.registration'), 404);
        $sealed = Cache::pull('sign-up:'.hash('sha256', $token));
        try {
            $data = $sealed ? Crypt::decrypt($sealed) : null;
        } catch (Throwable) {
            $data = null;
        }
        if (! $data) {
            return redirect()->route('login')->withErrors(['email' => __('This link was used already or is older than a day. If you confirmed before, sign in; otherwise create the account again.')]);
        }
        if (User::where('email', $data['email'])->orWhere('name', $data['name'])->exists()) {
            return redirect()->route('login')->withErrors(['email' => __('This account exists already. Sign in with your e-mail address and password.')]);
        }

        try {
            $user = $this->players->register($data['name'], $data['email'], $data['password']);
        } catch (RuntimeException $e) {
            return redirect()->route('register')->withErrors(['email' => $e->getMessage()]);
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('account')->with('status', __('Welcome! Your account is ready: sign in to the game with the same e-mail address and password.'));
    }

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function forgot(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink(['email' => strtolower($request->input('email'))]);

        // The same words whether or not the address is known
        return back()->with('status', __('If there is an account with this address, a link to choose a new password is on its way.'));
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate(['token' => ['required'], 'email' => ['required', 'email'], 'password' => $this->passwordRules()]);
        $error = null;
        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) use (&$error) {
            try {
                $this->players->changePassword($user, $password);
                event(new PasswordReset($user));
                Audit::log('Password set by a link from the mail', ['account' => $user->email]);
            } catch (RuntimeException $e) {
                $error = $e->getMessage();
            }
        });
        if ($error || $status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors(['email' => $error ?: __($status)]);
        }

        return redirect()->route('login')->with('status', __('Your new password is set, for the website and the game.'));
    }
}

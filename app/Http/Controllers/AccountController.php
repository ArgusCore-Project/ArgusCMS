<?php

namespace App\Http\Controllers;

use App\Game\PlayerAccounts;
use App\Models\Realm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password as PasswordRule;
use RuntimeException;
use Throwable;

/** The signed-in player's own pages. Modules add theirs to the "account" menu. */
class AccountController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $account = $user->gameAccount();

        // The player's characters, realm by realm; a realm whose database is away is named, not hidden
        $realms = Realm::shown()->get()->map(function (Realm $realm) use ($account) {
            try {
                return ['realm' => $realm, 'characters' => $account ? $realm->characterStore()->ofAccount($account) : collect(), 'error' => false];
            } catch (Throwable $e) {
                report($e);
                return ['realm' => $realm, 'characters' => collect(), 'error' => true];
            }
        });

        return view('account.index', ['user' => $user, 'account' => $account, 'realms' => $realms]);
    }

    public function password()
    {
        return view('account.password');
    }

    public function updatePassword(Request $request, PlayerAccounts $players)
    {
        $max = $players->maxPasswordLength();
        $data = $request->validate([
            'current'  => ['required', 'string'],
            'password' => \App\Support\PasswordPolicy::rules($max),
        ]);
        if (! Hash::check($data['current'], $request->user()->password)) {
            return back()->withErrors(['current' => __('That is not your current password.')]);
        }
        try {
            $players->changePassword($request->user(), $data['password']);
        } catch (RuntimeException $e) {
            return back()->withErrors(['password' => $e->getMessage()]);
        }
        auth()->login($request->user());
        $request->session()->regenerate();
        \App\Support\Audit::log('Password changed');

        return back()->with('status', __('Your new password is set, for the website and the game.'));
    }
}

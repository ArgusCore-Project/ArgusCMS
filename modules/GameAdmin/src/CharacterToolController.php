<?php

namespace Modules\GameAdmin;

use App\Game\GameManager;
use App\Http\Controllers\Controller;
use App\Models\Realm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

/** A player helps their own character: back to its inn, or back to life. Each once every 30 minutes per character. */
class CharacterToolController extends Controller
{
    private const WAIT_MINUTES = 30;

    public function __invoke(Request $request, GameManager $game, Realm $realm, string $name, string $tool)
    {
        abort_unless($realm->visible, 404);
        $account = $request->user()->gameAccount();
        try {
            $character = $account ? $realm->characterStore()->ofAccount($account)->first(fn ($c) => $c->name === $name) : null;
            abort_unless($character, 403);
            $console = $game->driver($realm->driver)->console($realm);
        } catch (Throwable $e) {
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException) {
                throw $e;
            }
            report($e);
            return back()->withErrors(['tool' => __('The realm cannot be reached right now.')]);
        }
        if (! $console) {
            return back()->with('status', __('This is not set up for the realm yet.'));
        }

        $key = "game-admin:$tool:{$realm->id}:{$character->guid}";
        if (Cache::has($key)) {
            return back()->with('status', __('That was used a moment ago. It works again :when.', ['when' => now()->addSeconds(Cache::get($key) - time())->diffForHumans()]));
        }
        try {
            $console->run($tool === 'unstuck' ? "unstuck {$character->name} inn" : "revive {$character->name}");
        } catch (Throwable $e) {
            report($e);
            return back()->with('status', __('The game server did not answer. Please try again later.'));
        }
        Cache::put($key, time() + self::WAIT_MINUTES * 60, self::WAIT_MINUTES * 60);

        return back()->with('status', $tool === 'unstuck'
            ? __(':name is on the way to the inn. The character must be in the world for this.', ['name' => $character->name])
            : __(':name is alive again.', ['name' => $character->name]));
    }
}

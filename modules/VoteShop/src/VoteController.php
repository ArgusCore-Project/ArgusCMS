<?php

namespace Modules\VoteShop;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Modules\VoteShop\Models\Vote;
use Modules\VoteShop\Models\VoteSite;

/**
 * Voting: the player is sent to the toplist's voting page and gets the site's points, once per waiting time.
 * The toplist is not asked whether the vote was really cast (each has its own way to report it, or none), so the
 * points are for the visit: once per waiting time for a player, and once for an address whatever accounts it has.
 */
class VoteController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $sites = VoteSite::where('active', true)->orderBy('sort')->orderBy('id')->get()->map(function (VoteSite $site) use ($user, $request) {
            $last = $user ? Vote::where('vote_site_id', $site->id)->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('ip', $request->ip()))->max('created_at') : null;
            $again = $last ? \Illuminate\Support\Carbon::parse($last)->addHours($site->hours) : null;
            return ['site' => $site, 'again' => $again && $again->isFuture() ? $again : null];
        });

        return view('vote-shop::vote', ['sites' => $sites, 'balance' => $user ? Points::balance($user) : null]);
    }

    public function vote(Request $request, VoteSite $site)
    {
        abort_unless($site->active, 404);
        $user = $request->user();
        if ($block = $user->writeBlock()) {
            return back()->withErrors(['vote' => $block]);
        }

        // One at a time per player, so two quick clicks cannot both count
        $lock = Cache::lock('vote:'.$user->id.':'.$site->id, 10);
        if ($lock->get()) {
            try {
                $since = now()->subHours($site->hours);
                // Per player and per address: a second account in the same house does not vote a second time
                $voted = Vote::where('vote_site_id', $site->id)->where('created_at', '>', $since)
                    ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('ip', $request->ip()))->exists();
                if (! $voted) {
                    Vote::create(['user_id' => $user->id, 'vote_site_id' => $site->id, 'ip' => $request->ip()]);
                    Points::add($user, $site->points, 'Vote: '.$site->name);
                }
            } finally {
                $lock->release();
            }
        }

        return redirect()->away($site->url);
    }
}

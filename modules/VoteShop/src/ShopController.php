<?php

namespace Modules\VoteShop;

use App\Game\ConsoleUnclear;
use App\Game\GameManager;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Realm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Modules\VoteShop\Models\ShopItem;
use Modules\VoteShop\Models\ShopOrder;
use Throwable;

/** The shop: points for items, delivered by in-game mail through the realm's console. */
class ShopController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $characters = [];
        if ($user && ($account = $user->gameAccount())) {
            foreach (Realm::shown()->get() as $realm) {
                try {
                    foreach ($realm->characterStore()->ofAccount($account) as $character) {
                        $characters[$realm->id.':'.$character->name] = $character->name.' ('.$realm->name.')';
                    }
                } catch (Throwable $e) {
                    report($e);
                }
            }
        }

        return view('vote-shop::shop', [
            'items' => ShopItem::where('active', true)->orderBy('sort')->orderBy('cost')->get(),
            'balance' => $user ? Points::balance($user) : null,
            'characters' => $characters,
            'orders' => $user ? ShopOrder::where('user_id', $user->id)->latest()->limit(10)->get() : collect(),
        ]);
    }

    public function buy(Request $request, ShopItem $item, GameManager $game)
    {
        abort_unless($item->active, 404);
        $user = $request->user();
        if ($block = $user->writeBlock()) {
            return back()->withErrors(['shop' => $block]);
        }
        $data = $request->validate(['character' => ['required', 'string', 'regex:/^\d+:[^\s:"]{2,24}$/u']]);
        [$realmId, $name] = explode(':', $data['character'], 2);

        // The character must be one of the player's own
        $realm = Realm::shown()->find((int) $realmId);
        $account = $user->gameAccount();
        try {
            $own = $realm && $account ? $realm->characterStore()->ofAccount($account)->first(fn ($c) => $c->name === $name) : null;
            $console = $realm ? $game->driver($realm->driver)->console($realm) : null;
        } catch (Throwable $e) {
            report($e);
            return back()->withErrors(['shop' => __('The realm cannot be reached right now. Nothing was taken from your points.')]);
        }
        if (! $own) {
            return back()->withErrors(['shop' => __('Choose one of your own characters.')]);
        }
        if (! $console) {
            return back()->withErrors(['shop' => __('Delivery is not set up for this realm yet. Nothing was taken from your points.')]);
        }

        $lock = Cache::lock('shop:'.$user->id, 20);
        if (! $lock->get()) {
            return back()->withErrors(['shop' => __('Another order of yours is still being handled.')]);
        }
        try {
            if (Points::balance($user) < $item->cost) {
                return back()->withErrors(['shop' => __('You do not have enough points for this.')]);
            }
            // The points go and the order is written together, or neither
            $order = DB::transaction(function () use ($user, $item, $realm, $own) {
                Points::add($user, -$item->cost, 'Shop: '.$item->name);
                return ShopOrder::create(['user_id' => $user->id, 'shop_item_id' => $item->id, 'item_name' => $item->name, 'cost' => $item->cost,
                    'realm_id' => $realm->id, 'character' => $own->name, 'status' => 'failed']);
            });
            // Names are put into a console command: quotes and line breaks never are
            $plain = fn (string $text) => trim(preg_replace('/[\x00-\x1F\x7F"\\\\]+/u', ' ', $text));
            try {
                $subject = $plain((string) setting('site.name')).' shop';
                $text = 'Thank you for supporting the server with your votes. Your '.$plain($item->name).' is attached.';
                $answer = $console->run(sprintf('send items %s "%s" "%s" %d:%d', $own->name, $subject, $text, $item->item_id, max(1, $item->count)));
            } catch (ConsoleUnclear $e) {
                // Nobody knows whether the item went out: giving the points back now could give the item for nothing
                rescue(fn () => $order->update(['status' => 'unclear', 'note' => mb_substr($e->getMessage(), 0, 500)]));
                Audit::log('Shop delivery without an answer', ['order' => $order->id, 'item' => $item->name, 'character' => $own->name]);
                return back()->withErrors(['shop' => __('The game server did not confirm the delivery. Look into :character\'s mailbox in a few minutes; if nothing arrived, tell the team order number :order and your points are given back.', ['character' => $own->name, 'order' => $order->id])]);
            } catch (Throwable $e) {
                Points::add($user, $item->cost, 'Shop: refund for '.$item->name);
                rescue(fn () => $order->update(['note' => mb_substr($e->getMessage(), 0, 500)]));
                return back()->withErrors(['shop' => __('The game server did not take the delivery, so your points were given back. Please try again later.')]);
            }
            // The item is out: a database that hiccups now must not turn that into a refund
            rescue(fn () => $order->update(['status' => 'delivered', 'note' => mb_substr($answer, 0, 500)]));
        } finally {
            $lock->release();
        }

        return back()->with('status', __(':item is in :character\'s mailbox.', ['item' => $item->name, 'character' => $own->name]));
    }
}

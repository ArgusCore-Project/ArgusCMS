<?php

namespace Modules\Armory;

use App\Http\Controllers\Controller;
use App\Models\Realm;
use App\Support\Seo;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Everything is read through the realm's driver, so the armory works with any server software a driver exists for. */
class ArmoryController extends Controller
{
    public const SLOTS = ['Head', 'Neck', 'Shoulders', 'Shirt', 'Chest', 'Waist', 'Legs', 'Feet', 'Wrists', 'Hands', 'Ring', 'Ring', 'Trinket', 'Trinket', 'Back', 'Main hand', 'Off hand', 'Ranged', 'Tabard'];

    public const PROFESSIONS = [164 => 'Blacksmithing', 165 => 'Leatherworking', 171 => 'Alchemy', 182 => 'Herbalism', 185 => 'Cooking', 186 => 'Mining',
        197 => 'Tailoring', 202 => 'Engineering', 333 => 'Enchanting', 356 => 'Fishing', 393 => 'Skinning', 755 => 'Jewelcrafting', 773 => 'Inscription', 794 => 'Archaeology', 129 => 'First Aid'];

    private function realm(Realm $realm): Realm
    {
        abort_unless($realm->visible, 404);
        return $realm;
    }

    /** Runs a read on the realm; when its database is away the page says so instead of failing. */
    private function read(callable $what)
    {
        try {
            return $what();
        } catch (HttpExceptionInterface|HttpResponseException $e) {
            throw $e;   // "not found" stays "not found"
        } catch (Throwable $e) {
            report($e);
            abort(response()->view('armory::unavailable', [], 503));
        }
    }

    public function index(Request $request)
    {
        $realms = Realm::shown()->get();
        $realm = $realms->firstWhere('id', (int) $request->query('realm')) ?? $realms->first();
        $by = in_array($request->query('by'), ['level', 'kills', 'played'], true) ? $request->query('by') : 'level';
        $term = trim((string) $request->query('q'));
        // One address for the list, whichever order it is shown in
        Seo::canonical(route('armory.index'));
        Seo::describe(__('The armory of :site: every character with level, gear, professions and guild, and the rankings of the realm.', ['site' => setting('site.name')]));
        if (! $realm) {
            return view('armory::index', ['realms' => $realms, 'realm' => null, 'by' => $by, 'term' => $term]);
        }

        return $this->read(function () use ($realms, $realm, $by, $term) {
            $store = $realm->characterStore();
            // Rankings and counts go through every character of the realm: asked once a minute, not once per visitor
            $kept = fn (string $what, callable $read) => Cache::remember("armory:{$realm->id}:$what", 60, $read);
            return view('armory::index', [
                'realms' => $realms, 'realm' => $realm, 'by' => $by, 'term' => $term,
                'found'  => $term !== '' ? $store->search(mb_substr($term, 0, 24), 30) : null,
                'top'    => $kept("top:$by", fn () => $store->top($by, 25)),
                'guilds' => $kept('guilds', fn () => $store->guilds(10)),
                'total'  => $kept('total', fn () => $store->total()),
                'online' => $kept('online', fn () => $store->onlineCount()),
            ]);
        });
    }

    public function character(Realm $realm, string $name)
    {
        $this->realm($realm);
        return $this->read(function () use ($realm, $name) {
            $store = $realm->characterStore();
            $character = $store->findByName($name) ?? abort(404);
            Seo::describe(__(':name, level :level :race :class on :realm.', ['name' => $character->name, 'level' => $character->level, 'race' => __($character->raceName()), 'class' => __($character->className()), 'realm' => $realm->name])
                .($character->guildName ? ' '.__('Member of :guild.', ['guild' => $character->guildName]) : ''));
            $professions = array_values(array_filter($store->skills($character->guid), fn ($skill) => isset(self::PROFESSIONS[$skill['skill']])));

            return view('armory::character', [
                'realm' => $realm, 'character' => $character, 'equipment' => $store->equipment($character->guid),
                'professions' => $professions, 'achievements' => $store->achievementCount($character->guid),
                'itemUrl' => (string) setting('armory.item_url', 'https://www.wowhead.com/item='),
            ]);
        });
    }

    public function guild(Realm $realm, int $id)
    {
        $this->realm($realm);
        return $this->read(function () use ($realm, $id) {
            $guild = $realm->characterStore()->guild($id) ?? abort(404);
            Seo::describe(__('The guild :guild on :realm: its members, their levels and classes.', ['guild' => $guild['name'] ?? '', 'realm' => $realm->name]));
            return view('armory::guild', ['realm' => $realm, 'guild' => $guild]);
        });
    }

    public function online(Realm $realm)
    {
        $this->realm($realm);
        Seo::noindex();   // who is playing this minute is nothing to find next week
        return $this->read(fn () => view('armory::online', ['realm' => $realm, 'characters' => $realm->characterStore()->online(200)]));
    }
}

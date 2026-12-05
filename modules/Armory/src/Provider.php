<?php

namespace Modules\Armory;

use App\Modules\ModuleServiceProvider;
use App\Support\Hooks;
use App\Models\Realm;
use App\Support\Menu;
use App\Support\Seo;
use Throwable;

class Provider extends ModuleServiceProvider
{
    protected function start(): void
    {
        Menu::add('main', 'Armory', 'armory.index', 30);
        // Each character on the account page links to its armory page
        Hooks::add('account.character', 'armory::partials.account-link');
        // For search engines, while the owner lets them show the armory: the list, and each realm's highest characters and guilds
        Seo::sitemap(function () {
            if (! setting('seo.index_armory')) {
                return [];
            }
            $urls = [[route('armory.index'), null]];
            foreach (Realm::shown()->get() as $realm) {
                try {
                    $store = $realm->characterStore();
                    foreach ($store->top('level', 200) as $character) {
                        $urls[] = [route('armory.character', [$realm, $character->name]), $character->lastSeen];
                    }
                    foreach ($store->guilds(50) as $guild) {
                        $urls[] = [route('armory.guild', [$realm, $guild['id']]), null];
                    }
                } catch (Throwable $e) {
                    report($e);   // this realm's database is away: the others still go in
                }
            }
            return $urls;
        });
    }
}

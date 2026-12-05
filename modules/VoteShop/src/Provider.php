<?php

namespace Modules\VoteShop;

use App\Modules\ModuleServiceProvider;
use App\Support\Hooks;
use App\Support\Menu;

class Provider extends ModuleServiceProvider
{
    protected function start(): void
    {
        Menu::add('main', 'Vote', 'vote.index', 50);
        Menu::add('main', 'Shop', 'shop.index', 55);
        Menu::add('account', 'Vote', 'vote.index', 40, 'players');
        Menu::add('account', 'Shop', 'shop.index', 45, 'players');
        Hooks::add('account.overview', 'vote-shop::partials.balance');
    }
}

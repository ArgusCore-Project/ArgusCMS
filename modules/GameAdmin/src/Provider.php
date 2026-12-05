<?php

namespace Modules\GameAdmin;

use App\Modules\ModuleServiceProvider;
use App\Support\Hooks;

class Provider extends ModuleServiceProvider
{
    protected function start(): void
    {
        // Unstuck and Revive next to each of the player's characters
        Hooks::add('account.character', 'game-admin::character-tools', 60);
    }
}

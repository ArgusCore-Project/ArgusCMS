<?php

namespace Modules\GameAdmin\Filament\Pages;

use App\Models\Realm;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Throwable;
use UnitEnum;

/** Who is in the world, realm by realm. */
class OnlinePlayers extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static string|UnitEnum|null $navigationGroup = 'Game';

    protected static ?int $navigationSort = 11;

    protected static ?string $title = 'Players in the world';

    protected static ?string $navigationLabel = 'Online';

    protected string $view = 'game-admin::admin.online';

    public function getRealmsProperty(): array
    {
        return Realm::orderBy('sort')->get()->map(function (Realm $realm) {
            try {
                return ['realm' => $realm, 'characters' => $realm->characterStore()->online(500), 'error' => null];
            } catch (Throwable $e) {
                return ['realm' => $realm, 'characters' => collect(), 'error' => $e->getMessage()];
            }
        })->all();
    }
}

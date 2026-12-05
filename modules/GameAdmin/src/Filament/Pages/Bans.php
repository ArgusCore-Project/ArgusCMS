<?php

namespace Modules\GameAdmin\Filament\Pages;

use App\Game\GameManager;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Throwable;
use UnitEnum;

/** The game's bans: who is banned, ban an account by its e-mail address, lift a ban. */
class Bans extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    protected static string|UnitEnum|null $navigationGroup = 'Game';

    protected static ?int $navigationSort = 10;

    protected static ?string $title = 'Game bans';

    protected static ?string $navigationLabel = 'Bans';

    protected string $view = 'game-admin::admin.bans';

    public ?string $error = null;

    public function getBansProperty(): array
    {
        try {
            return app(GameManager::class)->driver()->moderation()->bans(200);
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            return [];
        }
    }

    public function unban(int $account): void
    {
        try {
            app(GameManager::class)->driver()->moderation()->unban($account);
            \App\Support\Audit::log('Game ban lifted', ['game account' => $account]);
            \App\Models\User::where('game_account_id', $account)->pluck('id')->each(fn ($id) => \Illuminate\Support\Facades\Cache::forget('game-banned:'.$id));
            Notification::make()->title('The ban is lifted')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ban')->label('Ban an account')->icon('heroicon-o-no-symbol')->color('danger')
                ->schema([
                    TextInput::make('email')->label('The account\'s e-mail address')->email()->required(),
                    Select::make('seconds')->label('For how long')->native(false)->required()->default(86400)
                        ->options([3600 => '1 hour', 86400 => '1 day', 259200 => '3 days', 604800 => '1 week', 2592000 => '30 days', 0 => 'Until it is lifted']),
                    TextInput::make('reason')->required()->maxLength(255),
                ])
                ->action(function (array $data) {
                    try {
                        $driver = app(GameManager::class)->driver();
                        $account = $driver->accounts()->find($data['email']);
                        if (! $account) {
                            Notification::make()->title('There is no game account with this address')->danger()->send();
                            return;
                        }
                        $driver->moderation()->ban($account->id, (int) $data['seconds'], $data['reason'], auth()->user()->name);
                        \App\Support\Audit::log('Game ban', ['account' => $account->email, 'seconds' => (int) $data['seconds'], 'reason' => $data['reason']]);
                        Notification::make()->title($account->email.' is banned')->body('A player who is in the world stays there until they leave or are kicked (Console: kick <character>).')->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}

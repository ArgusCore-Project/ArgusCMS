<?php

namespace Modules\GameAdmin\Filament\Pages;

use App\Game\GameManager;
use App\Models\Realm;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use App\Support\Audit;
use Throwable;
use UnitEnum;

/** The world server's console. Whatever the console's game master account may do can be done here: owner only, and every command is logged. */
class ServerConsole extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCommandLine;

    protected static string|UnitEnum|null $navigationGroup = 'Game';

    protected static ?int $navigationSort = 12;

    protected static ?string $title = 'Server console';

    protected static ?string $navigationLabel = 'Console';

    public ?array $data = [];

    /** @var array<int, array{command: string, answer: string, failed: bool}> newest first */
    public array $history = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public function mount(): void
    {
        $this->form->fill(['realm' => Realm::orderBy('sort')->value('id')]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->columns(3)->components([
            Select::make('realm')->options(fn () => Realm::orderBy('sort')->pluck('name', 'id'))->native(false)->required(),
            TextInput::make('command')->required()->maxLength(500)->placeholder('server info')->columnSpan(2)->autofocus(),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('run')
                ->footer([Actions::make([Action::make('run')->label('Run')->submit('run')])]),
            \Filament\Schemas\Components\View::make('game-admin::admin.console'),
        ]);
    }

    /** A command as it goes into the log: a password typed into an account command is left out. */
    public static function forLog(string $command): string
    {
        $words = preg_split('/\s+/', trim($command)) ?: [];
        if (! in_array(strtolower(ltrim($words[0] ?? '', '.')), ['account', 'bnetaccount'], true)) {
            return $command;
        }
        foreach ($words as $i => $word) {
            $word = strtolower($word);
            if ($word === 'create' || ($word === 'password' && strtolower($words[$i - 1] ?? '') === 'set')) {
                $keep = $i + 1;   // the account's name stays, what follows are passwords
            } elseif ($word === 'password') {
                $keep = $i;       // "account password <old> <new> <new>"
            } else {
                continue;
            }
            foreach ($words as $n => $_) {
                if ($n > $keep) {
                    $words[$n] = '***';
                }
            }
            break;
        }
        return implode(' ', $words);
    }

    public function run(): void
    {
        $data = $this->form->getState();
        $realm = Realm::findOrFail($data['realm']);
        $command = trim(ltrim(trim($data['command']), '.'));
        abort_unless(static::canAccess(), 403);
        Audit::log('Game console', ['realm' => $realm->name, 'command' => self::forLog($command)]);
        try {
            $console = app(GameManager::class)->driver($realm->driver)->console($realm);
            $answer = $console ? $console->run($command) : 'This realm has no remote console set up (Game -> Realms -> Remote console).';
            $failed = $console === null;
        } catch (Throwable $e) {
            $answer = $e->getMessage();
            $failed = true;
        }
        array_unshift($this->history, ['command' => $command, 'answer' => $answer === '' ? '(no answer)' : $answer, 'failed' => $failed]);
        $this->history = array_slice($this->history, 0, 30);
        $this->form->fill(['realm' => $realm->id, 'command' => '']);
    }
}

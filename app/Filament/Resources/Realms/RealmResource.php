<?php

namespace App\Filament\Resources\Realms;

use App\Models\Realm;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
use App\Game\GameManager;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;

class RealmResource extends Resource
{
    protected static ?string $model = Realm::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'Game';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Realms';

    /** The way to the game server (database logins, the console's login): the owner's, like the settings. */
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Realm')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(64),
                TextInput::make('kind')->label('Kind')->default('Normal')->maxLength(40)->helperText('A word next to the name: Normal, PvP, RP...'),
                Select::make('driver')->label('Server software')->options(fn () => app(GameManager::class)->available())->default('arguscore')->required()->native(false),
                TextInput::make('game_id')->label('Realm id on the game server')->numeric()->default(1)->required(),
                TextInput::make('address')->required()->default('127.0.0.1')->helperText('Where players connect; "online" is checked here.'),
                TextInput::make('port')->numeric()->default(8085)->required(),
                Toggle::make('visible')->label('Shown on the website')->default(true),
                TextInput::make('sort')->label('Order')->numeric()->default(0),
            ]),
            Section::make('Characters database')->columns(2)->schema([
                TextInput::make('characters.host')->label('Server')->default('127.0.0.1')->required(),
                TextInput::make('characters.port')->label('Port')->numeric()->default(3306),
                TextInput::make('characters.database')->label('Database')->default('characters')->required(),
                TextInput::make('characters.username')->label('User')->required(),
                TextInput::make('characters_password')->label('Password')->password()->revealable()
                    ->dehydrated(fn ($state) => filled($state))->formatStateUsing(fn () => null)->helperText('Empty: stays as it is.'),
            ]),
            Section::make('Remote console (SOAP)')->description('Needed by tools that act in the running game: sending items, reviving a character. In worldserver.conf: SOAP.Enabled = 1. The login is a game master account.')
                ->columns(2)->collapsed()->schema([
                    TextInput::make('soap.host')->label('Server')->placeholder('127.0.0.1'),
                    TextInput::make('soap.port')->label('Port')->numeric()->placeholder('7878'),
                    TextInput::make('soap.username')->label('Account'),
                    TextInput::make('soap_password')->label('Password')->password()->revealable()
                        ->dehydrated(fn ($state) => filled($state))->formatStateUsing(fn () => null)->helperText('Empty: stays as it is.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')->weight('bold')->description(fn (Realm $record) => $record->address.':'.$record->port),
                TextColumn::make('kind'),
                TextColumn::make('state')->state(fn (Realm $record) => $record->isOnline() ? 'Online' : 'Offline')->badge()
                    ->color(fn ($state) => $state === 'Online' ? 'success' : 'gray'),
                ToggleColumn::make('visible')->label('Shown'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageRealms::route('/')];
    }
}

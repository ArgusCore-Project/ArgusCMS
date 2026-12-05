<?php

namespace App\Filament\Resources\Users;

use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'People';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Accounts';

    /** An administrator changes players and moderators; whoever is of their own rank or above is the owner's to change. */
    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        $me = auth()->user();
        return $me !== null && ($me->isOwner() || $me->is($record) || (int) $record->rank < (int) $me->rank);
    }

    public static function canCreate(): bool
    {
        return false;   // accounts are made by registering, so each has its game account
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->required()->maxLength(24)->alphaDash()->unique(ignoreRecord: true),
            TextInput::make('email')->email()->disabled()->helperText('The game login. It is changed on the game server, not here.'),
            Select::make('rank')->options(User::RANKS)->required()->native(false)
                ->disabled(fn (?User $record) => ! auth()->user()->isOwner() || $record?->is(auth()->user()))
                ->helperText('Moderators hide comments and posts; administrators use this panel; the owner also has settings, modules and themes. Only the owner changes ranks.'),
            DateTimePicker::make('banned_until')->label('May not write until')->seconds(false)
                ->helperText('On the website only (comments, forum). Game bans are under Game.'),
            TextInput::make('banned_reason')->label('Reason')->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->weight('bold')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('rank')->badge()->formatStateUsing(fn ($state) => User::RANKS[$state] ?? $state)
                    ->color(fn ($state) => $state >= User::ADMIN ? 'primary' : ($state >= User::MODERATOR ? 'info' : 'gray')),
                TextColumn::make('game_account_id')->label('Game account')->placeholder('none'),
                TextColumn::make('banned_until')->label('Muted until')->dateTime('Y-m-d H:i')->placeholder('-'),
                TextColumn::make('created_at')->label('Joined')->date('Y-m-d')->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageUsers::route('/')];
    }
}

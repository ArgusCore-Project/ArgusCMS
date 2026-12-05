<?php

namespace Modules\VoteShop\Filament\Resources\PointEntries;

use Modules\VoteShop\Models\PointEntry;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;

class PointEntryResource extends Resource
{
    protected static ?string $model = PointEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static string|UnitEnum|null $navigationGroup = 'Community';

    protected static ?int $navigationSort = 13;

    protected static ?string $navigationLabel = 'Points';

    protected static ?string $modelLabel = 'points entry';

    /** The list of points is a ledger: a wrong line is corrected by a new one. Only the owner changes or removes a line. */
    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Select::make('user_id')->label('Player')->relationship('user', 'name')->searchable()->required(),
            TextInput::make('amount')->numeric()->required()->helperText('A minus takes points away.'),
            TextInput::make('reason')->required()->maxLength(255)->default('Given by the team'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('Y-m-d H:i'),
                TextColumn::make('user.name')->label('Player')->searchable(),
                TextColumn::make('amount')->color(fn ($state) => $state < 0 ? 'danger' : 'success'),
                TextColumn::make('reason'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePointEntries::route('/')];
    }
}

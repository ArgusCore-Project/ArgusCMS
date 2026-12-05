<?php

namespace Modules\VoteShop\Filament\Resources\VoteSites;

use Modules\VoteShop\Models\VoteSite;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;

class VoteSiteResource extends Resource
{
    protected static ?string $model = VoteSite::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandThumbUp;

    protected static string|UnitEnum|null $navigationGroup = 'Community';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Vote sites';

    protected static ?string $modelLabel = 'vote site';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->required()->maxLength(80),
            TextInput::make('url')->label('Voting page')->url()->required()->maxLength(500)->helperText('Your server\'s voting page on the toplist. The player is sent there and gets the points; the toplist is not asked whether the vote was cast.'),
            TextInput::make('points')->numeric()->minValue(0)->default(1)->required(),
            TextInput::make('hours')->label('Hours until the next vote')->numeric()->minValue(1)->default(12)->required(),
            Toggle::make('active')->label('Shown')->default(true),
            TextInput::make('sort')->label('Order')->numeric()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')->reorderable('sort')
            ->columns([
                TextColumn::make('name')->weight('bold')->description(fn (VoteSite $record) => $record->url),
                TextColumn::make('points'),
                TextColumn::make('hours')->suffix(' h'),
                ToggleColumn::make('active')->label('Shown'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageVoteSites::route('/')];
    }
}

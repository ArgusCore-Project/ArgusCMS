<?php

namespace Modules\VoteShop\Filament\Resources\ShopItems;

use Modules\VoteShop\Models\ShopItem;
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

class ShopItemResource extends Resource
{
    protected static ?string $model = ShopItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Community';

    protected static ?int $navigationSort = 11;

    protected static ?string $navigationLabel = 'Shop items';

    protected static ?string $modelLabel = 'shop item';

    /** What the shop can send into the game is the owner's to decide: an item listed here is an item the console hands out. */
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('description')->maxLength(500),
            TextInput::make('cost')->label('Cost in points')->numeric()->minValue(0)->required(),
            TextInput::make('item_id')->label('Game item id')->numeric()->minValue(1)->required()->helperText('The item\'s number in the game. It is sent by in-game mail, which needs the realm\'s remote console (Game -> Realms).'),
            TextInput::make('count')->numeric()->minValue(1)->default(1)->required(),
            Toggle::make('active')->label('Shown')->default(true),
            TextInput::make('sort')->label('Order')->numeric()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')->reorderable('sort')
            ->columns([
                TextColumn::make('name')->weight('bold')->description(fn (ShopItem $record) => 'Item '.$record->item_id.' x '.$record->count),
                TextColumn::make('cost')->suffix(' points'),
                ToggleColumn::make('active')->label('Shown'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageShopItems::route('/')];
    }
}

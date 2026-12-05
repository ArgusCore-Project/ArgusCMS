<?php

namespace Modules\VoteShop\Filament\Resources\ShopOrders;

use Modules\VoteShop\Models\ShopOrder;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
use Filament\Tables\Columns\TextColumn;

class ShopOrderResource extends Resource
{
    protected static ?string $model = ShopOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Community';

    protected static ?int $navigationSort = 12;

    protected static ?string $navigationLabel = 'Shop orders';

    protected static ?string $modelLabel = 'order';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([

        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('Y-m-d H:i')->sortable(),
                TextColumn::make('user.name')->label('Player')->searchable(),
                TextColumn::make('item_name')->label('Item')->description(fn (ShopOrder $record) => 'to '.$record->character),
                TextColumn::make('cost')->suffix(' points'),
                TextColumn::make('status')->badge()->color(fn ($state) => match ($state) { 'delivered' => 'success', 'unclear' => 'warning', default => 'danger' })
                    ->tooltip(fn ($state) => $state === 'unclear' ? 'The game server did not answer in time. Check the character\'s mailbox; if nothing arrived, give the points back under Points.' : null),
                TextColumn::make('note')->label('The server said')->limit(60)->placeholder('-'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageShopOrders::route('/')];
    }
}

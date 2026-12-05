<?php

namespace Modules\VoteShop\Filament\Resources\ShopItems\Pages;

use Modules\VoteShop\Filament\Resources\ShopItems\ShopItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageShopItems extends ManageRecords
{
    protected static string $resource = ShopItemResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

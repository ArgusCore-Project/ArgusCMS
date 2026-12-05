<?php

namespace App\Filament\Resources\Realms\Pages;

use App\Filament\Resources\Realms\RealmResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageRealms extends ManageRecords
{
    protected static string $resource = RealmResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

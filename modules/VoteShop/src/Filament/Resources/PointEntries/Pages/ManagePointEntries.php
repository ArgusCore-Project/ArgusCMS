<?php

namespace Modules\VoteShop\Filament\Resources\PointEntries\Pages;

use Modules\VoteShop\Filament\Resources\PointEntries\PointEntryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePointEntries extends ManageRecords
{
    protected static string $resource = PointEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

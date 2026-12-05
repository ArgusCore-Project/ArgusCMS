<?php

namespace Modules\Forums\Filament\Resources\Boards\Pages;

use Modules\Forums\Filament\Resources\Boards\BoardResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBoards extends ManageRecords
{
    protected static string $resource = BoardResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

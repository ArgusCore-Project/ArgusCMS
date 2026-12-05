<?php

namespace Modules\VoteShop\Filament\Resources\VoteSites\Pages;

use Modules\VoteShop\Filament\Resources\VoteSites\VoteSiteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageVoteSites extends ManageRecords
{
    protected static string $resource = VoteSiteResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

<?php

namespace App\Filament\Resources\PayoutAccounts\Pages;

use App\Filament\Resources\PayoutAccounts\OrganisationPayoutAccountResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOrganisationPayoutAccounts extends ListRecords
{
    protected static string $resource = OrganisationPayoutAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

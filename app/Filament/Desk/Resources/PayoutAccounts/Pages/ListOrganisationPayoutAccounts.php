<?php

namespace App\Filament\Desk\Resources\PayoutAccounts\Pages;

use App\Filament\Desk\Resources\PayoutAccounts\OrganisationPayoutAccountResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOrganisationPayoutAccounts extends ListRecords
{
    protected static string $resource = OrganisationPayoutAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add a payout account')
                ->visible(fn (): bool => OrganisationPayoutAccountResource::canCreate()),
        ];
    }
}

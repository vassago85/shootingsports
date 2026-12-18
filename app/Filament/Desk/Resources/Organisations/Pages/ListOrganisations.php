<?php

namespace App\Filament\Desk\Resources\Organisations\Pages;

use App\Filament\Desk\Pages\ClaimListing;
use App\Filament\Desk\Resources\Organisations\OrganisationResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListOrganisations extends ListRecords
{
    protected static string $resource = OrganisationResource::class;

    protected function getHeaderActions(): array
    {
        // Claim another club lives here instead of as its own sidebar
        // leaf. Signed-in directors who already run one club almost
        // always start on this list, so the button sits where the next
        // step is expected.
        return [
            CreateAction::make(),
            Action::make('claim')
                ->label('Claim another club')
                ->icon(Heroicon::OutlinedHandRaised)
                ->color('gray')
                // Pin the Desk panel so the URL is right even when the
                // page renders in a test that didn't set the active
                // panel (Filament defaults to 'admin').
                ->url(fn (): string => ClaimListing::getUrl(panel: 'desk')),
        ];
    }
}

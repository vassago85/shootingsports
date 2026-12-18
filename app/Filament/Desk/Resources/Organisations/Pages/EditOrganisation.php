<?php

namespace App\Filament\Desk\Resources\Organisations\Pages;

use App\Filament\Desk\Resources\Organisations\OrganisationResource;
use App\Filament\Desk\Resources\PayoutAccounts\OrganisationPayoutAccountResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class EditOrganisation extends EditRecord
{
    protected static string $resource = OrganisationResource::class;

    protected function getHeaderActions(): array
    {
        // Match directors cannot delete listings — staff handle that in /admin.
        // Payout account lives on the club: open the existing one or
        // start a new one with this club pre-selected. Hidden when the
        // signed-in user cannot manage payout accounts at all.
        return [
            Action::make('payoutAccount')
                ->label('Payout account')
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('gray')
                ->visible(fn (): bool => $this->payoutAccountVisible())
                ->url(fn (): string => $this->payoutAccountUrl()),
        ];
    }

    protected function payoutAccountVisible(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && ($user->is_staff || $user->holdsAnyPayoutManagingRole());
    }

    protected function payoutAccountUrl(): string
    {
        // Explicit panel: this action lives on a Desk page, but the
        // admin panel also has its own OrganisationPayoutAccountResource
        // with a different slug. Filament resolves getUrl() against the
        // current panel, so pinning 'desk' keeps the link right even
        // when the page is rendered in a test where the active panel
        // hasn't been set.
        $account = $this->record->payoutAccount;

        if ($account !== null) {
            return OrganisationPayoutAccountResource::getUrl(
                name: 'edit',
                parameters: ['record' => $account],
                panel: 'desk',
            );
        }

        return OrganisationPayoutAccountResource::getUrl(
            name: 'create',
            parameters: ['organisation_id' => $this->record->getKey()],
            panel: 'desk',
        );
    }
}

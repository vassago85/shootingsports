<?php

namespace App\Filament\Desk\Resources\PayoutAccounts\Pages;

use App\Enums\PayoutStatus;
use App\Filament\Desk\Resources\PayoutAccounts\OrganisationPayoutAccountResource;
use App\Models\OrganisationPayoutAccount;
use App\Services\Paystack\BankDirectory;
use Filament\Resources\Pages\CreateRecord;

class CreateOrganisationPayoutAccount extends CreateRecord
{
    protected static string $resource = OrganisationPayoutAccountResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Every new row starts as Draft regardless of what the client
        // sends. Status transitions happen only through SubaccountEnroller
        // from the Edit page's header actions.
        $data['status'] = PayoutStatus::Draft->value;

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var OrganisationPayoutAccount $record */
        $record = $this->getRecord();

        if ($record->bank_code === null || $record->bank_code === '') {
            return;
        }

        $bank = app(BankDirectory::class)->find($record->bank_code);

        if ($bank === null) {
            return;
        }

        $record->forceFill([
            'bank_name' => $bank['name'],
            'bank_enabled_for_verification' => (bool) $bank['enabled_for_verification'],
        ])->save();
    }
}

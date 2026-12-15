<?php

namespace App\Filament\Resources\PartnerSites\Pages;

use App\Filament\Resources\PartnerSites\PartnerSiteResource;
use App\Models\PartnerSite;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

/**
 * On create we always generate the key_id + two secrets ourselves —
 * never accept them from the operator form. The cleartext values are
 * surfaced once via a success notification; after that only encrypted
 * copies live in the DB (operators can reveal them from Edit when
 * the partner needs them pasted back into Site Settings).
 */
class CreatePartnerSite extends CreateRecord
{
    protected static string $resource = PartnerSiteResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['key_id'] = PartnerSite::generateKeyId();
        $data['signing_secret'] = PartnerSite::generateSecret();
        $data['webhook_secret'] = PartnerSite::generateSecret();

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var PartnerSite $record */
        $record = $this->getRecord();

        Notification::make()
            ->title('Partner credentials generated.')
            ->body(sprintf(
                "Key ID: %s\nSigning secret: %s\nWebhook secret: %s\n\nCopy these now — the secrets will only be revealed on request from the Edit page.",
                $record->key_id,
                $record->signing_secret,
                $record->webhook_secret,
            ))
            ->success()
            ->persistent()
            ->send();
    }
}

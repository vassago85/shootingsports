<?php

namespace App\Filament\Resources\PartnerSites\Pages;

use App\Filament\Resources\PartnerSites\PartnerSiteResource;
use App\Models\PartnerSite;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPartnerSite extends EditRecord
{
    protected static string $resource = PartnerSiteResource::class;

    /**
     * Fill the disabled credential fields from the decrypted model so
     * operators can "Reveal" and copy them when the partner has lost
     * its paste. The values are never written back on save — the form
     * schema marks them `dehydrated(false)`.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var PartnerSite $record */
        $record = $this->getRecord();

        $data['signing_secret'] = (string) $record->signing_secret;
        $data['webhook_secret'] = (string) $record->webhook_secret;

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rotateSigningSecret')
                ->label('Rotate signing secret')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('This invalidates the current signing secret immediately. The partner must paste the new value into its Site Settings before it can call us again.')
                ->action(function (): void {
                    /** @var PartnerSite $record */
                    $record = $this->getRecord();
                    $new = PartnerSite::generateSecret();
                    $record->forceFill(['signing_secret' => $new])->save();

                    $this->notifyRotated('Signing secret rotated.', $new);
                    $this->fillForm();
                }),

            Action::make('rotateWebhookSecret')
                ->label('Rotate webhook secret')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('This invalidates the current webhook secret immediately. The partner must paste the new value into its Site Settings before it can verify our notifications.')
                ->action(function (): void {
                    /** @var PartnerSite $record */
                    $record = $this->getRecord();
                    $new = PartnerSite::generateSecret();
                    $record->forceFill(['webhook_secret' => $new])->save();

                    $this->notifyRotated('Webhook secret rotated.', $new);
                    $this->fillForm();
                }),

            DeleteAction::make(),
        ];
    }

    private function notifyRotated(string $title, string $value): void
    {
        Notification::make()
            ->title($title)
            ->body("New value:\n{$value}\n\nCopy it now — the plaintext is only shown once per rotation.")
            ->warning()
            ->persistent()
            ->send();
    }
}

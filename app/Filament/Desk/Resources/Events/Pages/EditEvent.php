<?php

namespace App\Filament\Desk\Resources\Events\Pages;

use App\Actions\DuplicateEvent;
use App\Filament\Concerns\SyncsEventDisciplines;
use App\Filament\Concerns\SyncsEventFlags;
use App\Filament\Concerns\SyncsEventVenues;
use App\Filament\Desk\Resources\Events\EventResource;
use App\Models\Event;
use App\Models\User;
use App\Services\Paystack\EventOrganiserFeeQuote;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;

class EditEvent extends EditRecord
{
    use SyncsEventDisciplines;
    use SyncsEventFlags;
    use SyncsEventVenues;

    protected static string $resource = EventResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = $this->hydrateDisciplineIds($data);
        $data = $this->hydrateFlagIds($data);

        return $this->hydrateAdditionalVenues($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = $this->extractDisciplineIds($data);
        $data = $this->extractFlagIds($data);

        return $this->extractAdditionalVenues($data);
    }

    protected function afterSave(): void
    {
        $this->persistDisciplines();
        $this->persistVenues();
        $this->persistFlags();
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->duplicateAction(),
            $this->payPlatformFeeAction(),
            DeleteAction::make(),
        ];
    }

    /**
     * Copies the event's reusable detail into a private draft the
     * organiser then re-dates and re-submits. The original event is
     * untouched — DuplicateEvent is the authorisation gatekeeper so
     * the button is just UI candy for the real check.
     */
    private function duplicateAction(): Action
    {
        return Action::make('duplicate')
            ->label('Duplicate event')
            ->icon('heroicon-o-document-duplicate')
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Duplicate this event?')
            ->modalDescription('A private draft is created with the same details. Pick a new date before submitting it for approval. The original is not changed.')
            ->visible(function (): bool {
                $event = $this->getRecord();
                $user = Auth::user();

                if (! $event instanceof Event || ! $user instanceof User) {
                    return false;
                }

                if ($user->is_staff) {
                    return true;
                }

                return $event->host_organisation_id !== null
                    && $user->organisations()->whereKey($event->host_organisation_id)->exists();
            })
            ->action(function (): void {
                $event = $this->getRecord();
                $user = Auth::user();

                if (! $event instanceof Event || ! $user instanceof User) {
                    return;
                }

                try {
                    $draft = app(DuplicateEvent::class)($event, $user);
                } catch (AuthorizationException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();

                    return;
                }

                Notification::make()
                    ->title('Draft created')
                    ->body('Set a new date and submit the draft for approval.')
                    ->success()
                    ->send();

                $this->redirect(EventResource::getUrl('edit', ['record' => $draft]));
            });
    }

    private function payPlatformFeeAction(): Action
    {
        return Action::make('payPlatformFee')
            ->label(function (): string {
                $event = $this->getRecord();

                if (! $event instanceof Event) {
                    return 'Pay event fee';
                }

                $quote = EventOrganiserFeeQuote::for($event);
                $codes = array_map(fn ($line): string => $line->code, $quote->lines);

                if ($codes === ['deadcenter_support']) {
                    return 'Pay DeadCenter support';
                }

                if ($codes === ['once_off_event']) {
                    return 'Pay once-off event fee';
                }

                return 'Pay event fees';
            })
            ->icon('heroicon-o-currency-dollar')
            ->color('primary')
            ->visible(function (): bool {
                if (! (bool) config('platform-fees.enabled')) {
                    return false;
                }

                $event = $this->getRecord();

                if (! $event instanceof Event) {
                    return false;
                }

                return EventOrganiserFeeQuote::for($event)->lines !== [];
            })
            ->url(function (): string {
                return route('event-platform-fee.show', $this->getRecord());
            });
    }
}

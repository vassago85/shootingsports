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
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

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
     * Copies the event's reusable detail into one or more private
     * drafts. Two paths out of the same modal:
     *
     *   • No dates picked — the classic "clone it, I'll pick the date
     *     on the edit screen" flow. One blank draft, lands on edit.
     *   • Any dates picked — one draft per date, title/range/sport/
     *     pricing inherited, each lands in Needs attention.
     *
     * DuplicateEvent is the single authorisation gatekeeper so the
     * button is just UI candy for the real check.
     */
    private function duplicateAction(): Action
    {
        return Action::make('duplicate')
            ->label('Duplicate event')
            ->icon('heroicon-o-document-duplicate')
            ->color('gray')
            ->modalHeading('Duplicate this match')
            ->modalDescription('Leave the date list empty to clone the match into one draft you will date later. Add dates to clone it to each one at once — up to '.DuplicateEvent::MAX_DATES.' per batch.')
            ->modalSubmitActionLabel('Create draft')
            ->form([
                Repeater::make('dates')
                    ->label('Dates for the new drafts (optional)')
                    ->addActionLabel('Add a date')
                    ->minItems(0)
                    ->maxItems(DuplicateEvent::MAX_DATES)
                    ->defaultItems(0)
                    ->helperText('Each draft inherits this match\'s host, range, discipline, flags and pricing. Tweak each draft before you submit it for approval.')
                    ->schema([
                        DatePicker::make('starts_on')
                            ->label('Date')
                            ->native(false)
                            ->required()
                            ->minDate(now()->startOfDay())
                            ->distinct(),
                    ]),
            ])
            ->visible(function (): bool {
                $event = $this->getRecord();
                $user = Auth::user();

                if (! $event instanceof Event || ! $user instanceof User) {
                    return false;
                }

                if ($user->is_staff) {
                    return true;
                }

                // Original submitter always keeps the ability to duplicate
                // their own match, even if staff later re-hosted it to a
                // different club during moderation. Mirrors the server-
                // side DuplicateEvent::authorise() check.
                if ($event->created_by === $user->id) {
                    return true;
                }

                return $event->host_organisation_id !== null
                    && $user->organisations()->whereKey($event->host_organisation_id)->exists();
            })
            ->action(function (array $data): void {
                $event = $this->getRecord();
                $user = Auth::user();

                if (! $event instanceof Event || ! $user instanceof User) {
                    return;
                }

                $dates = collect($data['dates'] ?? [])
                    ->pluck('starts_on')
                    ->filter()
                    ->values()
                    ->all();

                try {
                    if ($dates === []) {
                        // Classic single-clone path — organiser picks the date on
                        // the edit screen after landing.
                        $first = app(DuplicateEvent::class)($event, $user);
                        $count = 1;
                        $body = 'Set a new date and submit the draft for approval.';
                    } else {
                        $drafts = app(DuplicateEvent::class)->forDates($event, $user, $dates);
                        $first = $drafts->first();
                        $count = $drafts->count();
                        $body = $count === 1
                            ? 'Review the draft and submit it for approval.'
                            : 'Review each draft and submit them for approval. Opening the first one now.';
                    }
                } catch (AuthorizationException|InvalidArgumentException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();

                    return;
                }

                if (! $first instanceof Event) {
                    return;
                }

                Notification::make()
                    ->title($count === 1 ? 'Draft created' : $count.' drafts created')
                    ->body($body)
                    ->success()
                    ->send();

                $this->redirect(EventResource::getUrl('edit', ['record' => $first]));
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

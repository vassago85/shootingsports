<?php

namespace App\Filament\Desk\Resources\PayoutAccounts\Pages;

use App\Enums\PayoutStatus;
use App\Filament\Desk\Resources\PayoutAccounts\OrganisationPayoutAccountResource;
use App\Models\OrganisationPayoutAccount;
use App\Models\User;
use App\Policies\OrganisationPayoutAccountPolicy;
use App\Services\Paystack\BankDirectory;
use App\Services\Paystack\SubaccountEnroller;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

/**
 * Club-admin facing edit page. Reuses the staff form schema, but:
 *
 * - all form fields become read-only once the record reaches
 *   PendingApproval, Active, or Suspended (enforced by the policy's
 *   `update` method plus Filament's `->disabled()` guard on the form),
 * - Submit opens a modal whose checkbox must be ticked before
 *   SubaccountEnroller::submit() is called (which stamps
 *   terms_accepted_at + terms_version),
 * - approve / suspend / resume do not appear — those are staff-only
 *   actions on the admin resource.
 */
class EditOrganisationPayoutAccount extends EditRecord
{
    protected static string $resource = OrganisationPayoutAccountResource::class;

    public function form(Schema $schema): Schema
    {
        /** @var OrganisationPayoutAccount|null $record */
        $record = $this->record ?? null;

        return parent::form($schema)
            ->disabled(fn (): bool => $record !== null && ! OrganisationPayoutAccountPolicy::isEditable($record));
    }

    /**
     * Refuses a save when the record is locked and the actor is not
     * staff. Belt-and-braces against a crafted request that bypasses
     * the form's `->disabled()` guard.
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if ($record instanceof OrganisationPayoutAccount && ! OrganisationPayoutAccountPolicy::isEditable($record)) {
            $actor = Auth::user();

            if (! $actor instanceof User || ! $actor->is_staff) {
                Notification::make()
                    ->title('This payout account is locked.')
                    ->body('Email staff to suspend it so you can change the details.')
                    ->warning()
                    ->send();

                return $record;
            }
        }

        return parent::handleRecordUpdate($record, $data);
    }

    protected function afterSave(): void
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

        if ($record->bank_name !== $bank['name'] || $record->bank_enabled_for_verification !== (bool) $bank['enabled_for_verification']) {
            $record->forceFill([
                'bank_name' => $bank['name'],
                'bank_enabled_for_verification' => (bool) $bank['enabled_for_verification'],
            ])->save();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('validate')
                ->label('Validate account')
                ->icon(Heroicon::OutlinedShieldCheck)
                ->color('info')
                ->visible(fn (): bool => in_array(
                    $this->recordStatus(),
                    [PayoutStatus::Draft, PayoutStatus::ValidationFailed],
                    true,
                ))
                ->action(function (SubaccountEnroller $enroller): void {
                    /** @var OrganisationPayoutAccount $record */
                    $record = $this->getRecord();
                    $fresh = $enroller->validate($record);

                    $message = $fresh->validation_message ?? 'No response from Paystack.';

                    if ($fresh->validation_verified) {
                        Notification::make()
                            ->title('Account verified with the bank.')
                            ->body($message)
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Bank could not confirm the account.')
                            ->body($message)
                            ->danger()
                            ->send();
                    }

                    $this->refreshFormData(['status']);
                }),

            Action::make('submit')
                ->label('Submit to Paystack')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('primary')
                ->modalHeading('Submit to Paystack')
                ->modalDescription('Paystack takes the submission to KYC. A staff member reviews the account and marks it Active before shooters can pay entry fees online.')
                ->modalSubmitActionLabel('Submit')
                ->schema(function (): array {
                    /** @var OrganisationPayoutAccount $record */
                    $record = $this->getRecord();
                    $actor = Auth::user();

                    $fields = [
                        Checkbox::make('accept_payout_terms')
                            ->label(new HtmlString(
                                'I have read and accept the <a href="'.route('payout-terms').'" target="_blank" class="underline">payout terms</a>. '.
                                'Match fees settle straight to this account; Paystack takes its own processing fee off each transaction.',
                            ))
                            ->required()
                            ->accepted()
                            ->validationMessages([
                                'accepted' => 'You must accept the payout terms before submitting.',
                                'required' => 'You must accept the payout terms before submitting.',
                            ]),
                    ];

                    // Staff-only override: when the Paystack pre-check
                    // cannot run (e.g. the Shooting Sports Paystack
                    // wallet is empty and `/bank/validate` returns
                    // "insufficient balance"), staff can skip the
                    // pre-check and push the submission straight to
                    // `/subaccount`. The subaccount is created
                    // `is_verified=false` and still has to be KYC'd by
                    // hand on the Paystack dashboard before it is
                    // marked Active here.
                    if (
                        $actor instanceof User
                        && $actor->is_staff
                        && ! $record->validation_verified
                    ) {
                        $fields[] = Checkbox::make('force_submit')
                            ->label('Submit without the local bank-verification pre-check.')
                            ->helperText('Staff only. The subaccount is created unverified and still needs to be KYC\'d on the Paystack dashboard before it can be marked Active.')
                            ->default(false);
                    }

                    return $fields;
                })
                ->visible(fn (): bool => in_array(
                    $this->recordStatus(),
                    [PayoutStatus::Draft, PayoutStatus::ValidationFailed],
                    true,
                ))
                ->action(function (array $data, SubaccountEnroller $enroller): void {
                    /** @var OrganisationPayoutAccount $record */
                    $record = $this->getRecord();
                    $actor = Auth::user();

                    $forced = ($data['force_submit'] ?? false)
                        && $actor instanceof User
                        && $actor->is_staff;

                    if (! $record->validation_verified && ! $forced) {
                        Notification::make()
                            ->title('Validate the account first.')
                            ->body('Run "Validate account" so the bank confirms the details before pushing to Paystack.')
                            ->warning()
                            ->send();

                        return;
                    }

                    if (! ($data['accept_payout_terms'] ?? false)) {
                        // Belt-and-braces; the form rule already covers this.
                        Notification::make()
                            ->title('Accept the payout terms first.')
                            ->warning()
                            ->send();

                        return;
                    }

                    if (! $actor instanceof User) {
                        return;
                    }

                    try {
                        $enroller->submit($record, $actor);
                    } catch (\Throwable $e) {
                        report($e);

                        Notification::make()
                            ->title('Paystack rejected the submission.')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title($forced ? 'Subaccount created on Paystack. KYC it on the Paystack dashboard.' : 'Submitted to Paystack.')
                        ->body($forced
                            ? 'The subaccount exists but is still unverified. Finish the bank verification on the Paystack dashboard, then a staff member can mark it Active here.'
                            : 'A staff member will review the account and mark it Active. We will email you when it is live.')
                        ->success()
                        ->send();

                    $this->refreshFormData([
                        'status',
                        'submitted_at',
                    ]);
                }),
        ];
    }

    private function recordStatus(): ?PayoutStatus
    {
        $record = $this->getRecord();

        return $record instanceof OrganisationPayoutAccount ? $record->status : null;
    }
}

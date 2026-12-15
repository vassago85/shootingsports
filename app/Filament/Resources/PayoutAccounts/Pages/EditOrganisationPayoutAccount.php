<?php

namespace App\Filament\Resources\PayoutAccounts\Pages;

use App\Enums\PayoutStatus;
use App\Filament\Resources\PayoutAccounts\OrganisationPayoutAccountResource;
use App\Models\OrganisationPayoutAccount;
use App\Models\User;
use App\Services\Paystack\BankDirectory;
use App\Services\Paystack\SubaccountEnroller;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Checkbox;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Walk the record through its lifecycle from here. Each button calls
 * {@see SubaccountEnroller} so tests, tinker, and the admin all share
 * one code path.
 */
class EditOrganisationPayoutAccount extends EditRecord
{
    protected static string $resource = OrganisationPayoutAccountResource::class;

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
                ->visible(fn (): bool => $this->recordStatus() === PayoutStatus::Draft
                    || $this->recordStatus() === PayoutStatus::ValidationFailed)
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

                    $this->refreshFormData([
                        'status',
                    ]);
                }),

            Action::make('submit')
                ->label('Submit to Paystack')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('primary')
                ->modalDescription('This sends the account to Paystack and moves the record to Pending approval. Only an admin can mark it Active.')
                ->schema(function (): array {
                    /** @var OrganisationPayoutAccount $record */
                    $record = $this->getRecord();

                    if ($record->validation_verified) {
                        return [];
                    }

                    // Override for when Paystack's `/bank/validate`
                    // pre-check cannot run — e.g. the Paystack wallet
                    // is empty and returns "insufficient balance to
                    // perform account validation". Submission goes
                    // straight to `/subaccount`, which creates the
                    // subaccount `is_verified=false`. KYC still has to
                    // happen by hand on the Paystack dashboard before
                    // the account can be marked Active.
                    return [
                        Checkbox::make('force_submit')
                            ->label('Submit without the local bank-verification pre-check.')
                            ->helperText('The subaccount is created unverified and still needs to be KYC\'d on the Paystack dashboard before it can be marked Active.')
                            ->default(false),
                    ];
                })
                ->visible(fn (): bool => in_array(
                    $this->recordStatus(),
                    [PayoutStatus::Draft, PayoutStatus::ValidationFailed, PayoutStatus::PendingApproval, PayoutStatus::Active],
                    true,
                ))
                ->action(function (array $data, SubaccountEnroller $enroller): void {
                    /** @var OrganisationPayoutAccount $record */
                    $record = $this->getRecord();

                    $forced = (bool) ($data['force_submit'] ?? false);

                    if (! $record->validation_verified && ! $forced) {
                        Notification::make()
                            ->title('Validate the account first.')
                            ->body('Run "Validate account" so the bank confirms the details before pushing to Paystack.')
                            ->warning()
                            ->send();

                        return;
                    }

                    $staff = Auth::user();

                    if (! $staff instanceof User) {
                        return;
                    }

                    try {
                        $enroller->submit($record, $staff);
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
                            ? 'The subaccount exists but is still unverified. Finish the bank verification on the Paystack dashboard, then mark it Active here.'
                            : 'Review and mark Active once the KYC team is happy.')
                        ->success()
                        ->send();

                    $this->refreshFormData([
                        'status',
                        'paystack_subaccount_code',
                        'submitted_at',
                    ]);
                }),

            Action::make('approve')
                ->label('Approve')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription('Marks the club Active. Match-entry Paystack splits start settling here immediately.')
                ->visible(fn (): bool => $this->recordStatus() === PayoutStatus::PendingApproval)
                ->action(function (SubaccountEnroller $enroller): void {
                    $staff = Auth::user();

                    if (! $staff instanceof User) {
                        return;
                    }

                    /** @var OrganisationPayoutAccount $record */
                    $record = $this->getRecord();
                    $enroller->approve($record, $staff);

                    Notification::make()
                        ->title('Payout account is Active.')
                        ->body('Shooters can now pay entry fees for this club online.')
                        ->success()
                        ->send();

                    $this->refreshFormData(['status', 'approved_at']);
                }),

            Action::make('suspend')
                ->label('Suspend')
                ->icon(Heroicon::OutlinedNoSymbol)
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription('Pauses online entry fees for this club. They can still take payment off-site.')
                ->visible(fn (): bool => $this->recordStatus() === PayoutStatus::Active)
                ->action(function (SubaccountEnroller $enroller): void {
                    $staff = Auth::user();

                    if (! $staff instanceof User) {
                        return;
                    }

                    /** @var OrganisationPayoutAccount $record */
                    $record = $this->getRecord();
                    $enroller->suspend($record, $staff);

                    Notification::make()
                        ->title('Payout account suspended.')
                        ->warning()
                        ->send();

                    $this->refreshFormData(['status']);
                }),

            Action::make('resume')
                ->label('Resume')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('success')
                ->visible(fn (): bool => $this->recordStatus() === PayoutStatus::Suspended)
                ->action(function (SubaccountEnroller $enroller): void {
                    $staff = Auth::user();

                    if (! $staff instanceof User) {
                        return;
                    }

                    /** @var OrganisationPayoutAccount $record */
                    $record = $this->getRecord();
                    $enroller->resume($record, $staff);

                    Notification::make()
                        ->title('Payout account resumed.')
                        ->success()
                        ->send();

                    $this->refreshFormData(['status']);
                }),

            DeleteAction::make(),
        ];
    }

    private function recordStatus(): ?PayoutStatus
    {
        $record = $this->getRecord();

        return $record instanceof OrganisationPayoutAccount ? $record->status : null;
    }
}

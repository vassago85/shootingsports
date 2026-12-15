<?php

namespace App\Filament\Resources\PayoutAccounts;

use App\Enums\PayoutAccountType;
use App\Enums\PayoutDocumentType;
use App\Enums\PayoutStatus;
use App\Filament\Resources\PayoutAccounts\Pages\CreateOrganisationPayoutAccount;
use App\Filament\Resources\PayoutAccounts\Pages\EditOrganisationPayoutAccount;
use App\Filament\Resources\PayoutAccounts\Pages\ListOrganisationPayoutAccounts;
use App\Models\OrganisationPayoutAccount;
use App\Models\User;
use App\Services\Paystack\BankDirectory;
use App\Services\Paystack\SubaccountEnroller;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Staff-only admin for club settlement subaccounts.
 *
 * The flow mirrors the lifecycle in {@see SubaccountEnroller}:
 * Create a row with the club's bank details → run the "Validate account"
 * action → submit to Paystack → approve once Paystack KYC comes back
 * clean. An Active row + stamped `paystack_subaccount_code` is what the
 * EnterEvent gate checks before starting a match-fee split charge.
 *
 * Deliberately staff-only for now; the club-admin desk wizard is the
 * eventual self-service surface and will reuse the same service.
 */
class OrganisationPayoutAccountResource extends Resource
{
    protected static ?string $model = OrganisationPayoutAccount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Payout accounts';

    protected static ?string $modelLabel = 'payout account';

    protected static ?string $pluralModelLabel = 'payout accounts';

    public static function canAccess(): bool
    {
        return self::userIsStaff();
    }

    public static function canViewAny(): bool
    {
        return self::userIsStaff();
    }

    public static function canCreate(): bool
    {
        return self::userIsStaff();
    }

    public static function canEdit($record): bool
    {
        return self::userIsStaff();
    }

    public static function canDelete($record): bool
    {
        return self::userIsStaff();
    }

    public static function getNavigationBadge(): ?string
    {
        if (! self::userIsStaff()) {
            return null;
        }

        $count = OrganisationPayoutAccount::query()
            ->where('status', PayoutStatus::PendingApproval)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Club')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('organisation_id')
                            ->label('Club')
                            ->relationship(name: 'organisation', titleAttribute: 'name')
                            ->searchable()
                            ->required()
                            ->unique(
                                table: 'organisation_payout_accounts',
                                column: 'organisation_id',
                                ignoreRecord: true,
                            )
                            ->validationMessages([
                                'unique' => 'This club already has a payout account.',
                            ])
                            ->helperText('One payout account per club. Edit the existing row if the bank changes.'),
                    ]),

                Section::make('Bank account')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('account_holder_name')
                            ->label('Account holder')
                            ->required()
                            ->maxLength(120)
                            ->helperText('As it appears on the bank statement. Must match the SA ID or CIPC registration name below.'),
                        Select::make('bank_code')
                            ->label('Bank')
                            ->options(fn (): array => app(BankDirectory::class)->options())
                            ->searchable()
                            ->required()
                            ->afterStateUpdated(function ($state, callable $set): void {
                                $bank = app(BankDirectory::class)->find((string) $state);
                                $set('bank_name', $bank['name'] ?? null);
                                $set('bank_enabled_for_verification', (bool) ($bank['enabled_for_verification'] ?? false));
                            })
                            ->live(),
                        TextInput::make('bank_name')
                            ->label('Bank name')
                            ->disabled()
                            ->dehydrated()
                            ->helperText('Filled in from the bank select.'),
                        TextInput::make('account_number')
                            // Create: required. Edit: optional — leaving
                            // the field blank keeps the stored value,
                            // because the encrypted number is never
                            // rehydrated into the form (it lives on the
                            // model's $hidden list).
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->maxLength(32)
                            ->password()
                            ->revealable()
                            ->placeholder(fn (?OrganisationPayoutAccount $record): string => $record?->exists
                                ? $record->accountNumberEditPlaceholder()
                                : '')
                            ->extraInputAttributes(['inputmode' => 'numeric'])
                            ->rule('regex:/^[\d\s\-]+$/')
                            ->validationMessages(['regex' => 'Use digits only. Spaces and dashes are ignored.'])
                            ->helperText('Digits only — any spaces or dashes you type are stripped. Encrypted at rest; only the last four digits are shown in lists and receipts.'),
                        Select::make('account_type')
                            ->options(PayoutAccountType::class)
                            ->required()
                            ->default(PayoutAccountType::Business->value)
                            ->afterStateUpdated(function ($state, callable $set): void {
                                $type = PayoutAccountType::tryFrom((string) $state);
                                if ($type !== null) {
                                    $set('document_type', $type->documentType()->value);
                                }
                            })
                            ->live(),
                    ]),

                Section::make('KYC document')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Select::make('document_type')
                            ->options(PayoutDocumentType::class)
                            ->required()
                            ->default(PayoutDocumentType::BusinessRegistrationNumber->value),
                        TextInput::make('document_number')
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->maxLength(80)
                            ->password()
                            ->revealable()
                            ->placeholder(fn (?OrganisationPayoutAccount $record): string => $record?->exists
                                ? $record->documentNumberEditPlaceholder()
                                : '')
                            ->helperText('SA ID number for personal accounts, CIPC registration (e.g. 2012/123456/07) for business. Encrypted at rest. Leave blank on edit to keep the current value.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('organisation.name')
                    ->label('Club')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('bank_name')
                    ->label('Bank')
                    ->toggleable(),
                TextColumn::make('account_last_four')
                    ->label('Account')
                    ->formatStateUsing(fn (?string $state): string => $state ? '••••'.$state : '—'),
                TextColumn::make('paystack_subaccount_code')
                    ->label('Subaccount')
                    ->copyable()
                    ->toggleable(),
                TextColumn::make('submitted_at')
                    ->label('Submitted')
                    ->dateTime('j M Y H:i')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('approved_at')
                    ->label('Approved')
                    ->dateTime('j M Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(PayoutStatus::class),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrganisationPayoutAccounts::route('/'),
            'create' => CreateOrganisationPayoutAccount::route('/create'),
            'edit' => EditOrganisationPayoutAccount::route('/{record}/edit'),
        ];
    }

    private static function userIsStaff(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->is_staff === true;
    }
}

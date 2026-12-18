<?php

namespace App\Filament\Desk\Resources\PayoutAccounts;

use App\Enums\OrganisationUserRole;
use App\Enums\PayoutAccountType;
use App\Enums\PayoutDocumentType;
use App\Enums\PayoutStatus;
use App\Filament\Desk\Resources\ClubMembers\ClubMemberResource;
use App\Filament\Desk\Resources\PayoutAccounts\Pages\CreateOrganisationPayoutAccount;
use App\Filament\Desk\Resources\PayoutAccounts\Pages\EditOrganisationPayoutAccount;
use App\Filament\Desk\Resources\PayoutAccounts\Pages\ListOrganisationPayoutAccounts;
use App\Filament\Desk\Resources\PayoutAccounts\RelationManagers\ChangeHistoryRelationManager;
use App\Models\Organisation;
use App\Models\OrganisationPayoutAccount;
use App\Models\User;
use App\Services\Paystack\BankDirectory;
use App\Services\Paystack\SubaccountEnroller;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Self-service payout account for club admins.
 *
 * Mirrors the staff-facing resource under
 * {@see \App\Filament\Resources\PayoutAccounts\OrganisationPayoutAccountResource},
 * but scopes rows to clubs where the current user holds
 * {@see OrganisationUserRole::Admin}, and hides the approve / suspend /
 * resume actions — those stay staff-only.
 *
 * The lifecycle service ({@see SubaccountEnroller})
 * is shared with the admin path, so there is one truth about state
 * transitions and audit trail.
 */
class OrganisationPayoutAccountResource extends Resource
{
    protected static ?string $model = OrganisationPayoutAccount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    // Hidden from the sidebar — the payout account is a property of
    // the club, reached from the club edit page via a header action.
    // The resource stays registered so that action can route here.
    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $navigationLabel = 'Payout account';

    protected static ?string $modelLabel = 'payout account';

    protected static ?string $pluralModelLabel = 'payout accounts';

    protected static ?string $slug = 'payout-account';

    public static function getNavigationBadge(): ?string
    {
        $user = Auth::user();

        if (! $user instanceof User || $user->is_staff) {
            return null;
        }

        $count = static::getEloquentQuery()
            ->whereIn('status', [PayoutStatus::Draft, PayoutStatus::ValidationFailed])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function shouldRegisterNavigation(): bool
    {
        // Hidden from the sidebar — surfaced as a header action on
        // the club edit page (OrganisationResource\Pages\EditOrganisation).
        return false;
    }

    public static function canAccess(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && ($user->is_staff || $user->holdsAnyPayoutManagingRole());
    }

    public static function canCreate(): bool
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return false;
        }

        if ($user->is_staff) {
            return true;
        }

        // Non-staff can only create if at least one of the clubs they
        // admin doesn't already have a payout account.
        return self::manageableOrganisationIds()->isNotEmpty();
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
                            ->options(fn (?OrganisationPayoutAccount $record): array => self::organisationOptions($record))
                            ->searchable()
                            ->required()
                            ->disabled(fn (?OrganisationPayoutAccount $record): bool => $record !== null)
                            ->dehydrated()
                            ->unique(
                                table: 'organisation_payout_accounts',
                                column: 'organisation_id',
                                ignoreRecord: true,
                            )
                            ->validationMessages([
                                'unique' => 'This club already has a payout account.',
                            ])
                            ->helperText('One payout account per club. If the bank changes after approval, email staff so they can suspend it for a resubmission.'),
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
                            ->helperText('Digits only — any spaces or dashes you type are stripped. Encrypted at rest; only the last four digits are shown in receipts and lists.'),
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
            ->emptyStateHeading('No payout account yet')
            ->emptyStateDescription('Set up online entry fees so shooters can pay for your matches on the site. One payout account per club — match fees settle straight to your bank through Paystack.')
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ChangeHistoryRelationManager::class,
        ];
    }

    /**
     * Non-staff users see only the payout accounts for clubs where
     * they hold an approved Admin seat. Staff see every record so a
     * support ticket can be worked from either panel.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->is_staff) {
            return $query;
        }

        return $query->whereIn('organisation_id', self::adminOrganisationIds());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrganisationPayoutAccounts::route('/'),
            'create' => CreateOrganisationPayoutAccount::route('/create'),
            'edit' => EditOrganisationPayoutAccount::route('/{record}/edit'),
        ];
    }

    /**
     * Organisations where the current user holds an Admin seat — the
     * gate that decides what rows they may see and which clubs are
     * selectable on the create form. Mirrors the shape of
     * {@see ClubMemberResource::managedClubIds()}.
     *
     * @return list<int>
     */
    public static function adminOrganisationIds(): array
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return [];
        }

        return $user->organisationMemberships()
            ->whereIn('role', array_map(
                fn (OrganisationUserRole $role): string => $role->value,
                OrganisationUserRole::canManagePayouts(),
            ))
            ->pluck('organisation_id')
            ->all();
    }

    /**
     * Organisations the current user may still enrol a payout account
     * for — i.e. they admin it and it has no payout account yet.
     *
     * @return Collection<int, int>
     */
    public static function manageableOrganisationIds(): Collection
    {
        $adminIds = self::adminOrganisationIds();

        if ($adminIds === []) {
            return collect();
        }

        $taken = OrganisationPayoutAccount::query()
            ->whereIn('organisation_id', $adminIds)
            ->pluck('organisation_id')
            ->all();

        return collect($adminIds)->diff($taken)->values();
    }

    /**
     * Options for the Club select on the create form. On the edit
     * form the current organisation is always included so the picker
     * can still render while the field is disabled.
     *
     * @return array<int, string>
     */
    private static function organisationOptions(?OrganisationPayoutAccount $record): array
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return [];
        }

        if ($user->is_staff) {
            // Staff may enrol any club — same behaviour as /admin.
            return Organisation::query()
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all();
        }

        $ids = self::manageableOrganisationIds();

        if ($record !== null && $record->organisation_id !== null) {
            $ids = $ids->push($record->organisation_id)->unique();
        }

        if ($ids->isEmpty()) {
            return [];
        }

        return Organisation::query()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}

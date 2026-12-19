<?php

namespace App\Filament\Desk\Resources\Transactions;

use App\Enums\OrganisationUserRole;
use App\Enums\PaymentStatus;
use App\Filament\Desk\Resources\PayoutAccounts\OrganisationPayoutAccountResource;
use App\Filament\Desk\Resources\Transactions\Pages\ListTransactions;
use App\Models\Event;
use App\Models\Payment;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Club admin's record of every match-entry payment collected through
 * the site. Read-only — refunds stay a staff-only action on the
 * Payment admin side. Scoped to clubs the signed-in user holds an
 * Admin seat on; staff see every row.
 */
class TransactionResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Club';

    protected static ?string $navigationLabel = 'Transactions';

    protected static ?string $modelLabel = 'transaction';

    protected static ?string $pluralModelLabel = 'transactions';

    protected static ?int $navigationSort = 25;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Transaction')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('organisation.name')
                            ->label('Club'),
                        TextEntry::make('paid_at')
                            ->label('Paid')
                            ->dateTime('j M Y H:i')
                            ->placeholder('—'),
                        TextEntry::make('eventEntry.event.title')
                            ->label('Event')
                            ->columnSpanFull(),
                        TextEntry::make('eventEntry.user.name')
                            ->label('Shooter'),
                        TextEntry::make('eventEntry.division')
                            ->label('Division')
                            ->placeholder('—'),
                        TextEntry::make('status')
                            ->badge(),
                        TextEntry::make('reference')
                            ->label('Reference')
                            ->fontFamily('mono')
                            ->copyable(),
                    ]),

                Section::make('Amounts')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('gross_amount_cents')
                            ->label('Gross')
                            ->formatStateUsing(fn (int $state): string => self::rand($state)),
                        TextEntry::make('platform_fee_total_cents')
                            ->label('Platform fee (incl. VAT)')
                            ->state(fn (Payment $record): int => (int) $record->platform_fee_cents + (int) $record->vat_on_fee_cents)
                            ->formatStateUsing(fn (int $state): string => self::rand($state)),
                        TextEntry::make('paystack_fee_cents')
                            ->label('Paystack fee')
                            ->placeholder('—')
                            ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : self::rand($state)),
                        TextEntry::make('club_share_cents')
                            ->label('Net to club')
                            ->placeholder('—')
                            ->weight('bold')
                            ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : self::rand($state)),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('paid_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'eventEntry.event:id,title,slug,starts_at',
                'eventEntry.user:id,name,email',
                'organisation:id,name,slug',
            ]))
            ->columns([
                TextColumn::make('paid_at')
                    ->label('Paid')
                    ->dateTime('j M Y')
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('eventEntry.event.title')
                    ->label('Event')
                    ->description(fn (Payment $record): ?string => $record->eventEntry?->user?->name)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereHas('eventEntry.event', fn (Builder $event): Builder => $event
                            ->where('title', 'like', "%{$search}%"))
                        ->orWhereHas('eventEntry.user', fn (Builder $user): Builder => $user
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"))),
                TextColumn::make('gross_amount_cents')
                    ->label('Gross')
                    ->alignEnd()
                    ->formatStateUsing(fn (int $state): string => self::rand($state))
                    ->sortable(),
                TextColumn::make('platform_fee_total_cents')
                    ->label('Platform fee')
                    ->alignEnd()
                    ->state(fn (Payment $record): int => (int) $record->platform_fee_cents + (int) $record->vat_on_fee_cents)
                    ->formatStateUsing(fn (int $state): string => self::rand($state))
                    ->toggleable(),
                TextColumn::make('paystack_fee_cents')
                    ->label('Paystack')
                    ->alignEnd()
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : self::rand($state))
                    ->toggleable(),
                TextColumn::make('club_share_cents')
                    ->label('Net to club')
                    ->alignEnd()
                    ->weight('bold')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : self::rand($state))
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('organisation.name')
                    ->label('Club')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(PaymentStatus::class)
                    ->multiple(),
                SelectFilter::make('organisation_id')
                    ->label('Club')
                    ->relationship('organisation', 'name', modifyQueryUsing: fn (Builder $query): Builder => $query->whereIn('id', self::accessibleOrganisationIds()))
                    // A single-club admin has nothing to filter here.
                    ->visible(fn (): bool => count(self::accessibleOrganisationIds()) > 1),
                Filter::make('paid_between')
                    ->schema([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('to')->label('To'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, string $from): Builder => $q->whereDate('paid_at', '>=', $from))
                        ->when($data['to'] ?? null, fn (Builder $q, string $to): Builder => $q->whereDate('paid_at', '<=', $to))),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->emptyStateHeading('No transactions yet')
            ->emptyStateDescription(fn (): string => self::emptyStateDescription())
            ->emptyStateIcon(Heroicon::OutlinedCreditCard);
    }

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

        return $query->whereIn('organisation_id', self::accessibleOrganisationIds());
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && ($user->is_staff || $user->holdsAnyPayoutManagingRole());
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTransactions::route('/'),
        ];
    }

    /**
     * Organisation IDs where the current user holds a role that may
     * view payouts (today: Admin). Mirrors the scoping on
     * {@see OrganisationPayoutAccountResource::adminOrganisationIds()}
     * so the same seat that enrols the payout account sees the money
     * that comes through it.
     *
     * @return list<int>
     */
    public static function accessibleOrganisationIds(): array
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

    protected static function rand(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $value = number_format(abs($cents) / 100, 2, '.', ',');

        return $sign.'R'.$value;
    }

    /**
     * Shown on the empty list. Deliberately short and actionable —
     * either "set up payouts and shooters will start paying", or
     * "nothing yet, come back later".
     */
    protected static function emptyStateDescription(): string
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return '';
        }

        // Staff see every club — don't give them the "set up payouts" nudge.
        if ($user->is_staff) {
            return 'No match-entry payments have been collected on the site yet.';
        }

        $hasActivePayout = Event::query()
            ->whereIn('host_organisation_id', self::accessibleOrganisationIds())
            ->where('accepts_platform_entries', true)
            ->exists();

        return $hasActivePayout
            ? 'No match-entry payments yet. They appear here the moment a shooter pays online.'
            : 'Switch on platform entries on a match and share the link — payments land here as shooters settle.';
    }
}

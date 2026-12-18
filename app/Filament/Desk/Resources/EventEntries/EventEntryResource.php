<?php

namespace App\Filament\Desk\Resources\EventEntries;

use App\Enums\EntryStatus;
use App\Filament\Desk\Resources\EventEntries\Pages\ManageEventEntries;
use App\Models\AttendedEvent;
use App\Models\Event;
use App\Models\EventEntry;
use App\Models\Organisation;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Director desk — platform entries across clubs this person manages.
 * Shown in the nav only when at least one of their events takes
 * on-site entries (mockup s3).
 */
class EventEntryResource extends Resource
{
    protected static ?string $model = EventEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    // Entries live on the event they belong to — EventResource has an
    // EntriesRelationManager that renders the same list on the event
    // edit page. This resource is still used by its own page (staff
    // link to it from the Inbox and from reports), it just doesn't
    // need a sidebar leaf of its own.
    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $navigationLabel = 'Entries';

    protected static ?string $modelLabel = 'entry';

    protected static ?string $pluralModelLabel = 'entries';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('event.title')
                    ->label('Event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Shooter')
                    ->searchable(),
                TextColumn::make('user.email')
                    ->label('Email')
                    ->toggleable(),
                TextColumn::make('division')
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('Entered')
                    ->dateTime('j M Y H:i')
                    ->sortable(),
                IconColumn::make('attendance_confirmed')
                    ->label('Director confirmed')
                    ->boolean()
                    ->getStateUsing(function (EventEntry $record): bool {
                        return AttendedEvent::query()
                            ->where('user_id', $record->user_id)
                            ->where('event_id', $record->event_id)
                            ->whereNotNull('director_confirmed_at')
                            ->exists();
                    })
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->where('status', '!=', EntryStatus::Withdrawn->value))
            ->recordActions([
                Action::make('confirmAttendance')
                    ->label('Confirm attendance')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Confirm that this shooter attended the match. The attendance will be counted toward their SA Hunters / NATSHOOT dedicated-status activity, and the shooter will see your confirmation on their log.')
                    ->visible(fn (EventEntry $record): bool => self::canConfirmAttendance($record))
                    ->action(function (EventEntry $record): void {
                        self::confirmAttendance($record);
                    }),
            ])
            ->toolbarActions([]);
    }

    /**
     * True when the current user can confirm the shooter's attendance
     * for this entry and the entry is in a state where confirmation
     * makes sense (paid / confirmed, not withdrawn).
     */
    protected static function canConfirmAttendance(EventEntry $record): bool
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return false;
        }

        if ($record->status === EntryStatus::Withdrawn->value) {
            return false;
        }

        if ($user->is_staff) {
            return true;
        }

        return in_array($record->event_id, self::managedEventIds(), true);
    }

    protected static function confirmAttendance(EventEntry $record): void
    {
        $user = Auth::user();
        if (! $user instanceof User || ! self::canConfirmAttendance($record)) {
            return;
        }

        $event = $record->event;
        if ($event === null) {
            return;
        }

        $attendance = AttendedEvent::query()->firstOrNew([
            'user_id' => $record->user_id,
            'event_id' => $event->id,
        ]);

        if (! $attendance->exists) {
            $attendance->event_date = $event->starts_at?->toDateString() ?? now()->toDateString();
            $attendance->discipline_id = $event->discipline_id;
            $attendance->discipline_name_snapshot = $event->discipline?->name;
            $attendance->event_name_snapshot = $event->title;
            $attendance->host_snapshot = $event->hostOrganisation?->name;
            $attendance->venue_snapshot = $event->venue?->name;
        }

        $attendance->director_confirmed_at = now();
        $attendance->director_confirmed_by = $user->id;
        $attendance->save();

        Notification::make()
            ->title('Attendance confirmed')
            ->body('The shooter can now use this match on their NATSHOOT / SA Hunters supporting letter.')
            ->success()
            ->send();
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->whereHas('event.hostOrganisation', fn (Builder $organisation): Builder => $organisation->paid());
        $user = Auth::user();

        if ($user?->is_staff) {
            return $query;
        }

        return $query->whereIn('event_id', self::managedEventIds());
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return false;
        }

        // Staff / platform owner: show whenever any event in the system
        // actually accepts entries, so the nav isn't empty for them.
        if ($user->is_staff) {
            return Event::query()
                ->where(function (Builder $query): void {
                    $query->where('accepts_platform_entries', true)
                        ->orWhere('accepts_team_entries', true);
                })
                ->exists();
        }

        if (! $user->isDirectorDeskUser()) {
            return false;
        }

        $orgIds = $user->organisations()->pluck('organisations.id');

        if ($orgIds->isEmpty()) {
            return false;
        }

        $hasUnpaidClub = Organisation::query()
            ->whereIn('id', $orgIds)
            ->get()
            ->contains(fn (Organisation $organisation): bool => ! $organisation->isPaid());

        if ($hasUnpaidClub) {
            return true;
        }

        return Event::query()
            ->whereIn('host_organisation_id', $orgIds)
            ->where(function (Builder $query): void {
                $query->where('accepts_platform_entries', true)
                    ->orWhere('accepts_team_entries', true);
            })
            ->exists();
    }

    public static function shouldRegisterNavigation(): bool
    {
        // Hidden from the sidebar — entries appear as a relation on the
        // event edit page. The resource still handles direct URLs so
        // deep links from the Inbox and from reports keep working.
        return false;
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
            'index' => ManageEventEntries::route('/'),
        ];
    }

    /**
     * @return list<int>
     */
    protected static function managedEventIds(): array
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return [];
        }

        $orgIds = $user->organisations()->pluck('organisations.id');

        if ($orgIds->isEmpty()) {
            return [];
        }

        return Event::query()
            ->whereIn('host_organisation_id', $orgIds)
            ->pluck('id')
            ->all();
    }
}

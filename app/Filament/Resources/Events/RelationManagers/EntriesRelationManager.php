<?php

namespace App\Filament\Resources\Events\RelationManagers;

use App\Enums\EntryStatus;
use App\Models\AttendedEvent;
use App\Models\Event;
use App\Models\EventEntry;
use App\Services\AttendedEvents\ConfirmEntryAttendance;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class EntriesRelationManager extends RelationManager
{
    protected static string $relationship = 'entries';

    protected static ?string $title = 'Entries';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label('Shooter')->searchable(),
                TextColumn::make('user.email')->label('Email'),
                TextColumn::make('division')->placeholder('—'),
                TextColumn::make('status')->badge(),
                TextColumn::make('payment_status')->label('Payment')->badge(),
                IconColumn::make('attended')
                    ->label('Attended')
                    ->icon(fn (EventEntry $entry): string => $this->isConfirmed($entry) ? 'heroicon-o-check-circle' : 'heroicon-o-minus-circle')
                    ->color(fn (EventEntry $entry): string => $this->isConfirmed($entry) ? 'success' : 'gray')
                    ->tooltip(fn (EventEntry $entry): string => $this->isConfirmed($entry)
                        ? 'Confirmed by the organiser. Stamped on the shooter\'s /me/log.'
                        : 'Not yet confirmed.'),
                TextColumn::make('created_at')->dateTime('j M Y H:i')->label('Entered'),
            ])
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->where('status', '!=', EntryStatus::Withdrawn->value))
            ->recordActions([
                Action::make('confirmAttended')
                    ->label('Confirm attended')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (EventEntry $entry): bool => $entry->user_id !== null && ! $this->isConfirmed($entry))
                    ->requiresConfirmation()
                    ->modalDescription('Marks this shooter as attended. The entry lands on their /me/log with a director-confirmed tick that counts toward dedicated-status renewals.')
                    ->action(fn (EventEntry $entry) => $this->confirmAttendance($entry)),
                Action::make('unconfirmAttended')
                    ->label('Unconfirm')
                    ->icon('heroicon-o-x-circle')
                    ->color('gray')
                    ->visible(fn (EventEntry $entry): bool => $entry->user_id !== null && $this->isConfirmed($entry))
                    ->requiresConfirmation()
                    ->modalDescription('Removes the director-confirmed tick. The log entry itself is kept — the shooter can delete it from /me/log if they want.')
                    ->action(fn (EventEntry $entry) => $this->unconfirmAttendance($entry)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('confirmSelected')
                        ->label('Confirm attended')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalDescription('Stamps the organiser-confirmed tick on every selected entry. Shooters linked to an account will see the match on their /me/log.')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records): void {
                            $done = 0;

                            foreach ($records as $entry) {
                                /** @var EventEntry $entry */
                                if ($entry->user_id === null) {
                                    continue;
                                }

                                $this->confirmAttendance($entry);
                                $done++;
                            }

                            Notification::make()
                                ->title($done.' '.($done === 1 ? 'entry' : 'entries').' confirmed.')
                                ->success()
                                ->send();
                        }),
                ]),
            ]);
    }

    private function isConfirmed(EventEntry $entry): bool
    {
        if ($entry->user_id === null) {
            return false;
        }

        return AttendedEvent::query()
            ->where('user_id', $entry->user_id)
            ->where('event_id', $entry->event_id)
            ->whereNotNull('director_confirmed_at')
            ->exists();
    }

    private function confirmAttendance(EventEntry $entry): void
    {
        $event = $this->getOwnerRecord();

        if (! $event instanceof Event) {
            return;
        }

        ConfirmEntryAttendance::confirm($event, $entry, Auth::id());
    }

    private function unconfirmAttendance(EventEntry $entry): void
    {
        ConfirmEntryAttendance::release($entry);
    }
}

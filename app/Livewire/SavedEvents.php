<?php

namespace App\Livewire;

use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Member's saved upcoming events, soonest first.
 *
 * Uses the existing savedEvents relation from User so a save made on
 * the website shows up here and vice versa. Past events are hidden
 * via Event::scopeUpcoming(), the same scope the public calendar
 * uses, so a cancelled or expired save does not clutter the list.
 *
 * Opting out of change alerts lives here too: one checkbox that
 * writes `emails_saved_change_alerts_enabled` on the user. The same
 * flag is exposed on /me/settings, so changing it on either surface
 * stays in sync.
 */
class SavedEvents extends Component
{
    public bool $changeAlertsEnabled = true;

    public function mount(): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $this->changeAlertsEnabled = (bool) $user->emails_saved_change_alerts_enabled;
    }

    public function toggleChangeAlerts(): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $this->changeAlertsEnabled = ! $this->changeAlertsEnabled;

        $user->forceFill([
            'emails_saved_change_alerts_enabled' => $this->changeAlertsEnabled,
        ])->save();
    }

    /**
     * @return Collection<int, Event>
     */
    private function upcomingSavedEvents(): Collection
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return new Collection;
        }

        return Event::query()
            ->upcoming()
            ->whereIn('id', $user->savedEvents()->pluck('events.id'))
            ->with(['hostOrganisation.parent', 'venue', 'disciplines', 'flags'])
            ->orderBy('starts_at')
            ->get();
    }

    #[Layout('components.layouts.public', ['title' => 'Saved events'])]
    public function render()
    {
        return view('livewire.saved-events', [
            'events' => $this->upcomingSavedEvents(),
        ]);
    }
}

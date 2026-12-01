<?php

namespace App\Livewire\Settings;

use App\Mail\FirearmEnquiryReminder;
use App\Models\FirearmEnquiryUpdate;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Pro-shooter firearm-enquiry log.
 *
 * There is no SAPS API and no automated fetch — the shooter writes
 * down what SAPS told them (or the DFO office they visited), the row
 * is saved, and a reminder email is queued back to them so the same
 * note also lands in their inbox.
 *
 * Free users can open the page read-only and are nudged to the
 * upgrade flow. Staff can save on a user's behalf by visiting the
 * admin view — this public page saves to the viewer's own log only.
 */
class FirearmEnquiryLog extends Component
{
    public string $reference = '';

    public string $status = 'new';

    public string $body = '';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
    }

    public function save(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        if (! $this->viewerCanEdit($user)) {
            return;
        }

        $data = $this->validate(
            rules: [
                'reference' => ['nullable', 'string', 'max:120'],
                'status' => ['required', Rule::in(array_keys(FirearmEnquiryUpdate::STATUSES))],
                'body' => ['required', 'string', 'min:4', 'max:2000'],
            ],
            attributes: [
                'reference' => 'reference number',
                'status' => 'status',
                'body' => 'update',
            ],
        );

        $update = FirearmEnquiryUpdate::query()->create([
            'user_id' => $user->id,
            'created_by' => $user->id,
            'reference' => $data['reference'] !== '' ? $data['reference'] : null,
            'status' => $data['status'],
            'body' => $data['body'],
            'recorded_at' => now(),
        ]);

        Mail::to($user)->queue(new FirearmEnquiryReminder($user->fresh(), $update));

        $this->reset(['reference', 'body']);
        $this->status = 'new';

        session()->flash('status', 'Firearm-enquiry update saved — a reminder is on its way to your inbox.');
    }

    public function viewerCanEdit(User $user): bool
    {
        return $user->is_staff || $user->isPro();
    }

    /** @return array<string, string> */
    public function statuses(): array
    {
        return FirearmEnquiryUpdate::STATUSES;
    }

    #[Layout('components.layouts.public', ['title' => 'Firearm enquiry log'])]
    public function render()
    {
        $viewer = auth()->user();

        $updates = $viewer instanceof User
            ? FirearmEnquiryUpdate::query()
                ->where('user_id', $viewer->id)
                ->orderByDesc('recorded_at')
                ->limit(50)
                ->get()
            : collect();

        return view('livewire.settings.firearm-enquiry-log', [
            'user' => $viewer,
            'canEdit' => $viewer instanceof User && $this->viewerCanEdit($viewer),
            'updates' => $updates,
        ]);
    }
}

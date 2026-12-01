<div>
    <main id="main">
        <section class="page-hero">
            <div class="wrap" style="max-width:760px">
                <p class="label">Settings</p>
                <h1>Firearm enquiry log</h1>
                <p class="lede">
                    A private notepad for your SAPS firearm enquiries. There is no live
                    feed — we only record what you were told, and we email the note back to
                    you so it also lives in your inbox.
                </p>
            </div>
        </section>

        <section class="block">
            <div class="wrap" style="max-width:760px">
                @if (session('status'))
                    <div class="ded-notice ded-notice-success" role="status" aria-live="polite">
                        {{ session('status') }}
                    </div>
                @endif

                @if (! $canEdit)
                    <div class="ded-notice ded-notice-pro">
                        <strong>The firearm enquiry log is a Pro feature.</strong>
                        @if (config('plans.pro_enabled'))
                            <p><a href="{{ route('upgrade') }}">Upgrade to Pro</a> to save enquiry updates and get the reminder email.</p>
                        @else
                            <p>Saving enquiry updates opens with Pro.</p>
                        @endif
                    </div>
                @endif

                <form wire:submit.prevent="save" class="ded-form" novalidate>
                    <div class="ded-form-card">
                        <div class="ded-field">
                            <label for="fel-reference"><b>Reference</b></label>
                            <p class="ded-help">SAPS 517, DFO reference, application number — whatever you were given. Leave blank if none.</p>
                            <input id="fel-reference" type="text" wire:model="reference"
                                maxlength="120" class="ded-input" autocomplete="off" @disabled(! $canEdit)>
                            @error('reference')<span class="ded-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="ded-field">
                            <label for="fel-status"><b>Status</b></label>
                            <p class="ded-help">Where the enquiry stands today.</p>
                            <select id="fel-status" wire:model="status" class="ded-input" @disabled(! $canEdit)>
                                @foreach ($this->statuses() as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status')<span class="ded-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="ded-field">
                            <label for="fel-body"><b>Update</b></label>
                            <p class="ded-help">What SAPS or the DFO office told you. You'll get this back by email.</p>
                            <textarea id="fel-body" wire:model="body" rows="5" maxlength="2000"
                                class="ded-input" @disabled(! $canEdit)></textarea>
                            @error('body')<span class="ded-error">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="ded-actions">
                        @if ($canEdit)
                            <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">
                                <span wire:loading.remove wire:target="save">Save update</span>
                                <span wire:loading wire:target="save">Saving…</span>
                            </button>
                        @endif
                        <a class="btn ghost" href="{{ route('me') }}">Back to my page</a>
                    </div>
                </form>

                <h2 class="block-title" style="margin-top:2rem">Previous updates</h2>
                @if ($updates->isEmpty())
                    <p class="empty-state">No updates logged yet.</p>
                @else
                    <ul class="ded-log">
                        @foreach ($updates as $entry)
                            <li class="ded-log-item">
                                <div class="ded-log-meta">
                                    <strong>{{ \App\Models\FirearmEnquiryUpdate::STATUSES[$entry->status] ?? $entry->status }}</strong>
                                    <span>{{ $entry->recorded_at?->timezone('Africa/Johannesburg')->format('d M Y H:i') }}</span>
                                    @if ($entry->reference)
                                        <span>Ref: {{ $entry->reference }}</span>
                                    @endif
                                </div>
                                <p>{{ $entry->body }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </main>
</div>

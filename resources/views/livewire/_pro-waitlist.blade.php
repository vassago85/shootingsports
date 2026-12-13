<div class="empty" style="margin-top:22px" data-test="pro-waitlist">
    @if ($onWaitlist)
        <p><b>You are on the waitlist.</b></p>
        <p style="margin-top:8px">We will email you when Pro opens. No card, no charge, no auto-signup.</p>
        <p style="margin-top:14px">
            <a class="btn ghost" href="{{ route('me') }}">Back to My home</a>
        </p>
    @else
        <p><b>Join the waitlist.</b> We will email you the moment Pro opens.</p>
        <p style="margin-top:14px">
            <button type="button" class="btn" wire:click="joinWaitlist" wire:loading.attr="disabled" wire:target="joinWaitlist">Join the waitlist</button>
        </p>
        <p style="margin-top:10px;font-size:13px">No payment page. Nothing charges. We only email when Pro is ready.</p>
    @endif
</div>

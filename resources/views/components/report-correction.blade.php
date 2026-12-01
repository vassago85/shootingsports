@props([
    'type',
    'subjectId',
])

@php
    // The component can be mounted twice on the same page — scope every
    // id with the subject so `for`/`id` stay unique and screen readers
    // name the right control. aria-describedby points each error at
    // its field; aria-invalid turns on when that field has a message.
    $scope = $type.'-'.$subjectId;
    $reasonId = 'correction-reason-'.$scope;
    $detailsId = 'correction-details-'.$scope;
    $nameId = 'correction-name-'.$scope;
    $emailId = 'correction-email-'.$scope;
    $formTitleId = 'correction-title-'.$scope;
@endphp

<details class="report-correction" @if ($errors->any()) open @endif>
    <summary id="{{ $formTitleId }}">Report a correction</summary>
    <form
        method="post"
        action="{{ route('corrections.store') }}"
        aria-labelledby="{{ $formTitleId }}"
        style="margin-top:14px;display:grid;gap:10px;max-width:520px"
    >
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">
        <input type="hidden" name="subject_id" value="{{ $subjectId }}">
        <input type="text" name="company_website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        <label for="{{ $reasonId }}">What is wrong</label>
        <select
            id="{{ $reasonId }}"
            name="reason"
            required
            @if ($errors->has('reason')) aria-invalid="true" aria-describedby="{{ $reasonId }}-error" @endif
        >
            <option value="">Choose one</option>
            <option value="wrong_date" @selected(old('reason') === 'wrong_date')>Wrong date</option>
            <option value="wrong_province" @selected(old('reason') === 'wrong_province')>Wrong province</option>
            <option value="wrong_venue" @selected(old('reason') === 'wrong_venue')>Wrong venue</option>
            <option value="other" @selected(old('reason') === 'other')>Other</option>
        </select>
        @error('reason')<span id="{{ $reasonId }}-error">{{ $message }}</span>@enderror

        <label for="{{ $detailsId }}">Details</label>
        <textarea
            id="{{ $detailsId }}"
            name="details"
            rows="4"
            required
            minlength="10"
            maxlength="2000"
            @if ($errors->has('details')) aria-invalid="true" aria-describedby="{{ $detailsId }}-error" @endif
        >{{ old('details') }}</textarea>
        @error('details')<span id="{{ $detailsId }}-error">{{ $message }}</span>@enderror

        <label for="{{ $nameId }}">Your name</label>
        <input
            id="{{ $nameId }}"
            name="submitter_name"
            type="text"
            value="{{ old('submitter_name') }}"
            required
            maxlength="120"
            autocomplete="name"
            @if ($errors->has('submitter_name')) aria-invalid="true" aria-describedby="{{ $nameId }}-error" @endif
        >
        @error('submitter_name')<span id="{{ $nameId }}-error">{{ $message }}</span>@enderror

        <label for="{{ $emailId }}">Email</label>
        <input
            id="{{ $emailId }}"
            name="submitter_email"
            type="email"
            value="{{ old('submitter_email') }}"
            required
            maxlength="255"
            autocomplete="email"
            @if ($errors->has('submitter_email')) aria-invalid="true" aria-describedby="{{ $emailId }}-error" @endif
        >
        @error('submitter_email')<span id="{{ $emailId }}-error">{{ $message }}</span>@enderror

        @if ($turnstileSiteKey = \App\Support\Turnstile::siteKey())
            <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}"></div>
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endif
        @error('cf-turnstile-response')<span>{{ $message }}</span>@enderror

        <button type="submit" class="btn">Send correction</button>
    </form>
</details>

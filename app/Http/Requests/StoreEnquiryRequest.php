<?php

namespace App\Http\Requests;

use App\Support\Turnstile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class StoreEnquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $productKeys = array_keys(config('advertising.products', []));
        $termKeys = array_keys(config('advertising.term_options', []));

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['nullable', 'string', 'max:180'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
            // pro_waitlist is dispatched only via the Livewire component
            // (never through this public form), but leaving it out of
            // the whitelist would let a bad actor spoof one via curl.
            'type' => ['required', 'in:general,advertise,listing,pro_waitlist'],
            'about_type' => ['nullable', 'in:organisation,provider,venue,event'],
            'about_id' => ['nullable', 'integer'],
            // Advertise rate-card product key. Optional — an enquiry
            // that says "not sure, send me options" is valid.
            'product' => $productKeys === []
                ? ['nullable']
                : ['nullable', 'string', Rule::in($productKeys)],
            // Term chosen on the rate card. Only relevant for products
            // that carry one (discipline + Cat B ads). An unknown term
            // is rejected so a form that drifts out of sync fails loud.
            'term' => $termKeys === []
                ? ['nullable']
                : ['nullable', 'string', Rule::in($termKeys)],
            // Honeypot — must stay empty.
            'company_website' => ['nullable', 'max:0'],
            // Time trap — form rendered_at must be at least 3 seconds ago.
            'form_loaded_at' => ['required', 'integer'],
            'cf-turnstile-response' => [Turnstile::isConfigured() ? 'required' : 'nullable', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if (! Turnstile::verify(
                $this->input('cf-turnstile-response'),
                $this->ip(),
            )) {
                $validator->errors()->add(
                    'cf-turnstile-response',
                    'Please complete the security check and try again.',
                );
            }
        });
    }

    protected function prepareForValidation(): void
    {
        if (filled($this->input('company_website'))) {
            throw ValidationException::withMessages([
                'body' => 'Unable to submit this enquiry.',
            ]);
        }

        $loadedAt = (int) $this->input('form_loaded_at');
        if ($loadedAt > 0 && (time() - $loadedAt) < 3) {
            throw ValidationException::withMessages([
                'body' => 'Please wait a moment and try again.',
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'company_website.max' => 'Unable to submit this enquiry.',
        ];
    }
}

<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * One or more email addresses separated by commas, semicolons, or
 * whitespace. Used on a listing's enquiry-email field so a range
 * hosted by several clubs can fan a single enquiry out to all of
 * them without a schema change.
 */
class CommaSeparatedEmails implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value)) {
            $fail('The :attribute must be one or more email addresses, separated by commas.');

            return;
        }

        $pieces = preg_split('/[\s,;]+/', trim($value)) ?: [];
        $pieces = array_filter($pieces, static fn (string $piece): bool => $piece !== '');

        if ($pieces === []) {
            return;
        }

        foreach ($pieces as $piece) {
            if (filter_var($piece, FILTER_VALIDATE_EMAIL) === false) {
                $fail("{$piece} is not a valid email address.");

                return;
            }
        }
    }
}

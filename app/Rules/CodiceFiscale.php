<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Same check as the `codice_fiscale_insert_trigger` in the original
 * LiquidFeedback-derived core.sql: exactly 16 characters, or empty.
 */
class CodiceFiscale implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (strlen((string) $value) !== 16) {
            $fail('Il campo :attribute deve essere lungo esattamente 16 caratteri.');
        }
    }
}

<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Translation\PotentiallyTranslatedString;

class PlateFormat implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param Closure(string, ?string=): PotentiallyTranslatedString $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $plate = Str::upper(trim($value));

        $patternRenavam = '/^[A-Z]{3}\d{4}$/';       // Formato: AAA1234
        $patternMercosul = '/^[A-Z]{3}\d[A-Z]\d{2}$/'; // Formato: AAA1B23

        if (!preg_match($patternRenavam, $plate) && !preg_match($patternMercosul, $plate)) {
            $fail('O campo :attribute não possui um formato de placa válido (ex: AAA1234 ou AAA1B23).');
        }
    }
}

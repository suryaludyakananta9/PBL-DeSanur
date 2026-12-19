<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Nama orang: huruf (semua bahasa), spasi, titik, apostrof, dan tanda hubung. */
class PersonName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! preg_match("/^[\\pL\\pM][\\pL\\pM\\s.'\\-]*$/u", (string) $value)) {
            $fail(__(':Attribute hanya boleh berisi huruf, spasi, titik, apostrof, dan tanda hubung.'));
        }
    }
}

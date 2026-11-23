<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * URL aman: hanya http/https dengan host yang valid.
 * Mencegah skema berbahaya seperti javascript: atau data: (pencegahan XSS).
 */
class SafeUrl implements ValidationRule
{
    public function __construct(private int $max = 255) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (string) $value;
        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
        $host = (string) parse_url($value, PHP_URL_HOST);

        if (strlen($value) > $this->max) {
            $fail(":Attribute maksimal {$this->max} karakter.");
        } elseif (! filter_var($value, FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true) || $host === '') {
            $fail(__(':Attribute harus berupa URL yang valid (diawali http:// atau https://).'));
        }
    }
}

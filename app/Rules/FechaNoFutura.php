<?php

namespace App\Rules;

use App\Support\FechaParaguay;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Fecha real (AAAA-MM-DD, sin 31 de febrero) que no sea posterior a HOY en Paraguay.
 * Combinar con 'date_format:Y-m-d'. Hoy es válido; mañana no.
 */
class FechaNoFutura implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $fail(':attribute no es una fecha válida.');

            return;
        }
        if ($value > FechaParaguay::hoy()) {
            $fail(':attribute no puede ser posterior a hoy.');
        }
    }
}

<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nombre o apellido de una PERSONA: letras Unicode (tildes, ñ, ü…), espacios internos,
 * apóstrofes (' ’) y guiones. Sin dígitos ni símbolos. Debe empezar y terminar en letra.
 * No usar para nombres de clínicas, direcciones ni texto libre. No altera el valor.
 */
class NombrePersona implements ValidationRule
{
    public const PATRON = "/^\p{L}(?:[\p{L}\p{M}\s'’-]*[\p{L}\p{M}])?$/u";

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return; // la obligatoriedad la decide 'required'
        }
        if (! is_string($value) || trim($value) === '') {
            $fail('Completá :attribute.');

            return;
        }
        if (! preg_match(self::PATRON, trim($value))) {
            $fail(':attribute solo puede tener letras, espacios, apóstrofes y guiones.');
        }
    }
}

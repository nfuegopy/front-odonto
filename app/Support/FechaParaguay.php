<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Fecha "de hoy" en Paraguay (America/Asuncion), calculada en PHP. No se usa la zona
 * horaria de la app (UTC): entre las 21:00 y las 24:00 de Paraguay, UTC ya es "mañana".
 */
final class FechaParaguay
{
    public const TZ = 'America/Asuncion';

    public static function hoy(): string
    {
        return CarbonImmutable::now(self::TZ)->toDateString();
    }
}

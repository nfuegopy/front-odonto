<?php

namespace Tests\Unit;

use App\Rules\FechaNoFutura;
use App\Rules\NombrePersona;
use App\Support\FechaParaguay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/** Reglas de validación de persona del frontend (primera capa; la API sigue validando). */
class ReglasValidacionPersonaTest extends TestCase
{
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function pasa(mixed $valor, object $regla): bool
    {
        return Validator::make(['v' => $valor], ['v' => ['nullable', $regla]])->passes();
    }

    public function test_nombres_de_persona_validos(): void
    {
        foreach (['José Antonio', 'María José', 'Ana-María', "O'Connor", 'O’Brien', 'Ñandutí', 'Müller'] as $v) {
            $this->assertTrue($this->pasa($v, new NombrePersona), $v);
        }
    }

    public function test_nombres_de_persona_invalidos(): void
    {
        foreach (['Juan123', 'Pedro!!!', 'Ana@', '12345', '#Luis', '-Ana', 'Ana*'] as $v) {
            $this->assertFalse($this->pasa($v, new NombrePersona), $v);
        }
        $this->assertTrue($this->pasa(null, new NombrePersona)); // la obligatoriedad la decide 'required'
        // Solo espacios: Laravel no aplica reglas no implícitas a cadenas en blanco; 'required' las rechaza.
        $this->assertFalse(Validator::make(['v' => '   '], ['v' => ['required', new NombrePersona]])->passes());
    }

    public function test_fecha_no_futura_usa_hoy_de_paraguay_y_no_utc(): void
    {
        // 22:30 del 10/12 en Paraguay = 01:30 UTC del 11/12.
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-11 01:30:00', 'UTC'));
        $this->assertSame('2026-12-10', FechaParaguay::hoy());
        $this->assertTrue($this->pasa('2026-12-10', new FechaNoFutura));  // hoy
        $this->assertTrue($this->pasa('2026-12-09', new FechaNoFutura));  // ayer
        $this->assertFalse($this->pasa('2026-12-11', new FechaNoFutura)); // mañana en Paraguay (hoy en UTC)
    }

    public function test_fecha_no_futura_rechaza_fechas_imposibles(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 12:00:00', 'UTC'));
        $this->assertTrue($this->pasa('2024-02-29', new FechaNoFutura));
        $this->assertFalse($this->pasa('2025-02-29', new FechaNoFutura));
        $this->assertFalse($this->pasa('2026-02-31', new FechaNoFutura));
        $this->assertFalse($this->pasa('10/12/2026', new FechaNoFutura));
    }
}

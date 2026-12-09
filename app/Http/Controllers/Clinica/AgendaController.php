<?php

namespace App\Http\Controllers\Clinica;

use App\Http\Controllers\Clinica\Concerns\TraduceErroresApi;
use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use App\Http\Helpers\ClinicContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * V3 — Agenda de la clínica elegida.
 *
 * Zona horaria: la API trabaja en UTC; ESTE controlador convierte desde y hacia
 * America/Asuncion con la base de zonas de PHP (al día: Paraguay es UTC-3 todo el año
 * desde 2024). La interfaz recibe fecha y hora ya convertidas y nunca depende de la
 * base de zonas del navegador (algunas siguen aplicando el horario de verano viejo).
 */
class AgendaController extends Controller
{
    use TraduceErroresApi;

    public const TZ = 'America/Asuncion';

    public const DURACIONES = [15, 20, 30, 45, 60, 90, 120];

    public function index(Request $request): Response
    {
        $vista = $request->query('vista') === 'semana' ? 'semana' : 'dia';
        $fecha = $this->fecha($request->query('fecha'));
        $desde = $vista === 'semana' ? $fecha->startOfWeek(CarbonImmutable::MONDAY) : $fecha;
        $hasta = $desde->addDays($vista === 'semana' ? 7 : 1);
        $profesionalId = filter_var($request->query('profesional'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

        $props = [
            'vista' => $vista,
            'fecha' => $fecha->toDateString(),
            'hoy' => CarbonImmutable::now(self::TZ)->toDateString(),
            'dias' => $this->dias($desde, $vista === 'semana' ? 7 : 1),
            'anterior' => ($vista === 'semana' ? $fecha->subWeek() : $fecha->subDay())->toDateString(),
            'siguiente' => ($vista === 'semana' ? $fecha->addWeek() : $fecha->addDay())->toDateString(),
            'profesionalId' => $profesionalId,
            'profesionales' => [],
            'turnos' => [],
            'duraciones' => self::DURACIONES,
            'puedeEditar' => ClinicContext::can('clinic.appointments.write'),
            'error' => null,
        ];

        try {
            $prof = ApiHelper::getAsUser('clinic/professionals', ['status' => 'active', 'limit' => 100])->json();
            $props['profesionales'] = array_values(array_map(fn ($p) => [
                'id' => (int) $p['id'],
                'nombre' => trim(($p['persona']['nombre'] ?? '').' '.($p['persona']['apellido'] ?? '')),
                'especialidad' => (string) ($p['especialidad'] ?? ''),
            ], is_array($prof['data'] ?? null) ? $prof['data'] : []));

            $turnos = ApiHelper::getAsUser('clinic/appointments', array_filter([
                'from' => $desde->toIso8601String(),
                'to' => $hasta->toIso8601String(),
                'profesional_id' => $profesionalId,
            ]))->json();
            $props['turnos'] = array_values(array_map([$this, 'turnoLocal'], is_array($turnos) ? $turnos : []));
            $status = 200;
        } catch (RequestException|ConnectionException $e) {
            [$props['error'], $status] = $this->estadoError($e);
        }

        return Inertia::render('Clinica/Agenda/Index', $props)->toResponse($request)->setStatusCode($status);
    }

    /** Búsqueda de pacientes ACTIVOS para el alta de turno (JSON). */
    public function pacientes(Request $request): JsonResponse
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }
        try {
            $p = ApiHelper::getAsUser('clinic/patients', ['q' => $q, 'status' => 'active', 'limit' => 10])->json();

            return response()->json(array_values(array_map(fn ($x) => [
                'id' => (int) $x['id'],
                'persona_id' => (int) ($x['persona']['id'] ?? 0),
                'numero_ficha' => (int) ($x['numero_ficha'] ?? 0),
                'nombre' => trim(($x['persona']['nombre'] ?? '').' '.($x['persona']['apellido'] ?? '')),
                'documento' => $x['persona']['documento_numero'] ?? null,
            ], is_array($p['data'] ?? null) ? $p['data'] : [])));
        } catch (RequestException|ConnectionException $e) {
            return response()->json([], $this->estadoError($e)[1]);
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate($this->reglas() + [
            'paciente_id' => ['required', 'integer', 'min:1'],
            'motivo' => ['nullable', 'string', 'max:200'],
        ]);
        try {
            ApiHelper::createAsUser('clinic/appointments', array_filter([
                'paciente_id' => (int) $d['paciente_id'],
                'profesional_id' => (int) $d['profesional_id'],
                'starts_at' => $this->instante($d['fecha'], $d['hora']),
                'duracion_min' => (int) $d['duracion_min'],
                'motivo' => isset($d['motivo']) ? (trim($d['motivo']) ?: null) : null,
            ], fn ($v) => $v !== null));
        } catch (RequestException|ConnectionException $e) {
            throw $this->erroresFormulario($e);
        }

        return back()->with('success', 'Turno agendado.');
    }

    public function reprogramar(Request $request, int $turno): RedirectResponse
    {
        $d = $request->validate($this->reglas());

        return $this->accion("clinic/appointments/{$turno}/reschedule", [
            'starts_at' => $this->instante($d['fecha'], $d['hora']),
            'duracion_min' => (int) $d['duracion_min'],
            'profesional_id' => (int) $d['profesional_id'],
        ], 'Turno reprogramado.');
    }

    public function confirmar(int $turno): RedirectResponse
    {
        return $this->accion("clinic/appointments/{$turno}/confirm", [], 'Turno confirmado.');
    }

    public function cancelar(Request $request, int $turno): RedirectResponse
    {
        $d = $request->validate(['motivo' => ['nullable', 'string', 'max:200']]);
        $motivo = isset($d['motivo']) ? (trim($d['motivo']) ?: null) : null;

        return $this->accion("clinic/appointments/{$turno}/cancel", $motivo ? ['motivo' => $motivo] : [], 'Turno cancelado.');
    }

    public function asistio(int $turno): RedirectResponse
    {
        return $this->accion("clinic/appointments/{$turno}/attended", [], 'Asistencia registrada.');
    }

    public function ausente(int $turno): RedirectResponse
    {
        return $this->accion("clinic/appointments/{$turno}/no-show", [], 'Ausencia registrada.');
    }

    private function accion(string $endpoint, array $body, string $ok): RedirectResponse
    {
        try {
            ApiHelper::createAsUser($endpoint, $body);
        } catch (RequestException|ConnectionException $e) {
            throw $this->erroresFormulario($e);
        }

        return back()->with('success', $ok);
    }

    private function reglas(): array
    {
        return [
            'profesional_id' => ['required', 'integer', 'min:1'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'hora' => ['required', 'date_format:H:i'],
            'duracion_min' => ['required', 'integer', 'min:5', 'max:480'],
        ];
    }

    /** Fecha y hora de Paraguay → instante ISO 8601 con offset para la API. */
    public static function instante(string $fecha, string $hora): string
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', "{$fecha} {$hora}", self::TZ)->toIso8601String();
    }

    /** Turno de la API (UTC) → campos locales de Paraguay para la vista. */
    public static function turnoLocal(array $t): array
    {
        $ini = CarbonImmutable::parse($t['starts_at'])->setTimezone(self::TZ);
        $fin = CarbonImmutable::parse($t['ends_at'])->setTimezone(self::TZ);

        return [
            'id' => (int) $t['id'],
            'fecha' => $ini->toDateString(),
            'hora_inicio' => $ini->format('H:i'),
            'hora_fin' => $fin->format('H:i'),
            'duracion_min' => (int) ($t['duracion_min'] ?? 0),
            'status' => (string) $t['status'],
            'motivo' => $t['motivo'] ?? null,
            'cancel_reason' => $t['cancel_reason'] ?? null,
            'paciente' => $t['paciente'] ?? null,
            'profesional' => $t['profesional'] ?? null,
            'empezo' => $ini->lessThanOrEqualTo(CarbonImmutable::now(self::TZ)),
        ];
    }

    private function fecha(mixed $valor): CarbonImmutable
    {
        if (is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
            try {
                $f = CarbonImmutable::createFromFormat('!Y-m-d', $valor, self::TZ);
                if ($f && $f->toDateString() === $valor) {
                    return $f;
                }
            } catch (\Throwable) {
                // fecha inválida: hoy
            }
        }

        return CarbonImmutable::now(self::TZ)->startOfDay();
    }

    private function dias(CarbonImmutable $desde, int $n): array
    {
        $nombres = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
        $out = [];
        for ($i = 0; $i < $n; $i++) {
            $d = $desde->addDays($i);
            $out[] = ['fecha' => $d->toDateString(), 'etiqueta' => $nombres[$d->dayOfWeek].' '.$d->format('d/m')];
        }

        return $out;
    }
}

<?php

namespace App\Http\Controllers\Clinica;

use App\Http\Controllers\Clinica\Concerns\TraduceErroresApi;
use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use App\Http\Helpers\ClinicContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * V4 — Ficha clínica del paciente (dato clínico N5). La API exige clinic.records.read /
 * clinic.records.write y verifica la autoría de cada consulta; aquí solo se traduce y se
 * pasan fechas a hora de Paraguay (PHP). Nada clínico se guarda en la sesión.
 */
class FichaClinicaController extends Controller
{
    use TraduceErroresApi;

    public const CONDICIONES = [
        'diabetes', 'hipertension', 'cardiopatia', 'anticoagulantes', 'coagulopatia', 'embarazo', 'asma',
        'epilepsia', 'alergia_anestesia', 'alergia_penicilina', 'inmunosupresion', 'bifosfonatos', 'fumador',
    ];

    public function show(Request $request, int $paciente): Response
    {
        $turnoSugerido = filter_var($request->query('turno'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $consultaResaltada = filter_var($request->query('consulta'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $props = [
            'ficha' => null,
            'turnoSugerido' => $turnoSugerido,
            'consultaResaltada' => $consultaResaltada,
            'puedeEscribir' => ClinicContext::can('clinic.records.write'),
            'error' => null,
        ];
        try {
            $f = ApiHelper::getAsUser("clinic/patients/{$paciente}/clinical-record")->json();
            $props['ficha'] = $this->local(is_array($f) ? $f : []);
            $status = 200;
        } catch (RequestException|ConnectionException $e) {
            [$props['error'], $status] = $this->estadoError($e);
        }

        // Sin caché: la ficha es información clínica.
        return Inertia::render('Clinica/Pacientes/Ficha', $props)->toResponse($request)
            ->setStatusCode($status)->header('Cache-Control', 'no-store, private');
    }

    public function antecedentes(Request $request, int $paciente): RedirectResponse
    {
        $d = $request->validate([
            'condiciones' => ['present', 'array', 'max:'.count(self::CONDICIONES)],
            'condiciones.*' => ['string', 'in:'.implode(',', self::CONDICIONES)],
            'alergias' => ['nullable', 'string', 'max:2000'],
            'medicacion' => ['nullable', 'string', 'max:2000'],
            'otros' => ['nullable', 'string', 'max:4000'],
        ]);

        return $this->accion(fn () => ApiHelper::putAsUser("clinic/patients/{$paciente}/clinical-record/background", [
            'condiciones' => array_values(array_unique($d['condiciones'])),
            'alergias' => $this->texto($d['alergias'] ?? null),
            'medicacion' => $this->texto($d['medicacion'] ?? null),
            'otros' => $this->texto($d['otros'] ?? null),
        ]), 'Antecedentes actualizados.');
    }

    public function crearConsulta(Request $request, int $paciente): RedirectResponse
    {
        $d = $request->validate([
            'motivo' => ['required', 'string', 'max:300'],
            'turno_id' => ['nullable', 'integer', 'min:1'],
            'evolucion' => ['nullable', 'string', 'max:10000'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
        ]);

        return $this->accion(fn () => ApiHelper::createAsUser("clinic/patients/{$paciente}/consultations", array_filter([
            'motivo' => trim($d['motivo']),
            'turno_id' => isset($d['turno_id']) ? (int) $d['turno_id'] : null,
            'evolucion' => $this->texto($d['evolucion'] ?? null),
            'observaciones' => $this->texto($d['observaciones'] ?? null),
        ], fn ($v) => $v !== null)), 'Consulta registrada.');
    }

    public function editarConsulta(Request $request, int $consulta): RedirectResponse
    {
        $d = $request->validate([
            'motivo' => ['required', 'string', 'max:300'],
            'evolucion' => ['nullable', 'string', 'max:10000'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
        ]);

        return $this->accion(fn () => ApiHelper::updateAsUser('clinic/consultations', $consulta, [
            'motivo' => trim($d['motivo']),
            'evolucion' => $this->texto($d['evolucion'] ?? null),
            'observaciones' => $this->texto($d['observaciones'] ?? null),
        ]), 'Consulta actualizada.');
    }

    public function completarConsulta(int $consulta): RedirectResponse
    {
        return $this->accion(fn () => ApiHelper::createAsUser("clinic/consultations/{$consulta}/complete", []), 'Consulta completada. Ya no se puede modificar.');
    }

    public function anularConsulta(Request $request, int $consulta): RedirectResponse
    {
        $d = $request->validate(['motivo' => ['required', 'string', 'max:300']]);

        return $this->accion(fn () => ApiHelper::createAsUser("clinic/consultations/{$consulta}/void", ['motivo' => trim($d['motivo'])]), 'Consulta anulada.');
    }

    private function accion(callable $call, string $ok): RedirectResponse
    {
        try {
            $call();
        } catch (RequestException|ConnectionException $e) {
            throw $this->erroresFormulario($e);
        }

        return back()->with('success', $ok);
    }

    private function texto(?string $v): ?string
    {
        $v = $v === null ? null : trim($v);

        return $v === '' ? null : $v;
    }

    /** Fechas UTC de la API → fecha y hora de Paraguay para la vista. */
    private function local(array $f): array
    {
        $tz = AgendaController::TZ;
        $fmt = fn (?string $iso) => $iso ? CarbonImmutable::parse($iso)->setTimezone($tz) : null;
        $f['consultas'] = array_values(array_map(function ($c) use ($fmt) {
            $d = $fmt($c['fecha_atencion'] ?? null);
            $c['fecha'] = $d?->toDateString();
            $c['hora'] = $d?->format('H:i');

            return $c;
        }, is_array($f['consultas'] ?? null) ? $f['consultas'] : []));
        $f['turnos_atendibles'] = array_values(array_map(function ($t) use ($fmt) {
            $d = $fmt($t['starts_at'] ?? null);

            return ['id' => (int) $t['id'], 'fecha' => $d?->toDateString(), 'hora' => $d?->format('H:i'), 'status' => (string) ($t['status'] ?? '')];
        }, is_array($f['turnos_atendibles'] ?? null) ? $f['turnos_atendibles'] : []));

        return $f;
    }
}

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
 * V6 — Diagnósticos, planes de tratamiento, presupuesto clínico (PYG) y seguimiento de
 * procedimientos. No es facturación. La API calcula importes, versiona y decide quién
 * modifica (profesional responsable); aquí solo forma, traducción y hora de Paraguay.
 */
class TratamientosController extends Controller
{
    use TraduceErroresApi;

    private const MAX_PYG = 999999999999;

    public function imprimir(int $paciente, int $plan): Response
    {
        try {
            $data = ApiHelper::getAsUser("clinic/patients/{$paciente}/treatments")->json();
            $p = collect($this->local($data)['planes'])->firstWhere('id', $plan);
            abort_unless($p, 404);
            $patient = ApiHelper::getAsUser("clinic/patients/{$paciente}")->json();
        } catch (RequestException|ConnectionException $e) {
            [, $status] = $this->estadoError($e);
            abort($status);
        }

        return response()->view('plan', [
            'clinic' => ClinicContext::current()['clinic_name'],
            'patient' => $patient['persona'] ?? $patient,
            'record' => $patient['numero_ficha'] ?? $paciente,
            'p' => $p,
        ])->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function show(Request $request, int $paciente): Response
    {
        $consulta = filter_var($request->query('consulta'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $props = [
            'paciente' => null,
            'tratamientos' => null,
            'consultaId' => $consulta,
            'catalogo' => [],
            'turnos' => [],
            'puedeEscribir' => ClinicContext::can('clinic.records.write'),
            'error' => null,
        ];
        try {
            $t = ApiHelper::getAsUser("clinic/patients/{$paciente}/treatments")->json();
            $props['tratamientos'] = $this->local(is_array($t) ? $t : []);
            $props['catalogo'] = ApiHelper::getAsUser('clinic/treatments/catalog')->json() ?: [];
            $props['paciente'] = OdontogramaController::paciente($paciente);
            $props['turnos'] = $this->turnos($paciente);
            $status = 200;
        } catch (RequestException|ConnectionException $e) {
            [$props['error'], $status] = $this->estadoError($e);
        }

        return Inertia::render('Clinica/Pacientes/Tratamientos', $props)->toResponse($request)
            ->setStatusCode($status)->header('Cache-Control', 'no-store, private');
    }

    // ------------------------------------------------------------------ diagnósticos
    public function diagnostico(Request $request, int $paciente): RedirectResponse
    {
        $d = $request->validate([
            'descripcion' => ['required', 'string', 'max:300'],
            'pieza' => ['nullable', 'integer', 'between:11,85'],
            'superficie' => ['nullable', 'in:'.implode(',', OdontogramaController::SUPERFICIES)],
            'odontograma_registro_id' => ['nullable', 'integer', 'min:1'],
            'consulta_id' => ['nullable', 'integer', 'min:1'],
        ]);

        return $this->accion(fn () => ApiHelper::createAsUser("clinic/patients/{$paciente}/diagnoses", $this->sinNulos([
            'descripcion' => trim($d['descripcion']),
            'pieza' => isset($d['pieza']) ? (int) $d['pieza'] : null,
            'superficie' => $d['superficie'] ?? null,
            'odontograma_registro_id' => isset($d['odontograma_registro_id']) ? (int) $d['odontograma_registro_id'] : null,
            'consulta_id' => isset($d['consulta_id']) ? (int) $d['consulta_id'] : null,
        ])), 'Diagnóstico registrado.');
    }

    public function diagnosticoEstado(Request $request, int $diagnostico): RedirectResponse
    {
        $d = $request->validate([
            'status' => ['required', 'in:resolved,voided'],
            'motivo' => ['required_if:status,voided', 'nullable', 'string', 'max:300'],
        ]);

        return $this->accion(fn () => ApiHelper::createAsUser("clinic/diagnoses/{$diagnostico}/status", $this->sinNulos([
            'status' => $d['status'],
            'motivo' => OdontogramaController::texto($d['motivo'] ?? null),
        ])), $d['status'] === 'voided' ? 'Diagnóstico anulado.' : 'Diagnóstico resuelto.');
    }

    // ------------------------------------------------------------------ planes
    public function plan(Request $request, int $paciente): RedirectResponse
    {
        $d = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
        ]);

        return $this->accion(fn () => ApiHelper::createAsUser("clinic/patients/{$paciente}/treatment-plans", $this->sinNulos([
            'titulo' => trim($d['titulo']),
            'observaciones' => OdontogramaController::texto($d['observaciones'] ?? null),
        ])), 'Plan de tratamiento creado como borrador.');
    }

    public function planUpdate(Request $request, int $plan): RedirectResponse
    {
        $d = $request->validate([
            'titulo' => ['sometimes', 'required', 'string', 'max:150'],
            'observaciones' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'descuento' => ['sometimes', 'required', 'integer', 'min:0', 'max:'.self::MAX_PYG],
            'descuento_motivo' => ['nullable', 'string', 'max:300'],
            'motivo' => ['nullable', 'string', 'max:300'],
        ]);
        $body = [];
        if (array_key_exists('titulo', $d)) {
            $body['titulo'] = trim($d['titulo']);
        }
        if (array_key_exists('observaciones', $d)) {
            $body['observaciones'] = OdontogramaController::texto($d['observaciones']);
        }
        if (array_key_exists('descuento', $d)) {
            $body['descuento'] = (int) $d['descuento'];
            $body['descuento_motivo'] = OdontogramaController::texto($d['descuento_motivo'] ?? null);
        }
        if ($m = OdontogramaController::texto($d['motivo'] ?? null)) {
            $body['motivo'] = $m;
        }

        return $this->accion(fn () => ApiHelper::updateAsUser('clinic/treatment-plans', $plan, $body), 'Plan actualizado.');
    }

    public function item(Request $request, int $plan): RedirectResponse
    {
        $d = $request->validate([
            'procedure_code' => ['required', 'string', 'regex:/^(?:[a-z0-9_]{1,40}|local:[1-9][0-9]{0,9})$/'],
            'pieza' => ['nullable', 'integer', 'between:11,85'],
            'superficie' => ['nullable', 'in:'.implode(',', OdontogramaController::SUPERFICIES)],
            'diagnostico_id' => ['nullable', 'integer', 'min:1'],
            'etapa' => ['nullable', 'integer', 'between:1,20'],
            'orden' => ['nullable', 'integer', 'between:1,999'],
            'precio_unitario' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_PYG],
            'cantidad' => ['nullable', 'integer', 'between:1,99'],
            'fecha_prevista' => ['nullable', 'date_format:Y-m-d'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'motivo' => ['nullable', 'string', 'max:300'],
        ]);
        $int = fn ($k) => isset($d[$k]) ? (int) $d[$k] : null;

        return $this->accion(fn () => ApiHelper::createAsUser("clinic/treatment-plans/{$plan}/items", $this->sinNulos([
            'procedure_code' => $d['procedure_code'],
            'pieza' => $int('pieza'),
            'superficie' => $d['superficie'] ?? null,
            'diagnostico_id' => $int('diagnostico_id'),
            'etapa' => $int('etapa'),
            'orden' => $int('orden'),
            'precio_unitario' => $int('precio_unitario'),
            'cantidad' => $int('cantidad'),
            'fecha_prevista' => $d['fecha_prevista'] ?? null,
            'notas' => OdontogramaController::texto($d['notas'] ?? null),
            'motivo' => OdontogramaController::texto($d['motivo'] ?? null),
        ])), 'Procedimiento agregado al plan.');
    }

    public function proponer(int $plan): RedirectResponse
    {
        return $this->accion(fn () => ApiHelper::createAsUser("clinic/treatment-plans/{$plan}/propose", []), 'Plan propuesto al paciente.');
    }

    public function decidir(Request $request, int $plan): RedirectResponse
    {
        $d = $request->validate([
            'decision' => ['required', 'in:accepted,rejected'],
            'nota' => ['nullable', 'string', 'max:300'],
        ]);

        return $this->accion(fn () => ApiHelper::createAsUser("clinic/treatment-plans/{$plan}/decision", $this->sinNulos([
            'decision' => $d['decision'],
            'nota' => OdontogramaController::texto($d['nota'] ?? null),
        ])), $d['decision'] === 'accepted' ? 'Plan aceptado por el paciente.' : 'Plan rechazado por el paciente.');
    }

    public function cancelarPlan(Request $request, int $plan): RedirectResponse
    {
        $d = $request->validate(['motivo' => ['required', 'string', 'max:300']]);

        return $this->accion(fn () => ApiHelper::createAsUser("clinic/treatment-plans/{$plan}/cancel", ['motivo' => trim($d['motivo'])]), 'Plan cancelado.');
    }

    // ------------------------------------------------------------------ seguimiento
    public function cancelarItem(Request $request, int $item): RedirectResponse
    {
        $d = $request->validate(['motivo' => ['required', 'string', 'max:300']]);

        return $this->accion(fn () => ApiHelper::createAsUser("clinic/plan-items/{$item}/cancel", ['motivo' => trim($d['motivo'])]), 'Procedimiento cancelado.');
    }

    public function precioItem(Request $request, int $item): RedirectResponse
    {
        $data = $request->validate(['precio_unitario' => ['required', 'integer', 'min:0', 'max:'.self::MAX_PYG]]);

        return $this->accion(fn () => ApiHelper::createAsUser("clinic/plan-items/{$item}/price", [
            'precio_unitario' => (int) $data['precio_unitario'],
        ]), 'Precio actualizado.');
    }

    public function estadoItem(Request $request, int $item): RedirectResponse
    {
        $d = $request->validate([
            'status' => ['required', 'in:scheduled,in_progress'],
            'turno_id' => ['nullable', 'integer', 'min:1'],
        ]);

        return $this->accion(fn () => ApiHelper::createAsUser("clinic/plan-items/{$item}/status", $this->sinNulos([
            'status' => $d['status'],
            'turno_id' => isset($d['turno_id']) ? (int) $d['turno_id'] : null,
        ])), $d['status'] === 'scheduled' ? 'Procedimiento programado.' : 'Procedimiento en curso.');
    }

    public function completarItem(Request $request, int $item): RedirectResponse
    {
        $d = $request->validate([
            'consulta_id' => ['nullable', 'integer', 'min:1'],
            'notas' => ['nullable', 'string', 'max:2000'],
        ]);

        return $this->accion(fn () => ApiHelper::createAsUser("clinic/plan-items/{$item}/complete", $this->sinNulos([
            'consulta_id' => isset($d['consulta_id']) ? (int) $d['consulta_id'] : null,
            'notas' => OdontogramaController::texto($d['notas'] ?? null),
        ])), 'Procedimiento realizado. El odontograma se actualizó.');
    }

    // ------------------------------------------------------------------ apoyo
    /** Próximos turnos del paciente (para programar procedimientos); sin permiso → vacío. */
    private function turnos(int $paciente): array
    {
        try {
            $hoy = CarbonImmutable::now(AgendaController::TZ)->startOfDay();
            $rows = ApiHelper::getAsUser('clinic/appointments', [
                'from' => $hoy->utc()->toIso8601ZuluString(),
                'to' => $hoy->addDays(42)->utc()->toIso8601ZuluString(),
                'paciente_id' => $paciente,
            ])->json();
            $rows = is_array($rows) ? $rows : [];

            return array_values(array_map(function ($t) {
                $f = OdontogramaController::fecha($t['starts_at'] ?? null);

                return ['id' => (int) $t['id'], 'etiqueta' => $f ? implode('/', array_reverse(explode('-', $f['fecha']))).' '.$f['hora'] : '#'.$t['id']];
            }, array_filter($rows, fn ($t) => is_array($t) && isset($t['id']) && ! in_array($t['status'] ?? '', ['cancelled', 'no_show', 'attended'], true))));
        } catch (RequestException|ConnectionException) {
            return [];
        }
    }

    private function local(array $t): array
    {
        $t['diagnosticos'] = array_values(array_map(function ($d) {
            $d['creado'] = OdontogramaController::fecha($d['created_at'] ?? null);

            return $d;
        }, is_array($t['diagnosticos'] ?? null) ? $t['diagnosticos'] : []));
        $t['planes'] = array_values(array_map(function ($p) {
            $p['creado'] = OdontogramaController::fecha($p['created_at'] ?? null);
            $p['decision'] = OdontogramaController::fecha($p['decision_at'] ?? null);
            $p['items'] = array_values(array_map(function ($i) {
                $i['realizado'] = OdontogramaController::fecha($i['realizado_at'] ?? null);

                return $i;
            }, is_array($p['items'] ?? null) ? $p['items'] : []));
            $p['versiones'] = array_values(array_map(function ($v) {
                $v['creado'] = OdontogramaController::fecha($v['created_at'] ?? null);

                return $v;
            }, is_array($p['versiones'] ?? null) ? $p['versiones'] : []));

            return $p;
        }, is_array($t['planes'] ?? null) ? $t['planes'] : []));

        return $t;
    }

    private function sinNulos(array $a): array
    {
        return array_filter($a, fn ($v) => $v !== null);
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
}

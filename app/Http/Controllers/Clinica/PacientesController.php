<?php

namespace App\Http\Controllers\Clinica;

use App\Http\Controllers\Clinica\Concerns\TraduceErroresApi;
use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use App\Http\Helpers\ClinicContext;
use App\Rules\FechaNoFutura;
use App\Rules\NombrePersona;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * V2 — Pacientes de la clínica elegida (persona de clínica + rol paciente, sin cuenta).
 * La clínica la fija el contexto (X-Clinic-Id); nunca viaja en el formulario.
 */
class PacientesController extends Controller
{
    use TraduceErroresApi;

    public const DOCUMENT_TYPES = ['ci', 'pasaporte', 'extranjero', 'otro'];

    public const RELACIONES = ['madre', 'padre', 'tutor_legal', 'conyuge', 'otro'];

    public function index(Request $request): Response
    {
        $filters = [
            'q' => mb_substr(trim((string) $request->query('q', '')), 0, 100) ?: null,
            'status' => in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : null,
            'page' => max(1, (int) $request->query('page', 1)),
        ];
        $props = ['pacientes' => [], 'meta' => ['total' => 0, 'page' => 1, 'limit' => 20, 'totalPages' => 0], 'filters' => $filters,
            'error' => null] + $this->permisos();

        try {
            $payload = ApiHelper::getAsUser('clinic/patients', array_filter($filters + ['limit' => 20], fn ($v) => $v !== null))->json();
            $props['pacientes'] = is_array($payload['data'] ?? null) ? $payload['data'] : [];
            $props['meta'] = [
                'total' => (int) ($payload['total'] ?? 0),
                'page' => (int) ($payload['page'] ?? 1),
                'limit' => (int) ($payload['limit'] ?? 20),
                'totalPages' => (int) ($payload['totalPages'] ?? 0),
            ];
            $status = 200;
        } catch (RequestException|ConnectionException $e) {
            [$props['error'], $status] = $this->estadoError($e);
        }

        return Inertia::render('Clinica/Pacientes/Index', $props)->toResponse($request)->setStatusCode($status);
    }

    /** Detalle: datos, responsable y turnos de las próximas 6 semanas (si puede ver la agenda). */
    public function show(Request $request, int $paciente): Response
    {
        $props = ['paciente' => null, 'turnos' => [], 'verAgenda' => ClinicContext::can('clinic.appointments.read'), 'error' => null] + $this->permisos();
        try {
            $props['paciente'] = ApiHelper::getAsUser("clinic/patients/{$paciente}")->json();
            $status = 200;
        } catch (RequestException|ConnectionException $e) {
            [$props['error'], $status] = $this->estadoError($e);
        }

        if ($status === 200 && $props['verAgenda']) {
            try {
                $desde = \Carbon\CarbonImmutable::now(AgendaController::TZ)->startOfDay();
                $turnos = ApiHelper::getAsUser('clinic/appointments', [
                    'from' => $desde->toIso8601String(),
                    'to' => $desde->addDays(42)->toIso8601String(),
                    'paciente_id' => $paciente,
                ])->json();
                $props['turnos'] = array_values(array_map([AgendaController::class, 'turnoLocal'], is_array($turnos) ? $turnos : []));
            } catch (RequestException|ConnectionException) {
                $props['turnos'] = null; // la ficha se muestra igual
            }
        }

        return Inertia::render('Clinica/Pacientes/Show', $props)->toResponse($request)->setStatusCode($status);
    }

    /** Activar o desactivar (permiso clinic.patients.manage en la API). */
    public function estado(Request $request, int $paciente): RedirectResponse
    {
        $d = $request->validate(['status' => ['required', 'in:active,inactive']]);
        try {
            ApiHelper::createAsUser("clinic/patients/{$paciente}/status", ['status' => $d['status']]);
        } catch (RequestException|ConnectionException $e) {
            throw $this->erroresFormulario($e);
        }

        return back()->with('success', $d['status'] === 'active' ? 'Paciente activado.' : 'Paciente desactivado.');
    }

    /** @return array{puedeCrear: bool, puedeEditar: bool, puedeCambiarEstado: bool} */
    private function permisos(): array
    {
        return [
            'puedeCrear' => ClinicContext::can('clinic.patients.create'),
            'puedeEditar' => ClinicContext::can('clinic.patients.update'),
            'puedeCambiarEstado' => ClinicContext::can('clinic.patients.manage'),
        ];
    }

    /** RN-01 — posibles duplicados en esta clínica (JSON para el formulario de alta). */
    public function candidatos(Request $request): JsonResponse
    {
        // Consulta auxiliar (JSON): no consume los mensajes flash de la página.
        $request->session()->reflash();
        $q = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'nombre' => ['nullable', 'string', 'max:100'],
            'apellido' => ['nullable', 'string', 'max:100'],
            'documento_numero' => ['nullable', 'string', 'max:50'],
            'fecha_nacimiento' => ['nullable', 'date_format:Y-m-d'],
        ]);
        try {
            $data = ApiHelper::getAsUser('clinic/personas/candidates', array_filter($q))->json();

            return response()->json(is_array($data) ? $data : []);
        } catch (RequestException|ConnectionException $e) {
            return response()->json([], $this->estadoError($e)[1]);
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->reglas(true));
        $body = array_filter([
            'persona' => empty($data['persona_id']) ? $this->persona($data['persona']) : null,
            'persona_id' => $data['persona_id'] ?? null,
            'responsable_persona_id' => $data['responsable_persona_id'] ?? null,
            'responsable_relacion' => ! empty($data['responsable_persona_id']) ? ($data['responsable_relacion'] ?? null) : null,
        ], fn ($v) => $v !== null);

        try {
            $p = ApiHelper::createAsUser('clinic/patients', $body)->json();
        } catch (RequestException|ConnectionException $e) {
            throw $this->erroresFormulario($e);
        }

        return back()->with('success', 'Paciente registrado con ficha N.º '.($p['numero_ficha'] ?? '').'.');
    }

    public function update(Request $request, int $paciente): RedirectResponse
    {
        $data = $request->validate($this->reglas(false));
        $body = [
            'persona' => $this->persona($data['persona']),
            'responsable_persona_id' => $data['responsable_persona_id'] ?? null,
            'responsable_relacion' => ! empty($data['responsable_persona_id']) ? ($data['responsable_relacion'] ?? null) : null,
        ];

        try {
            ApiHelper::updateAsUser('clinic/patients', $paciente, $body);
        } catch (RequestException|ConnectionException $e) {
            throw $this->erroresFormulario($e);
        }

        return back()->with('success', 'Datos del paciente actualizados.');
    }

    private function reglas(bool $alta): array
    {
        $persona = $alta ? 'required_without:persona_id' : 'required';

        return [
            'persona_id' => $alta ? ['nullable', 'integer', 'min:1'] : ['prohibited'],
            'persona' => [$persona, 'array'],
            'persona.nombre' => [$persona, 'string', 'max:100', new NombrePersona],
            'persona.apellido' => [$persona, 'string', 'max:100', new NombrePersona],
            'persona.documento_tipo' => ['nullable', 'in:'.implode(',', self::DOCUMENT_TYPES)],
            'persona.documento_numero' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9.\s-]{3,60}$/'],
            'persona.fecha_nacimiento' => ['nullable', 'date_format:Y-m-d', new FechaNoFutura, 'after:1900-01-01'],
            'persona.telefono' => ['nullable', 'string', 'regex:/^[0-9+()\s-]{6,30}$/', 'regex:/(?:\D*\d){6}/'],
            'persona.email' => ['nullable', 'email', 'max:255'],
            'persona.direccion' => ['nullable', 'string', 'max:255'],
            'persona.ciudad_id' => ['nullable', 'required_with:persona.departamento_id', 'integer', 'min:1'],
            'persona.departamento_id' => ['nullable', 'required_with:persona.ciudad_id', 'integer', 'min:1'],
            'status' => ['prohibited'], // activar/desactivar va por /estado
            'responsable_persona_id' => ['nullable', 'integer', 'min:1'],
            'responsable_relacion' => ['nullable', 'required_with:responsable_persona_id', 'in:'.implode(',', self::RELACIONES)],
        ];
    }

    private function persona(array $p): array
    {
        $out = [];
        foreach (['ciudad_id', 'departamento_id'] as $key) {
            if (array_key_exists($key, $p)) {
                $out[$key] = isset($p[$key]) ? (int) $p[$key] : null;
            }
        }
        foreach (['nombre', 'apellido', 'documento_tipo', 'documento_numero', 'fecha_nacimiento', 'telefono', 'email', 'direccion'] as $k) {
            $v = isset($p[$k]) && is_string($p[$k]) ? trim($p[$k]) : null;
            $out[$k] = $v === '' ? null : $v;
        }
        if ($out['documento_numero'] === null) {
            $out['documento_tipo'] = null;
        }

        return $out;
    }
}

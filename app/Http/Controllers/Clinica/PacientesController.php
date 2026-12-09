<?php

namespace App\Http\Controllers\Clinica;

use App\Http\Controllers\Clinica\Concerns\TraduceErroresApi;
use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use App\Http\Helpers\ClinicContext;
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
            'puedeEditar' => ClinicContext::can('clinic.patients.write'), 'error' => null];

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

    /** RN-01 — posibles duplicados en esta clínica (JSON para el formulario de alta). */
    public function candidatos(Request $request): JsonResponse
    {
        $q = $request->validate([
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
            'status' => $data['status'],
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
            'persona.nombre' => [$persona, 'string', 'max:100'],
            'persona.apellido' => [$persona, 'string', 'max:100'],
            'persona.documento_tipo' => ['nullable', 'in:'.implode(',', self::DOCUMENT_TYPES)],
            'persona.documento_numero' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9.\s-]{3,60}$/'],
            'persona.fecha_nacimiento' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1900-01-01'],
            'persona.telefono' => ['nullable', 'string', 'regex:/^[0-9+()\s-]{6,30}$/'],
            'persona.email' => ['nullable', 'email', 'max:255'],
            'persona.direccion' => ['nullable', 'string', 'max:255'],
            'persona.ciudad' => ['nullable', 'string', 'max:100'],
            'status' => $alta ? ['prohibited'] : ['required', 'in:active,inactive'],
            'responsable_persona_id' => ['nullable', 'integer', 'min:1'],
            'responsable_relacion' => ['nullable', 'required_with:responsable_persona_id', 'in:'.implode(',', self::RELACIONES)],
        ];
    }

    private function persona(array $p): array
    {
        $out = [];
        foreach (['nombre', 'apellido', 'documento_tipo', 'documento_numero', 'fecha_nacimiento', 'telefono', 'email', 'direccion', 'ciudad'] as $k) {
            $v = isset($p[$k]) && is_string($p[$k]) ? trim($p[$k]) : null;
            $out[$k] = $v === '' ? null : $v;
        }
        if ($out['documento_numero'] === null) {
            $out['documento_tipo'] = null;
        }

        return $out;
    }
}

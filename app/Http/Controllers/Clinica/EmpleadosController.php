<?php

namespace App\Http\Controllers\Clinica;

use App\Http\Controllers\Clinica\Concerns\TraduceErroresApi;
use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use App\Http\Helpers\ClinicContext;
use App\Rules\NombrePersona;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Empleados de la clínica elegida (recepción, asistentes, personal).
 * Reutiliza `clinic_personas`; la vinculación con una cuenta (`membership_id`) es
 * opcional y nunca otorga usuarios, membresías ni permisos automáticamente.
 */
class EmpleadosController extends Controller
{
    use TraduceErroresApi;

    public function index(Request $request): Response
    {
        $props = [
            'empleados' => [],
            'meta' => ['total' => 0, 'page' => 1, 'limit' => 20, 'totalPages' => 0],
            'filters' => [
                'q' => $request->query('q') ? trim((string) $request->query('q')) : null,
                'status' => in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : null,
                'page' => max(1, (int) $request->query('page', 1)),
            ],
            'miembros' => [],
            'puedeEditar' => ClinicContext::can('clinic.professionals.write'),
            'error' => null,
        ];

        try {
            $query = array_filter([
                'q' => $props['filters']['q'],
                'status' => $props['filters']['status'],
                'page' => $props['filters']['page'] > 1 ? $props['filters']['page'] : null,
                'limit' => 20,
            ], fn ($v) => $v !== null && $v !== '');
            $payload = ApiHelper::getAsUser('clinic/employees', $query)->json();
            $props['empleados'] = is_array($payload['data'] ?? null) ? $payload['data'] : [];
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

        if ($status === 200 && $props['puedeEditar'] && ClinicContext::can('clinic.members.read')) {
            try {
                $m = ApiHelper::getAsUser('clinic/members')->json();
                $props['miembros'] = array_values(array_map(fn ($x) => [
                    'membership_id' => (int) ($x['membership_id'] ?? 0),
                    'user_id' => (int) ($x['user']['id'] ?? 0),
                    'nombre' => trim(($x['user']['nombre'] ?? '').' '.($x['user']['apellido'] ?? '')),
                    'email' => (string) ($x['user']['email'] ?? ''),
                ], array_filter(is_array($m) ? $m : [], fn ($x) => ($x['status'] ?? null) === 'active')));
            } catch (RequestException|ConnectionException) {
                // Sin la lista se puede registrar igual (sin vincular cuenta).
            }
        }

        return Inertia::render('Clinica/Empleados/Index', $props)->toResponse($request)->setStatusCode($status);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate($this->reglas(true));
        try {
            ApiHelper::createAsUser('clinic/employees', array_filter([
                'persona_id' => $d['persona_id'] ?? null,
                'persona' => empty($d['persona_id']) ? $this->persona($d['persona']) : null,
                'employee_code' => trim((string) $d['employee_code']),
                'display_name' => $this->texto($d['display_name'] ?? null),
                'membership_id' => $d['membership_id'] ?? null,
            ], fn ($v) => $v !== null));
        } catch (RequestException|ConnectionException $e) {
            throw $this->erroresFormulario($e);
        }

        return back()->with('success', 'Empleado registrado.');
    }

    public function update(Request $request, int $empleado): RedirectResponse
    {
        $d = $request->validate($this->reglas(false));
        $payload = array_filter([
            'employee_code' => trim((string) $d['employee_code']),
            'display_name' => $this->texto($d['display_name'] ?? null),
            'membership_id' => $d['membership_id'] ?? null,
        ], fn ($v, $k) => $k === 'membership_id' || $v !== null, ARRAY_FILTER_USE_BOTH);
        if (! empty($d['persona_id'])) {
            $payload['persona_id'] = (int) $d['persona_id'];
        }
        if (! empty($d['persona'])) {
            $payload['persona'] = $this->persona($d['persona']);
        }
        try {
            ApiHelper::updateAsUser('clinic/employees', $empleado, $payload);
        } catch (RequestException|ConnectionException $e) {
            throw $this->erroresFormulario($e);
        }

        return back()->with('success', 'Empleado actualizado.');
    }

    public function estado(Request $request, int $empleado): RedirectResponse
    {
        $d = $request->validate([
            'status' => ['required', 'in:active,inactive'],
            'revoke_membership' => ['nullable', 'boolean'],
        ]);
        $payload = ['status' => $d['status']];
        if (array_key_exists('revoke_membership', $d) && $d['revoke_membership'] !== null) {
            $payload['revoke_membership'] = (bool) $d['revoke_membership'];
        }
        try {
            ApiHelper::createAsUser("clinic/employees/{$empleado}/status", $payload);
        } catch (RequestException|ConnectionException $e) {
            throw $this->erroresFormulario($e);
        }

        if ($d['status'] === 'active') {
            return back()->with('success', 'Empleado activado.');
        }

        return back()->with(
            'success',
            ! empty($payload['revoke_membership'])
                ? 'Empleado desactivado y acceso a la clínica revocado.'
                : 'Empleado desactivado.'
        );
    }

    private function reglas(bool $alta): array
    {
        $conPersonaNueva = $alta ? 'required_without:persona_id' : 'nullable';

        return [
            'persona_id' => ['nullable', 'integer', 'min:1'],
            'persona' => [$conPersonaNueva, 'array'],
            'persona.nombre' => [$conPersonaNueva, 'string', 'max:100', new NombrePersona],
            'persona.apellido' => [$conPersonaNueva, 'string', 'max:100', new NombrePersona],
            'persona.documento_tipo' => ['nullable', 'in:ci,pasaporte,extranjero,otro'],
            'persona.documento_numero' => ['nullable', 'string', 'max:50'],
            'persona.telefono' => ['nullable', 'string', 'max:30'],
            'persona.email' => ['nullable', 'email', 'max:255'],
            'employee_code' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
            'display_name' => ['nullable', 'string', 'max:150'],
            'membership_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    private function persona(array $p): array
    {
        return [
            'nombre' => trim((string) ($p['nombre'] ?? '')),
            'apellido' => trim((string) ($p['apellido'] ?? '')),
            'documento_tipo' => $this->texto($p['documento_tipo'] ?? null),
            'documento_numero' => $this->texto($p['documento_numero'] ?? null),
            'telefono' => $this->texto($p['telefono'] ?? null),
            'email' => $this->texto($p['email'] ?? null),
        ];
    }

    private function texto(?string $v): ?string
    {
        if ($v === null) {
            return null;
        }
        $t = trim($v);

        return $t === '' ? null : $t;
    }
}

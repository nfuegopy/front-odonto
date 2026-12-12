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
 * V2 — Profesionales de la clínica elegida. Pueden existir sin cuenta; la vinculación
 * con una cuenta (miembro de esta clínica) es opcional y no concede permisos.
 */
class ProfesionalesController extends Controller
{
    use TraduceErroresApi;

    public const ESPECIALIDADES = [
        'odontologia_general', 'ortodoncia', 'endodoncia', 'periodoncia', 'odontopediatria',
        'cirugia_bucomaxilofacial', 'implantologia', 'protesis', 'estetica', 'otra',
    ];

    public function index(Request $request): Response
    {
        $props = ['profesionales' => [], 'miembros' => [], 'puedeEditar' => ClinicContext::can('clinic.professionals.write'), 'error' => null];
        try {
            $payload = ApiHelper::getAsUser('clinic/professionals', ['limit' => 100])->json();
            $props['profesionales'] = is_array($payload['data'] ?? null) ? $payload['data'] : [];
            $status = 200;
        } catch (RequestException|ConnectionException $e) {
            [$props['error'], $status] = $this->estadoError($e);
        }

        // Cuentas vinculables: solo si el rol puede ver el equipo (clinic.members.read).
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

        return Inertia::render('Clinica/Profesionales/Index', $props)->toResponse($request)->setStatusCode($status);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate($this->reglas(true));
        try {
            ApiHelper::createAsUser('clinic/professionals', array_filter([
                'persona_id' => $d['persona_id'] ?? null,
                'persona' => empty($d['persona_id']) ? $this->persona($d['persona']) : null,
                'matricula' => $this->texto($d['matricula'] ?? null),
                'especialidad' => $d['especialidad'],
                'membership_id' => $d['membership_id'] ?? null,
            ], fn ($v) => $v !== null));
        } catch (RequestException|ConnectionException $e) {
            throw $this->erroresFormulario($e);
        }

        return back()->with('success', 'Profesional registrado.');
    }

    public function update(Request $request, int $profesional): RedirectResponse
    {
        $d = $request->validate($this->reglas(false));
        try {
            ApiHelper::updateAsUser('clinic/professionals', $profesional, [
                'persona' => $this->persona($d['persona']),
                'matricula' => $this->texto($d['matricula'] ?? null),
                'especialidad' => $d['especialidad'],
                'membership_id' => $d['membership_id'] ?? null,
            ]);
        } catch (RequestException|ConnectionException $e) {
            throw $this->erroresFormulario($e);
        }

        return back()->with('success', 'Profesional actualizado.');
    }

    /** Activar o desactivar (clinic.professionals.write). Un inactivo no recibe turnos nuevos. */
    public function estado(Request $request, int $profesional): RedirectResponse
    {
        $d = $request->validate(['status' => ['required', 'in:active,inactive']]);
        try {
            ApiHelper::createAsUser("clinic/professionals/{$profesional}/status", ['status' => $d['status']]);
        } catch (RequestException|ConnectionException $e) {
            throw $this->erroresFormulario($e);
        }

        return back()->with('success', $d['status'] === 'active' ? 'Profesional activado.' : 'Profesional desactivado.');
    }

    /** V3b — Horario semanal (JSON para el editor). */
    public function horario(Request $request, int $profesional): \Illuminate\Http\JsonResponse
    {
        $request->session()->reflash(); // consulta auxiliar: conserva los mensajes flash
        try {
            $r = ApiHelper::getAsUser("clinic/professionals/{$profesional}/schedule")->json();

            return response()->json([
                'bloques' => array_values(array_map(fn ($b) => [
                    'dia_semana' => (int) $b['dia_semana'], 'hora_inicio' => (string) $b['hora_inicio'], 'hora_fin' => (string) $b['hora_fin'],
                ], is_array($r['bloques'] ?? null) ? $r['bloques'] : [])),
                'disponible' => (bool) ($r['disponible'] ?? false),
            ]);
        } catch (RequestException|ConnectionException $e) {
            $status = $e instanceof RequestException ? $e->response?->status() : null;

            return response()->json(['bloques' => [], 'disponible' => false], in_array($status, [403, 404], true) ? $status : 200);
        }
    }

    /** V3b — Reemplaza el horario semanal (clinic.professionals.write en la API). */
    public function guardarHorario(Request $request, int $profesional): RedirectResponse
    {
        $d = $request->validate([
            'bloques' => ['present', 'array', 'max:28'],
            'bloques.*.dia_semana' => ['required', 'integer', 'between:1,7'],
            'bloques.*.hora_inicio' => ['required', 'date_format:H:i'],
            'bloques.*.hora_fin' => ['required', 'regex:/^(([01]\d|2[0-3]):[0-5]\d|24:00)$/'],
        ]);
        try {
            ApiHelper::putAsUser("clinic/professionals/{$profesional}/schedule", ['bloques' => array_values(array_map(fn ($b) => [
                'dia_semana' => (int) $b['dia_semana'], 'hora_inicio' => $b['hora_inicio'], 'hora_fin' => $b['hora_fin'],
            ], $d['bloques']))]);
        } catch (RequestException|ConnectionException $e) {
            throw $this->erroresFormulario($e);
        }

        return back()->with('success', 'Horario de atención guardado.');
    }

    private function reglas(bool $alta): array
    {
        $persona = $alta ? 'required_without:persona_id' : 'required';

        return [
            'persona_id' => $alta ? ['nullable', 'integer', 'min:1'] : ['prohibited'],
            'persona' => [$persona, 'array'],
            'persona.nombre' => [$persona, 'string', 'max:100', new NombrePersona],
            'persona.apellido' => [$persona, 'string', 'max:100', new NombrePersona],
            'persona.documento_tipo' => ['nullable', 'in:ci,pasaporte,extranjero,otro'],
            'persona.documento_numero' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9.\s-]{3,60}$/'],
            'persona.telefono' => ['nullable', 'string', 'regex:/^[0-9+()\s-]{6,30}$/', 'regex:/(?:\D*\d){6}/'],
            'persona.email' => ['nullable', 'email', 'max:255'],
            'matricula' => ['nullable', 'string', 'max:50'],
            'especialidad' => ['required', 'in:'.implode(',', self::ESPECIALIDADES)],
            'membership_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['prohibited'], // activar/desactivar va por /estado
        ];
    }

    private function texto(?string $v): ?string
    {
        $v = $v === null ? null : trim($v);

        return $v === '' ? null : $v;
    }

    private function persona(array $p): array
    {
        $out = [];
        foreach (['nombre', 'apellido', 'documento_tipo', 'documento_numero', 'telefono', 'email'] as $k) {
            $out[$k] = $this->texto(isset($p[$k]) && is_string($p[$k]) ? $p[$k] : null);
        }
        if ($out['documento_numero'] === null) {
            $out['documento_tipo'] = null;
        }

        return $out;
    }
}

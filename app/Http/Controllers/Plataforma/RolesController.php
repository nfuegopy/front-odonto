<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Plataforma → Roles y permisos. Consume /platform/roles con el JWT de la sesión.
 * La API es la autoridad: solo platform_admin, sin borrado y sin roles reservados.
 */
class RolesController extends Controller
{
    public function index(Request $request): Response
    {
        $props = ['roles' => [], 'permisos' => [], 'error' => null];
        $status = 200;
        try {
            $data = ApiHelper::getAsUser('platform/roles')->json();
            $props['roles'] = array_values(array_map([$this, 'publicRole'], (array) ($data['roles'] ?? [])));
            $props['permisos'] = array_values(array_map(fn ($p) => [
                'code' => (string) ($p['code'] ?? ''),
                'name' => (string) ($p['name'] ?? ''),
                'requires' => $this->strings($p['requires'] ?? null),
            ], (array) ($data['permissions'] ?? [])));
        } catch (RequestException|ConnectionException $e) {
            $code = $e instanceof RequestException ? $e->response?->status() : null;
            [$props['error'], $status] = match ($code) {
                401 => ['session', 401],
                403 => ['forbidden', 403],
                default => ['unavailable', 503],
            };
        }

        return Inertia::render('Plataforma/Roles/Index', $props)->toResponse($request)->setStatusCode($status);
    }

    public function store(Request $request): RedirectResponse
    {
        $body = $this->validar($request);

        return $this->enviar(
            fn () => ApiHelper::createAsUser('platform/roles', $body),
            'Rol creado. Ya podés asignarlo desde cada clínica.',
        );
    }

    public function update(Request $request, int $rol): RedirectResponse
    {
        $body = $this->validar($request);

        return $this->enviar(
            fn () => ApiHelper::updateAsUser('platform/roles', $rol, $body),
            'Rol actualizado. Los permisos cambian desde la próxima acción de cada persona.',
        );
    }

    /** @return array{name: string, description: ?string, permission_codes: list<string>} */
    private function validar(Request $request): array
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100', 'regex:/\p{L}/u'],
            'description' => ['nullable', 'string', 'max:500'],
            'permission_codes' => ['required', 'array', 'min:1', 'max:100'],
            'permission_codes.*' => ['string', 'distinct', 'max:100', 'regex:/^[a-z][a-z0-9_.]*$/'],
        ], [
            'name.regex' => 'El nombre debe incluir letras.',
            'permission_codes.required' => 'Elegí al menos un permiso.',
            'permission_codes.min' => 'Elegí al menos un permiso.',
        ], [
            'name' => 'nombre', 'description' => 'descripción', 'permission_codes' => 'permisos', 'permission_codes.*' => 'permiso',
        ]);

        return [
            'name' => trim($d['name']),
            'description' => isset($d['description']) ? trim($d['description']) : null,
            'permission_codes' => array_values($d['permission_codes']),
        ];
    }

    private function enviar(callable $llamada, string $ok): RedirectResponse
    {
        try {
            $llamada();
        } catch (RequestException|ConnectionException $e) {
            return back()->withErrors($this->errores($e))->withInput();
        }

        return back()->with('success', $ok);
    }

    /** @return array<string, string> */
    private function errores(RequestException|ConnectionException $e): array
    {
        $res = $e instanceof RequestException ? $e->response : null;
        $mensaje = $res?->json('message');
        $mensaje = is_array($mensaje) ? ($mensaje[0] ?? null) : $mensaje;
        $mensaje = is_string($mensaje) && $mensaje !== '' ? $mensaje : null;
        $campo = match ($res?->json('code')) {
            'CLINIC_ROLE_DUPLICATED' => 'name',
            'CLINIC_PERMISSION_UNKNOWN', 'CLINIC_PERMISSION_DEPENDENCY' => 'permission_codes',
            default => 'general',
        };

        return match ($res?->status()) {
            400, 409 => [$campo => $mensaje ?? 'No se pudo guardar el rol.'],
            401 => ['general' => 'Tu sesión se renovó o expiró. Volvé a intentar.'],
            403 => ['general' => 'No tenés permiso para administrar roles.'],
            404 => ['general' => 'El rol ya no existe.'],
            default => $this->noDisponible($res?->status()),
        };
    }

    /** @return array<string, string> */
    private function noDisponible(?int $status): array
    {
        Log::error('Plataforma: error al guardar un rol en la API.', ['status' => $status]);

        return ['general' => 'El servicio no está disponible. Intentá nuevamente más tarde.'];
    }

    /** Solo campos públicos conocidos. */
    private function publicRole(mixed $r): array
    {
        $r = is_array($r) ? $r : [];

        return [
            'id' => (int) ($r['id'] ?? 0),
            'code' => (string) ($r['code'] ?? ''),
            'name' => (string) ($r['name'] ?? ''),
            'description' => is_string($r['description'] ?? null) ? $r['description'] : null,
            'base' => ($r['base'] ?? false) === true,
            'permissions' => $this->strings($r['permissions'] ?? null),
            'members' => (int) ($r['members'] ?? 0),
        ];
    }

    /** @return list<string> */
    private function strings(mixed $v): array
    {
        return array_values(array_filter(is_array($v) ? $v : [], 'is_string'));
    }
}

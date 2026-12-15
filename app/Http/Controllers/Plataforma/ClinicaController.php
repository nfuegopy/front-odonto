<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use App\Rules\NombrePersona;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response as ApiResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * V1-8 — Plataforma → Clínicas. Consume /platform/clinics (V1-3) con el JWT de la sesión.
 *
 * La API es la autoridad (PlatformAdminGuard revalida en cada petición). Aquí solo se
 * traducen sus respuestas a estados de pantalla:
 *   401 → ApiHelper/EnsureApiSession renuevan o cierran la sesión (SES-01).
 *   403 → estado "sin permiso" · 404 → "no encontrada" · 409 → error en `code`
 *   400 → errores por campo · 5xx / sin conexión → "servicio no disponible".
 */
class ClinicaController extends Controller
{
    public const STATUSES = ['active', 'suspended', 'disabled'];

    public const CREATABLE_STATUSES = ['active', 'suspended'];

    /** Roles de base, por si la API todavía no informa el catálogo (/platform/roles). */
    public const BASE_ROLES = ['clinic_admin' => 'Administrador de clínica', 'dentist' => 'Odontólogo', 'receptionist' => 'Recepción'];

    /** Forma del código de rol; la API verifica que exista en el catálogo. */
    public const ROLE_PATTERN = '[a-z][a-z0-9_]{0,63}';

    public const NOT_ASSIGNABLE_ROLES = ['staff_future', 'platform_admin'];

    public const CODE_PATTERN = '/^[A-Za-z0-9](?:[A-Za-z0-9_-]{0,62}[A-Za-z0-9])$/';

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);
        $query = array_filter([
            'page' => $filters['page'],
            'limit' => 10,
            'search' => $filters['search'],
            'status' => $filters['status'],
        ], fn ($v) => $v !== null && $v !== '');

        try {
            $payload = ApiHelper::getAsUser('platform/clinics', $query)->json();
            $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

            return Inertia::render('Plataforma/Clinicas/Index', [
                'clinicas' => array_values(array_map([$this, 'publicClinic'], $data)),
                'meta' => [
                    'total' => (int) ($payload['total'] ?? 0),
                    'page' => (int) ($payload['page'] ?? 1),
                    'limit' => (int) ($payload['limit'] ?? 10),
                    'totalPages' => (int) ($payload['totalPages'] ?? 0),
                ],
                'filters' => $filters,
                'error' => null,
            ])->toResponse($request);
        } catch (RequestException|ConnectionException $e) {
            [$error, $status] = $this->errorState($e);

            return Inertia::render('Plataforma/Clinicas/Index', [
                'clinicas' => [],
                'meta' => ['total' => 0, 'page' => 1, 'limit' => 10, 'totalPages' => 0],
                'filters' => $filters,
                'error' => $error,
            ])->toResponse($request)->setStatusCode($status);
        }
    }

    public function show(Request $request, int $clinica): Response
    {
        try {
            $data = ApiHelper::getAsUser("platform/clinics/{$clinica}")->json();
        } catch (RequestException|ConnectionException $e) {
            [$error, $status] = $this->errorState($e);

            return Inertia::render('Plataforma/Clinicas/Show', [
                'clinica' => null,
                'miembros' => [],
                'invitaciones' => [],
                'roles' => [],
                'staffError' => null,
                'error' => $error,
            ])->toResponse($request)->setStatusCode($status);
        }

        // Personal e invitaciones: si fallan, el detalle de la clínica igual se muestra.
        $staffError = null;
        $miembros = [];
        $invitaciones = [];
        try {
            $miembros = array_values(array_map([$this, 'publicMember'], (array) ApiHelper::getAsUser("platform/clinics/{$clinica}/members")->json()));
            $invitaciones = array_values(array_map([$this, 'publicInvitation'], (array) ApiHelper::getAsUser("platform/clinics/{$clinica}/invitations")->json()));
        } catch (RequestException|ConnectionException $e) {
            [$staffError] = $this->errorState($e);
        }

        return Inertia::render('Plataforma/Clinicas/Show', [
            'clinica' => is_array($data) ? $this->publicClinic($data) : null,
            'miembros' => $miembros,
            'invitaciones' => $invitaciones,
            'roles' => $this->assignableRoles(),
            'staffError' => $staffError,
            'error' => null,
        ])->toResponse($request);
    }

    /** INV-1: invitar a la clínica con uno o varios roles. La clínica sale de la ruta. */
    public function invitar(Request $request, int $clinica): RedirectResponse
    {
        $validator = Validator::make($request->only(['email', 'nombre', 'apellido', 'role_codes']), [
            'email' => ['required', 'string', 'email', 'max:255'],
            'nombre' => ['nullable', 'string', 'max:100', new NombrePersona],
            'apellido' => ['nullable', 'string', 'max:100', new NombrePersona],
            'role_codes' => ['required', 'array', 'min:1', 'max:10'],
            'role_codes.*' => ['string', 'distinct', ...self::roleRules()],
        ], ['role_codes.required' => 'Elegí al menos un rol.', 'role_codes.min' => 'Elegí al menos un rol.'], [
            'email' => 'correo', 'nombre' => 'nombre', 'apellido' => 'apellido', 'role_codes' => 'roles',
        ]);
        if ($validator->fails()) {
            return back()->withErrors($validator, 'invitar')->withInput($request->only(['email', 'nombre', 'apellido', 'role_codes']));
        }
        $input = $validator->validated();
        $body = ['email' => mb_strtolower(trim($input['email'])), 'role_codes' => array_values(array_unique($input['role_codes']))];
        foreach (['nombre', 'apellido'] as $k) {
            if (! empty($input[$k]) && trim((string) $input[$k]) !== '') {
                $body[$k] = trim((string) $input[$k]);
            }
        }

        try {
            $res = ApiHelper::createAsUser("platform/clinics/{$clinica}/invitations", $body)->json();
        } catch (RequestException|ConnectionException $e) {
            return back()->withErrors($this->staffErrors($e, 'email'), 'invitar')->withInput($request->only(['email', 'nombre', 'apellido', 'role_codes']));
        }

        $sent = is_array($res) && ($res['email_sent'] ?? false) === true;

        return back()->with('success', $sent
            ? 'Invitación enviada a '.$body['email'].'.'
            : 'La invitación se creó, pero el correo no pudo enviarse. Podés reenviarla.');
    }

    public function reenviarInvitacion(int $clinica, int $invitacion): RedirectResponse
    {
        return $this->staffAction("platform/clinics/{$clinica}/invitations/{$invitacion}/resend", 'Invitación reenviada.');
    }

    public function revocarInvitacion(int $clinica, int $invitacion): RedirectResponse
    {
        return $this->staffAction("platform/clinics/{$clinica}/invitations/{$invitacion}/revoke", 'Invitación revocada.');
    }

    /** Revoca el acceso de un miembro: sin borrar historial; efecto en la petición siguiente. */
    public function revocarMiembro(int $clinica, int $miembro): RedirectResponse
    {
        return $this->staffAction("platform/clinics/{$clinica}/members/{$miembro}/revoke", 'Acceso revocado. La persona ya no puede operar en esta clínica.');
    }

    /** Multirrol: agrega un rol del catálogo a un miembro activo de la clínica. */
    public function agregarRol(Request $request, int $clinica, int $miembro): RedirectResponse
    {
        $d = $request->validate(['role_code' => ['required', 'string', ...self::roleRules()]]);

        return $this->staffAction("platform/clinics/{$clinica}/members/{$miembro}/roles", 'Rol agregado. Los permisos cambian desde la próxima acción de la persona.', ['role_code' => $d['role_code']]);
    }

    /** Multirrol: quita un rol y conserva los demás (la API impide quitar el último). */
    public function quitarRol(int $clinica, int $miembro, string $rol): RedirectResponse
    {
        abort_if(in_array($rol, self::NOT_ASSIGNABLE_ROLES, true), 404);

        return $this->staffAction("platform/clinics/{$clinica}/members/{$miembro}/roles/{$rol}/revoke", 'Rol quitado. Los demás roles de la persona se mantienen.');
    }

    /** @return list<string> */
    private static function roleRules(): array
    {
        return ['regex:/^'.self::ROLE_PATTERN.'$/', 'not_in:'.implode(',', self::NOT_ASSIGNABLE_ROLES)];
    }

    /** @return list<array{code: string, name: string}> */
    private function assignableRoles(): array
    {
        try {
            $rows = ApiHelper::getAsUser('platform/roles')->json('roles');
        } catch (RequestException|ConnectionException) {
            $rows = null;
        }
        if (! is_array($rows) || $rows === []) {
            return array_map(fn ($code, $name) => compact('code', 'name'), array_keys(self::BASE_ROLES), self::BASE_ROLES);
        }

        return array_values(array_map(fn ($r) => ['code' => (string) ($r['code'] ?? ''), 'name' => (string) ($r['name'] ?? '')], $rows));
    }

    private function staffAction(string $endpoint, string $ok, array $body = []): RedirectResponse
    {
        try {
            ApiHelper::createAsUser($endpoint, $body);
        } catch (RequestException|ConnectionException $e) {
            return back()->withErrors($this->staffErrors($e, 'general'), 'personal');
        }

        return back()->with('success', $ok);
    }

    /** @return array<string, string> */
    private function staffErrors(RequestException|ConnectionException $e, string $field): array
    {
        $response = $e instanceof RequestException ? $e->response : null;
        $status = $response?->status();
        $message = $this->apiMessage($response);

        return match (true) {
            in_array($status, [409, 422], true) => [$field => $message ?? 'No se pudo completar la operación.'],
            $status === 400 => $this->validationErrors($response) + [$field => $message ?? 'Datos inválidos.'],
            $status === 404 => ['general' => 'El recurso ya no existe en esta clínica.'],
            $status === 403 => ['general' => 'No tenés permiso para administrar el personal de esta clínica.'],
            $status === 401 => ['general' => 'Tu sesión se renovó o expiró. Volvé a intentar.'],
            default => ['general' => $this->unavailableMessage($status)],
        };
    }

    private function publicMember(mixed $m): array
    {
        $m = is_array($m) ? $m : [];
        $u = is_array($m['user'] ?? null) ? $m['user'] : [];

        return [
            'membership_id' => (int) ($m['membership_id'] ?? 0),
            'nombre' => trim(((string) ($u['nombre'] ?? '')).' '.((string) ($u['apellido'] ?? ''))),
            'email' => (string) ($u['email'] ?? ''),
            'status' => (string) ($m['status'] ?? ''),
            'roles' => array_values(array_map(fn ($r) => [
                'code' => (string) ($r['code'] ?? ''), 'name' => (string) ($r['name'] ?? ''), 'status' => (string) ($r['status'] ?? ''),
            ], is_array($m['roles'] ?? null) ? $m['roles'] : [])),
        ];
    }

    private function publicInvitation(mixed $i): array
    {
        $i = is_array($i) ? $i : [];

        return [
            'id' => (int) ($i['id'] ?? 0),
            'email' => (string) ($i['email'] ?? ''),
            'status' => (string) ($i['status'] ?? ''),
            'roles' => array_values(array_filter(is_array($i['roles'] ?? null) ? $i['roles'] : [], 'is_string')),
            'expires_at' => is_string($i['expires_at'] ?? null) ? $i['expires_at'] : null,
            'resend_count' => (int) ($i['resend_count'] ?? 0),
        ];
    }

    public function estado(Request $request, int $clinica): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:active,suspended,disabled']]);
        try {
            ApiHelper::createAsUser("platform/clinics/{$clinica}/status", $data);
        } catch (RequestException|ConnectionException $e) {
            return back()->withErrors(['estado' => 'No se pudo confirmar el cambio. Verificá el estado de la clínica.']);
        }

        return back()->with('success', 'Estado actualizado.');
    }

    public function store(Request $request): RedirectResponse
    {
        // Validación local equivalente a la de la API (la API vuelve a validar).
        $validator = Validator::make($request->only(['name', 'code', 'status', 'area_codes']), [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'min:2', 'max:64', 'regex:'.self::CODE_PATTERN],
            'status' => ['nullable', 'in:'.implode(',', self::CREATABLE_STATUSES)],
            'area_codes' => ['sometimes', 'array', 'min:1'],
            'area_codes.*' => ['required', 'string', 'distinct', 'regex:/^[a-z][a-z0-9_]{0,47}$/'],
        ], [
            'code.regex' => 'El código admite letras, números, guion y guion bajo; debe empezar y terminar en letra o número.',
        ], [
            'name' => 'nombre',
            'code' => 'código',
            'status' => 'estado',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $input = $validator->validated();
        $body = ['name' => trim((string) $input['name'])];
        if (isset($input['area_codes'])) {
            $body['area_codes'] = $input['area_codes'];
        }
        if (! empty($input['code']) && trim((string) $input['code']) !== '') {
            $body['code'] = trim((string) $input['code']);
        }
        if (! empty($input['status'])) {
            $body['status'] = $input['status'];
        }

        try {
            $created = ApiHelper::createAsUser('platform/clinics', $body)->json();
        } catch (RequestException|ConnectionException $e) {
            return back()->withErrors($this->formErrors($e))->withInput();
        }

        $id = is_array($created) ? ($created['id'] ?? null) : null;
        if (! is_int($id) || $id < 1) {
            Log::error('Plataforma: la API respondió al alta de clínica sin id válido.');

            return redirect()->route('plataforma.clinicas.index')
                ->with('success', 'Clínica creada.');
        }

        return redirect()->route('plataforma.clinicas.show', ['clinica' => $id])
            ->with('success', 'Clínica creada correctamente.');
    }

    /** @return array{page: int, search: ?string, status: ?string} */
    private function filters(Request $request): array
    {
        $page = filter_var($request->query('page'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $search = $request->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : null;
        $status = $request->query('status');

        return [
            'page' => $page === false ? 1 : $page,
            'search' => $search === '' ? null : $search,
            'status' => is_string($status) && in_array($status, self::STATUSES, true) ? $status : null,
        ];
    }

    /** Solo campos públicos conocidos (nunca se reenvía la respuesta cruda). */
    private function publicClinic(array $c): array
    {
        return [
            'id' => (int) ($c['id'] ?? 0),
            'name' => (string) ($c['name'] ?? ''),
            'code' => isset($c['code']) && is_string($c['code']) ? $c['code'] : null,
            'status' => in_array($c['status'] ?? null, self::STATUSES, true) ? $c['status'] : 'disabled',
            'created_at' => is_string($c['created_at'] ?? null) ? $c['created_at'] : null,
            'updated_at' => is_string($c['updated_at'] ?? null) ? $c['updated_at'] : null,
        ];
    }

    /** @return array{0: string, 1: int} [estado de pantalla, código HTTP] */
    private function errorState(RequestException|ConnectionException $e): array
    {
        $status = $e instanceof RequestException ? $e->response?->status() : null;

        return match (true) {
            $status === 401 => ['session', 401],
            $status === 403 => ['forbidden', 403],
            $status === 404 => ['not_found', 404],
            default => $this->unavailable($status),
        };
    }

    /** @return array{0: string, 1: int} */
    private function unavailable(?int $status): array
    {
        Log::error('Plataforma: la API de clínicas no respondió correctamente.', ['status' => $status]);

        return ['unavailable', 503];
    }

    /** @return array<string, string> */
    private function formErrors(RequestException|ConnectionException $e): array
    {
        $response = $e instanceof RequestException ? $e->response : null;
        $status = $response?->status();

        return match (true) {
            $status === 409 => ['code' => $this->apiMessage($response) ?? 'Ya existe una clínica con ese código.'],
            $status === 400 => $this->validationErrors($response),
            $status === 403 => ['general' => 'No tenés permiso para administrar clínicas (rol de plataforma inactivo o revocado).'],
            $status === 401 => ['general' => 'Tu sesión se renovó o expiró. Volvé a enviar el formulario.'],
            default => ['general' => $this->unavailableMessage($status)],
        };
    }

    private function unavailableMessage(?int $status): string
    {
        Log::error('Plataforma: error al crear clínica en la API.', ['status' => $status]);

        return 'El servicio no está disponible. Intentá nuevamente más tarde.';
    }

    /** @return array<string, string> Mensajes de class-validator asignados a su campo. */
    private function validationErrors(?ApiResponse $response): array
    {
        $messages = $response?->json('message');
        $messages = is_array($messages) ? $messages : [is_string($messages) ? $messages : 'Datos inválidos.'];
        $errors = [];
        foreach ($messages as $message) {
            if (! is_string($message)) {
                continue;
            }
            $field = 'general';
            foreach (['name', 'code', 'status'] as $candidate) {
                if (str_starts_with($message, $candidate.' ')) {
                    $field = $candidate;
                    break;
                }
            }
            $errors[$field] ??= $message;
        }

        return $errors ?: ['general' => 'Datos inválidos.'];
    }

    private function apiMessage(?ApiResponse $response): ?string
    {
        $message = $response?->json('message');

        return is_string($message) && $message !== '' ? $message : null;
    }
}

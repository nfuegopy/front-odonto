<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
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

            return Inertia::render('Plataforma/Clinicas/Show', [
                'clinica' => is_array($data) ? $this->publicClinic($data) : null,
                'error' => null,
            ])->toResponse($request);
        } catch (RequestException|ConnectionException $e) {
            [$error, $status] = $this->errorState($e);

            return Inertia::render('Plataforma/Clinicas/Show', [
                'clinica' => null,
                'error' => $error,
            ])->toResponse($request)->setStatusCode($status);
        }
    }

    public function store(Request $request): RedirectResponse
    {
        // Validación local equivalente a la de la API (la API vuelve a validar).
        $validator = Validator::make($request->only(['name', 'code', 'status']), [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'min:2', 'max:64', 'regex:'.self::CODE_PATTERN],
            'status' => ['nullable', 'in:'.implode(',', self::CREATABLE_STATUSES)],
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

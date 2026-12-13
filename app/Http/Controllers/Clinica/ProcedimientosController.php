<?php

namespace App\Http\Controllers\Clinica;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use App\Http\Helpers\ClinicContext;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Catálogo efectivo y propio de procedimientos de la clínica activa.
 * La API impone aislamiento estricto por `ctx.clinic_id` (`ClinicContextGuard`)
 * y permisos `clinic.catalog.read` / `clinic.catalog.write`.
 */
class ProcedimientosController extends Controller
{
    public const REQUIRES = ['none', 'tooth', 'surface'];

    public const CODE_PATTERN = '/^[a-z][a-z0-9_]{1,39}$/';

    public function index(Request $request): Response
    {
        $puedeEditar = ClinicContext::can('clinic.catalog.write');

        try {
            $data = ApiHelper::getAsUser('clinic/procedures')->json();

            return Inertia::render('Clinica/Procedimientos/Index', [
                'procedimientos' => is_array($data['procedimientos'] ?? null) ? array_values($data['procedimientos']) : [],
                'hallazgos' => is_array($data['hallazgos'] ?? null) ? array_values($data['hallazgos']) : [],
                'puedeEditar' => $puedeEditar,
                'error' => null,
            ])->toResponse($request);
        } catch (RequestException|ConnectionException $e) {
            [$error, $status] = $this->errorState($e);

            return Inertia::render('Clinica/Procedimientos/Index', [
                'procedimientos' => [],
                'hallazgos' => [],
                'puedeEditar' => false,
                'error' => $error,
            ])->toResponse($request)->setStatusCode($status);
        }
    }

    public function overrideGlobal(Request $request, int $procedimiento): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['nullable', 'string', 'max:150'],
            'default_price' => ['required', 'integer', 'min:0', 'max:999999999'],
            'active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        $payload = [
            'default_price' => (int) $data['default_price'],
        ];
        if (isset($data['name']) && trim($data['name']) !== '') {
            $payload['name'] = trim($data['name']);
        }
        if (array_key_exists('active', $data)) {
            $payload['active'] = (bool) $data['active'];
        }
        if (isset($data['sort_order'])) {
            $payload['sort_order'] = (int) $data['sort_order'];
        }

        try {
            ApiHelper::putAsUser("clinic/procedures/global/{$procedimiento}", $payload);

            return back()->with('success', 'Precio personalizado guardado para esta clínica.');
        } catch (RequestException|ConnectionException $e) {
            return $this->backWithApiError($e);
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => ['required', 'string', 'max:40', 'regex:'.self::CODE_PATTERN],
            'name' => ['required', 'string', 'max:150'],
            'requires' => ['required', Rule::in(self::REQUIRES)],
            'default_price' => ['required', 'integer', 'min:0', 'max:999999999'],
            'result_finding_type_id' => ['nullable', 'integer', 'min:1'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], [
            'code.regex' => 'El código debe estar en minúsculas (letras, números o _) y comenzar con letra.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        $payload = [
            'code' => strtolower(trim($data['code'])),
            'name' => trim($data['name']),
            'requires' => $data['requires'],
            'default_price' => (int) $data['default_price'],
            'result_finding_type_id' => ! empty($data['result_finding_type_id']) ? (int) $data['result_finding_type_id'] : null,
            'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : 100,
        ];

        try {
            ApiHelper::createAsUser('clinic/procedures', $payload);

            return back()->with('success', 'Procedimiento propio creado para esta clínica.');
        } catch (RequestException|ConnectionException $e) {
            return $this->backWithApiError($e);
        }
    }

    public function update(Request $request, int $clinicProcedure): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:150'],
            'requires' => ['required', Rule::in(self::REQUIRES)],
            'default_price' => ['required', 'integer', 'min:0', 'max:999999999'],
            'result_finding_type_id' => ['nullable', 'integer', 'min:1'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        $payload = [
            'name' => trim($data['name']),
            'requires' => $data['requires'],
            'default_price' => (int) $data['default_price'],
            'result_finding_type_id' => ! empty($data['result_finding_type_id']) ? (int) $data['result_finding_type_id'] : null,
            'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : 100,
        ];

        try {
            ApiHelper::updateAsUser('clinic/procedures', $clinicProcedure, $payload);

            return back()->with('success', 'Procedimiento de la clínica actualizado.');
        } catch (RequestException|ConnectionException $e) {
            return $this->backWithApiError($e);
        }
    }

    public function estado(Request $request, int $clinicProcedure): RedirectResponse
    {
        $validated = $request->validate([
            'active' => ['required', 'boolean'],
        ]);

        try {
            ApiHelper::createAsUser("clinic/procedures/{$clinicProcedure}/status", [
                'active' => (bool) $validated['active'],
            ]);

            return back()->with('success', $validated['active'] ? 'Procedimiento activado.' : 'Procedimiento desactivado.');
        } catch (RequestException|ConnectionException $e) {
            return $this->backWithApiError($e);
        }
    }

    private function errorState(RequestException|ConnectionException $e): array
    {
        if ($e instanceof ConnectionException) {
            return ['No se pudo conectar con la API de OdontoMy.', 503];
        }
        $status = $e->response->status();
        if ($status === 403) {
            return ['No tenés permiso para consultar los procedimientos de esta clínica.', 403];
        }
        if ($status === 503) {
            return ['El módulo de procedimientos por clínica aún no está migrado en la base.', 503];
        }

        return ['El catálogo de procedimientos no está disponible en este momento.', $status >= 400 ? $status : 500];
    }

    private function backWithApiError(RequestException|ConnectionException $e): RedirectResponse
    {
        if ($e instanceof ConnectionException) {
            return back()->withErrors(['api_error' => 'No se pudo conectar con la API.'])->withInput();
        }
        $body = $e->response->json();
        $msg = is_array($body) && is_string($body['message'] ?? null)
            ? $body['message']
            : 'No se pudo completar la operación.';

        return back()->withErrors(['api_error' => $msg])->withInput();
    }
}

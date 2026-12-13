<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Administración global de catálogos clínicos (`dental_finding_types` y `procedure_catalog`)
 * bajo Plataforma. La API es la autoridad (PlatformAdminGuard); aquí no hay borrado físico.
 */
class CatalogosClinicosController extends Controller
{
    public const FINDING_APPLIES_TO = ['tooth', 'surface', 'both'];

    public const FINDING_CATEGORIES = ['condition', 'restoration', 'absence', 'prosthesis', 'other'];

    public const PROCEDURE_REQUIRES = ['none', 'tooth', 'surface'];

    public const CODE_PATTERN = '/^[a-z][a-z0-9_]{1,39}$/';

    public const COLOR_PATTERN = '/^#[0-9A-Fa-f]{6}$/';

    public function hallazgos(Request $request): Response
    {
        try {
            $rows = ApiHelper::getAsUser('platform/catalogs/findings')->json();

            return Inertia::render('Plataforma/Catalogos/Hallazgos', [
                'hallazgos' => is_array($rows) ? array_values($rows) : [],
                'error' => null,
            ])->toResponse($request);
        } catch (RequestException|ConnectionException $e) {
            [$error, $status] = $this->errorState($e);

            return Inertia::render('Plataforma/Catalogos/Hallazgos', [
                'hallazgos' => [],
                'error' => $error,
            ])->toResponse($request)->setStatusCode($status);
        }
    }

    public function storeHallazgo(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => ['required', 'string', 'max:40', 'regex:'.self::CODE_PATTERN],
            'name' => ['required', 'string', 'max:100'],
            'applies_to' => ['required', Rule::in(self::FINDING_APPLIES_TO)],
            'category' => ['required', Rule::in(self::FINDING_CATEGORIES)],
            'color' => ['required', 'string', 'regex:'.self::COLOR_PATTERN],
            'is_absence' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], [
            'code.regex' => 'El código debe estar en minúsculas (letras, números o _) y comenzar con letra.',
            'color.regex' => 'El color debe ser hexadecimal válido (#RRGGBB).',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        $payload = [
            'code' => strtolower(trim($data['code'])),
            'name' => trim($data['name']),
            'applies_to' => $data['applies_to'],
            'category' => $data['category'],
            'color' => strtoupper($data['color']),
            'is_absence' => (bool) ($data['is_absence'] ?? false),
            'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : 100,
        ];

        try {
            ApiHelper::createAsUser('platform/catalogs/findings', $payload);

            return back()->with('success', 'Tipo de hallazgo creado.');
        } catch (RequestException|ConnectionException $e) {
            return $this->backWithApiError($e);
        }
    }

    public function updateHallazgo(Request $request, int $hallazgo): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'applies_to' => ['required', Rule::in(self::FINDING_APPLIES_TO)],
            'category' => ['required', Rule::in(self::FINDING_CATEGORIES)],
            'color' => ['required', 'string', 'regex:'.self::COLOR_PATTERN],
            'is_absence' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], [
            'color.regex' => 'El color debe ser hexadecimal válido (#RRGGBB).',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        $payload = [
            'name' => trim($data['name']),
            'applies_to' => $data['applies_to'],
            'category' => $data['category'],
            'color' => strtoupper($data['color']),
            'is_absence' => (bool) ($data['is_absence'] ?? false),
            'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : 100,
        ];

        try {
            ApiHelper::updateAsUser('platform/catalogs/findings', $hallazgo, $payload);

            return back()->with('success', 'Tipo de hallazgo actualizado.');
        } catch (RequestException|ConnectionException $e) {
            return $this->backWithApiError($e);
        }
    }

    public function estadoHallazgo(Request $request, int $hallazgo): RedirectResponse
    {
        $validated = $request->validate([
            'active' => ['required', 'boolean'],
        ]);

        try {
            ApiHelper::createAsUser("platform/catalogs/findings/{$hallazgo}/status", [
                'active' => (bool) $validated['active'],
            ]);

            return back()->with('success', $validated['active'] ? 'Hallazgo activado.' : 'Hallazgo desactivado.');
        } catch (RequestException|ConnectionException $e) {
            return $this->backWithApiError($e);
        }
    }

    public function procedimientos(Request $request): Response
    {
        try {
            $procedimientos = ApiHelper::getAsUser('platform/catalogs/procedures')->json();
            $hallazgos = ApiHelper::getAsUser('platform/catalogs/findings')->json();

            return Inertia::render('Plataforma/Catalogos/Procedimientos', [
                'procedimientos' => is_array($procedimientos) ? array_values($procedimientos) : [],
                'hallazgos' => is_array($hallazgos) ? array_values($hallazgos) : [],
                'error' => null,
            ])->toResponse($request);
        } catch (RequestException|ConnectionException $e) {
            [$error, $status] = $this->errorState($e);

            return Inertia::render('Plataforma/Catalogos/Procedimientos', [
                'procedimientos' => [],
                'hallazgos' => [],
                'error' => $error,
            ])->toResponse($request)->setStatusCode($status);
        }
    }

    public function storeProcedimiento(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => ['required', 'string', 'max:40', 'regex:'.self::CODE_PATTERN],
            'name' => ['required', 'string', 'max:150'],
            'requires' => ['required', Rule::in(self::PROCEDURE_REQUIRES)],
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
            ApiHelper::createAsUser('platform/catalogs/procedures', $payload);

            return back()->with('success', 'Procedimiento creado.');
        } catch (RequestException|ConnectionException $e) {
            return $this->backWithApiError($e);
        }
    }

    public function updateProcedimiento(Request $request, int $procedimiento): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:150'],
            'requires' => ['required', Rule::in(self::PROCEDURE_REQUIRES)],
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
            ApiHelper::updateAsUser('platform/catalogs/procedures', $procedimiento, $payload);

            return back()->with('success', 'Procedimiento actualizado.');
        } catch (RequestException|ConnectionException $e) {
            return $this->backWithApiError($e);
        }
    }

    public function estadoProcedimiento(Request $request, int $procedimiento): RedirectResponse
    {
        $validated = $request->validate([
            'active' => ['required', 'boolean'],
        ]);

        try {
            ApiHelper::createAsUser("platform/catalogs/procedures/{$procedimiento}/status", [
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
            return ['No tenés permiso para administrar catálogos globales.', 403];
        }
        if ($status === 503) {
            return ['El esquema de catálogos clínicos no está disponible en la base.', 503];
        }

        return ['El servicio de catálogos no está disponible en este momento.', $status >= 400 ? $status : 500];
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

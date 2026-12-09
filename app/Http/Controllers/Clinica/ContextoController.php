<?php

namespace App\Http\Controllers\Clinica;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use App\Http\Helpers\ClinicContext;
use App\Http\Middleware\EnsurePlatformAdmin;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * V1-7 — Selector de clínica. La lista sale de GET /auth/memberships (fresca) y la
 * elección se confirma con GET /clinic/context antes de guardarla en la sesión.
 */
class ContextoController extends Controller
{
    public function create(Request $request): Response
    {
        $error = null;
        try {
            $list = ClinicContext::normalizeMemberships(ApiHelper::memberships()->json());
            if ($list === null) {
                throw new \UnexpectedValueException('Respuesta de membresías inválida.');
            }
            ClinicContext::storeMemberships($list);
            // La selección actual ya no figura entre las membresías activas: se descarta.
            if (ClinicContext::id() !== null
                && ! in_array(ClinicContext::id(), array_column($list, 'clinic_id'), true)) {
                ClinicContext::forget();
            }
        } catch (RequestException|ConnectionException|\UnexpectedValueException $e) {
            Log::warning('Selector de clínica: no se pudieron obtener las membresías.', ['exception' => get_class($e)]);
            $list = ClinicContext::memberships();
            $error = 'unavailable';
        }

        return Inertia::render('Clinica/Seleccionar', [
            'membresias' => $list,
            'actual' => ClinicContext::id(),
            'esAdminPlataforma' => EnsurePlatformAdmin::isPlatformAdmin($request),
            'aviso' => $request->session()->get('clinic_notice'),
            'error' => $error,
        ])->toResponse($request);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'clinic_id' => ['required', 'integer', 'min:1', 'max:4294967295'],
        ]);

        try {
            $result = ClinicContext::select((int) $validated['clinic_id']);
        } catch (Throwable $e) {
            Log::warning('Selector de clínica: la API no respondió.', ['exception' => get_class($e)]);
            throw ValidationException::withMessages([
                'clinic_id' => 'El servicio no está disponible. Intentá nuevamente en unos minutos.',
            ]);
        }

        if ($result === ClinicContext::DENIED) {
            throw ValidationException::withMessages([
                'clinic_id' => 'No tenés acceso activo a esa clínica.',
            ]);
        }

        return redirect()->route('dashboard');
    }
}

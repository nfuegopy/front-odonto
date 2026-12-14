<?php

namespace App\Http\Middleware;

use App\Http\Helpers\ClinicContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * V1-7 (B3) — Revalida la clínica elegida contra la API para que el menú y el dashboard
 * reflejen el acceso real. La API sigue siendo la autoridad de cada operación: relee
 * membresía, roles y permisos en CADA llamada.
 *
 * Uso: `clinic` (exige clínica) o `clinic:optional` (dashboard: refresca si hay).
 * - C2 (rendimiento QA): si la API confirmó la clínica hace menos de
 *   ClinicContext::REVALIDATE_AFTER_SECONDS, no se vuelve a llamar a /clinic/context.
 * - API confirma → actualiza roles/permisos en sesión.
 * - API niega (403/400) → borra la selección; `clinic` redirige al selector con aviso.
 * - Cualquier llamada de la solicitud que reciba 403 de acceso a la clínica
 *   (ClinicContext::handleForbidden) → selección borrada; `clinic` descarta la respuesta y
 *   redirige al selector; `clinic:optional` solo deja el aviso.
 * - API inaccesible → conserva la selección (no es una revocación) y sigue.
 */
class EnsureClinicContext
{
    public const REVOKED_MESSAGE = 'Tu acceso a la clínica seleccionada cambió. Elegí una clínica para continuar.';

    public function handle(Request $request, Closure $next, string $mode = 'required'): Response
    {
        if (! $request->user() || ! $request->hasSession()) {
            return $next($request);
        }

        $current = ClinicContext::id();
        if ($current !== null && ! ClinicContext::isFresh()) {
            try {
                if (ClinicContext::select($current) === ClinicContext::DENIED) {
                    $current = null;
                    $request->session()->flash('clinic_notice', self::REVOKED_MESSAGE);
                }
            } catch (Throwable $e) {
                Log::warning('Contexto clínico: no se pudo revalidar con la API.', ['exception' => get_class($e)]);
            }
            // La revalidación ya trató su propio 403: no es una revocación "a mitad de pantalla".
            ClinicContext::clearRevoked($request);
        }

        if ($current === null && $mode !== 'optional') {
            return $this->toSelector($request);
        }

        $response = $next($request);

        if (ClinicContext::wasRevoked($request)) {
            $request->session()->flash('clinic_notice', self::REVOKED_MESSAGE);
            if ($mode !== 'optional') {
                return $this->toSelector($request);
            }
        }

        return $response;
    }

    private function toSelector(Request $request): Response
    {
        if (ClinicContext::memberships() === []) {
            abort(403, 'No tenés acceso activo a ninguna clínica.');
        }

        return redirect()->route('clinica.seleccionar', [], $request->isMethod('GET') ? 302 : 303);
    }
}

<?php

namespace App\Http\Middleware;

use App\Http\Helpers\ClinicContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * V1-7 (B3) — Revalida la clínica elegida contra la API en cada navegación, para que el
 * menú y el dashboard reflejen el acceso real (una revocación se ve en la página
 * siguiente). La API sigue siendo la autoridad de cada operación.
 *
 * Uso: `clinic` (exige clínica) o `clinic:optional` (dashboard: refresca si hay).
 * - API confirma → actualiza roles/permisos en sesión.
 * - API niega (403/400) → borra la selección; `clinic` redirige al selector con aviso.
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
        if ($current !== null) {
            try {
                if (ClinicContext::select($current) === ClinicContext::DENIED) {
                    $current = null;
                    $request->session()->flash('clinic_notice', self::REVOKED_MESSAGE);
                }
            } catch (Throwable $e) {
                Log::warning('Contexto clínico: no se pudo revalidar con la API.', ['exception' => get_class($e)]);
            }
        }

        if ($current === null && $mode !== 'optional') {
            if (ClinicContext::memberships() === []) {
                abort(403, 'No tenés acceso activo a ninguna clínica.');
            }

            return redirect()->route('clinica.seleccionar', [], $request->isMethod('GET') ? 302 : 303);
        }

        return $next($request);
    }
}

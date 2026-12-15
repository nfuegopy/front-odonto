<?php

namespace App\Http\Controllers\Clinica;

use App\Http\Controllers\Clinica\Concerns\TraduceErroresApi;
use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use App\Http\Helpers\ClinicContext;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Entradas de menú "Odontograma" y "Periodontograma": elegir el paciente y pasar a la
 * pantalla de cada módulo. No muestra datos clínicos; la API vuelve a validar al abrirlos.
 */
class OdontologiaController extends Controller
{
    use TraduceErroresApi;

    public function odontograma(Request $request): Response
    {
        return $this->selector($request, 'odontograma', 'clinic.records.read');
    }

    public function periodontograma(Request $request): Response
    {
        return $this->selector($request, 'periodontograma', 'clinic.periodontogram.read');
    }

    private function selector(Request $request, string $modulo, string $permiso): Response
    {
        $filters = [
            'q' => mb_substr(trim((string) $request->query('q', '')), 0, 100) ?: null,
            'page' => max(1, (int) $request->query('page', 1)),
        ];
        $props = ['modulo' => $modulo, 'pacientes' => [], 'meta' => ['total' => 0, 'page' => 1, 'limit' => 20, 'totalPages' => 0], 'filters' => $filters, 'error' => null];
        // Sin menú dinámico el contexto no informa el área: decide la API al abrir el módulo.
        if (! ClinicContext::can($permiso) || ! (ClinicContext::current()['dentistry'] ?? true)) {
            [$props['error'], $status] = ['forbidden', 403];
        } else {
            try {
                $r = ApiHelper::getAsUser('clinic/patients', array_filter($filters + ['limit' => 20], fn ($v) => $v !== null))->json();
                $props['pacientes'] = array_map(fn ($p) => [
                    'id' => $p['id'],
                    'numero_ficha' => $p['numero_ficha'] ?? null,
                    'status' => $p['status'] ?? 'active',
                    'nombre' => $p['persona']['nombre'] ?? '',
                    'apellido' => $p['persona']['apellido'] ?? '',
                    'documento' => $p['persona']['documento_numero'] ?? null,
                ], is_array($r['data'] ?? null) ? $r['data'] : []);
                foreach (array_keys($props['meta']) as $k) {
                    $props['meta'][$k] = (int) ($r[$k] ?? $props['meta'][$k]);
                }
                $status = 200;
            } catch (RequestException|ConnectionException $e) {
                [$props['error'], $status] = $this->estadoError($e);
            }
        }

        return Inertia::render('Clinica/Odontologia/Pacientes', $props)->toResponse($request)->setStatusCode($status);
    }
}

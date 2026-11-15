<?php

namespace App\Http\Controllers\Cobranzas;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CuotaPagoController extends Controller
{
    public function index(): Response
    {
        try {
            $resCuotas = ApiHelper::getAsUser('/cobranzas/cuotas-pagos?limit=100')->json();
            $cuotas    = is_array($resCuotas['data'] ?? null) ? $resCuotas['data'] : (is_array($resCuotas) ? $resCuotas : []);
        } catch (\Exception $e) { $cuotas = []; }

        try {
            $resSusc       = ApiHelper::getAsUser('/cobranzas/suscripciones?limit=100')->json();
            $suscripciones = is_array($resSusc['data'] ?? null) ? $resSusc['data'] : [];
        } catch (\Exception $e) { $suscripciones = []; }

        return Inertia::render('Cobranzas/CuotaPago/Index', [
            'cuotas'        => $cuotas,
            'suscripciones' => $suscripciones,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'suscripcion_id'    => 'required|integer',
            'monto'             => 'required|integer|min:1',
            'fecha_vencimiento' => 'required|date',
            'fecha_pago'        => 'nullable|date',
            'estado'            => 'required|in:PENDIENTE,PAGADO,VENCIDO',
        ]);

        try {
            ApiHelper::createAsUser('/cobranzas/cuotas-pagos', $validated);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $msg = $e->response->json()['message'] ?? 'Error al registrar la cuota.';
            return back()->withErrors(['api_error' => $msg]);
        }

        return redirect()->route('cobranzas.cuotas-pagos.index')
            ->with('flash', ['type' => 'success', 'message' => 'Cuota registrada correctamente.']);
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'monto'             => 'sometimes|integer|min:1',
            'fecha_vencimiento' => 'sometimes|date',
            'fecha_pago'        => 'nullable|date',
            'estado'            => 'sometimes|in:PENDIENTE,PAGADO,VENCIDO',
        ]);

        try {
            ApiHelper::updateAsUser('/cobranzas/cuotas-pagos', $id, $validated);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $msg = $e->response->json()['message'] ?? 'Error al actualizar la cuota.';
            return back()->withErrors(['api_error' => $msg]);
        }

        return redirect()->route('cobranzas.cuotas-pagos.index')
            ->with('flash', ['type' => 'success', 'message' => 'Cuota actualizada correctamente.']);
    }

    public function destroy(string $id)
    {
        try {
            ApiHelper::deleteAsUser('/cobranzas/cuotas-pagos', $id);
        } catch (\Exception $e) {
            return back()->withErrors(['api_error' => 'No se pudo eliminar la cuota.']);
        }

        return redirect()->route('cobranzas.cuotas-pagos.index')
            ->with('flash', ['type' => 'success', 'message' => 'Cuota eliminada.']);
    }
}

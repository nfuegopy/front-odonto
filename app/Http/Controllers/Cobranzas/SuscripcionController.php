<?php

namespace App\Http\Controllers\Cobranzas;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SuscripcionController extends Controller
{
    public function index(): Response
    {
        try {
            $resSusc    = ApiHelper::getAsUser('/cobranzas/suscripciones?limit=100')->json();
            $suscripciones = is_array($resSusc['data'] ?? null) ? $resSusc['data'] : (is_array($resSusc) ? $resSusc : []);
        } catch (\Exception $e) { $suscripciones = []; }

        try {
            $resContrib     = ApiHelper::getAsUser('/negocio/contribuyentes?limit=100')->json();
            $contribuyentes = is_array($resContrib['data'] ?? null) ? $resContrib['data'] : [];
        } catch (\Exception $e) { $contribuyentes = []; }

        return Inertia::render('Cobranzas/Suscripcion/Index', [
            'suscripciones'  => $suscripciones,
            'contribuyentes' => $contribuyentes,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'contribuyente_id' => 'required|integer',
            'estado'           => 'required|in:ACTIVO,MOROSO,CANCELADO',
            'fecha_inicio'     => 'required|date',
            'es_trial'         => 'boolean',
            'trial_hasta'      => 'nullable|date|required_if:es_trial,true',
        ]);

        try {
            ApiHelper::createAsUser('/cobranzas/suscripciones', $validated);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $msg = $e->response->json()['message'] ?? 'Error al crear la suscripción.';
            return back()->withErrors(['api_error' => $msg]);
        }

        return redirect()->route('cobranzas.suscripciones.index')
            ->with('flash', ['type' => 'success', 'message' => 'Suscripción creada correctamente.']);
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'estado'      => 'sometimes|required|in:ACTIVO,MOROSO,CANCELADO',
            'es_trial'    => 'boolean',
            'trial_hasta' => 'nullable|date',
        ]);

        try {
            ApiHelper::updateAsUser('/cobranzas/suscripciones', $id, $validated);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $msg = $e->response->json()['message'] ?? 'Error al actualizar la suscripción.';
            return back()->withErrors(['api_error' => $msg]);
        }

        return redirect()->route('cobranzas.suscripciones.index')
            ->with('flash', ['type' => 'success', 'message' => 'Suscripción actualizada correctamente.']);
    }

    public function destroy(string $id)
    {
        try {
            ApiHelper::deleteAsUser('/cobranzas/suscripciones', $id);
        } catch (\Exception $e) {
            return back()->withErrors(['api_error' => 'No se pudo eliminar la suscripción.']);
        }

        return redirect()->route('cobranzas.suscripciones.index')
            ->with('flash', ['type' => 'success', 'message' => 'Suscripción eliminada.']);
    }
}

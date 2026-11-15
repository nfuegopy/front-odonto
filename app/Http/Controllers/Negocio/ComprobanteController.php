<?php

namespace App\Http\Controllers\Negocio;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ComprobanteController extends Controller
{
    public function index(Request $request): Response
    {
        $params = '/negocio/comprobantes?limit=60';
        if ($request->filled('contribuyente_id')) $params .= '&contribuyente_id=' . $request->get('contribuyente_id');
        if ($request->filled('estado_ocr'))       $params .= '&estado_ocr=' . $request->get('estado_ocr');

        try {
            $res          = ApiHelper::getAsUser($params)->json();
            $comprobantes = is_array($res['data'] ?? null) ? $res['data'] : [];
        } catch (\Exception $e) { $comprobantes = []; }

        try {
            $resC           = ApiHelper::getAsUser('/negocio/contribuyentes?limit=100')->json();
            $contribuyentes = is_array($resC['data'] ?? null) ? $resC['data'] : [];
        } catch (\Exception $e) { $contribuyentes = []; }

        return Inertia::render('Negocio/Comprobante/Index', [
            'comprobantes'   => $comprobantes,
            'contribuyentes' => $contribuyentes,
            'filtros'        => $request->only(['contribuyente_id', 'estado_ocr']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'contribuyente_id'    => 'required|integer',
            'nro_comprobante'     => 'required|string|max:15',
            'timbrado'            => 'required|string|size:8',
            'ruc_emisor'          => 'required|string|max:20',
            'razon_social_emisor' => 'required|string|max:255',
            'fecha_emision'       => 'required|date',
            'monto_total'         => 'required|integer|min:1',
            'gravada_10'          => 'nullable|integer|min:0',
            'gravada_5'           => 'nullable|integer|min:0',
            'exenta'              => 'nullable|integer|min:0',
            'iva_10'              => 'nullable|integer|min:0',
            'iva_5'               => 'nullable|integer|min:0',
            'tipo_comprobante_set'=> 'nullable|integer',
            'condicion_operacion' => 'nullable|integer|in:1,2',
            'imputa_iva'          => 'nullable|in:S,N',
            'imputa_ire'          => 'nullable|in:S,N',
            'imputa_irp'          => 'nullable|in:S,N',
            'no_imputa'           => 'nullable|in:S,N',
            'moneda_extranjera'   => 'nullable|in:S,N',
            'tipo_gasto'          => 'nullable|in:ALIMENTACION,SALUD,EDUCACION,VIVIENDA,VESTIMENTA,ESPARCIMIENTO,CAPACITACION,OTROS',
            'comprobante_asociado'=> 'nullable|string|max:15',
            'timbrado_asociado'   => 'nullable|string|max:8',
        ]);

        try {
            ApiHelper::createAsUser('/negocio/comprobantes', $validated);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $status = $e->response->status();
            $msg    = $e->response->json()['message'] ?? 'Error al registrar el comprobante.';
            if ($status === 409) $msg = 'Ya existe un comprobante con ese timbrado y número para este emisor.';
            if ($status === 403) $msg = 'Sin suscripción activa o sin permisos para este contribuyente.';
            return back()->withErrors(['api_error' => $msg]);
        }

        return redirect()->route('negocio.comprobantes.index')
            ->with('flash', ['type' => 'success', 'message' => 'Comprobante registrado correctamente.']);
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'nro_comprobante'     => 'sometimes|string|max:15',
            'timbrado'            => 'sometimes|string|size:8',
            'ruc_emisor'          => 'sometimes|string|max:20',
            'razon_social_emisor' => 'sometimes|string|max:255',
            'fecha_emision'       => 'sometimes|date',
            'monto_total'         => 'sometimes|integer|min:1',
            'gravada_10'          => 'nullable|integer|min:0',
            'gravada_5'           => 'nullable|integer|min:0',
            'exenta'              => 'nullable|integer|min:0',
            'iva_10'              => 'nullable|integer|min:0',
            'iva_5'               => 'nullable|integer|min:0',
            'tipo_comprobante_set'=> 'nullable|integer',
            'condicion_operacion' => 'nullable|integer|in:1,2',
            'imputa_iva'          => 'nullable|in:S,N',
            'imputa_ire'          => 'nullable|in:S,N',
            'imputa_irp'          => 'nullable|in:S,N',
            'no_imputa'           => 'nullable|in:S,N',
            'moneda_extranjera'   => 'nullable|in:S,N',
            'tipo_gasto'          => 'nullable|in:ALIMENTACION,SALUD,EDUCACION,VIVIENDA,VESTIMENTA,ESPARCIMIENTO,CAPACITACION,OTROS',
            'estado_ocr'          => 'nullable|in:EN_COLA,PROCESANDO,AUTO_PROCESADO,REQUIERE_REVISION,VERIFICADO_HUMANO,ERROR_PROCESAMIENTO',
        ]);

        try {
            ApiHelper::updateAsUser('/negocio/comprobantes', $id, $validated);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $msg = $e->response->json()['message'] ?? 'Error al actualizar el comprobante.';
            return back()->withErrors(['api_error' => $msg]);
        }

        return redirect()->route('negocio.comprobantes.index')
            ->with('flash', ['type' => 'success', 'message' => 'Comprobante actualizado correctamente.']);
    }

    public function destroy(string $id)
    {
        try {
            ApiHelper::deleteAsUser('/negocio/comprobantes', $id);
        } catch (\Exception $e) {
            return back()->withErrors(['api_error' => 'No se pudo eliminar el comprobante.']);
        }

        return redirect()->route('negocio.comprobantes.index')
            ->with('flash', ['type' => 'success', 'message' => 'Comprobante eliminado (soft delete).']);
    }

    public function reclamar(string $id)
    {
        try {
            ApiHelper::createAsUser('/negocio/comprobantes/bolsa/' . $id . '/reclamar', []);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $msg = $e->response->json()['message'] ?? 'No se pudo reclamar el comprobante.';
            return back()->withErrors(['api_error' => $msg]);
        }

        return redirect()->route('negocio.comprobantes.index', ['estado_ocr' => 'REQUIERE_REVISION'])
            ->with('flash', ['type' => 'success', 'message' => 'Comprobante reclamado. Podés editarlo para verificar.']);
    }
}

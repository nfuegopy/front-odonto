<?php

namespace App\Http\Controllers\Negocio;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContribuyenteController extends Controller
{
    public function index(): Response
    {
        try {
            $resContrib = ApiHelper::getAsUser('/negocio/contribuyentes?limit=100');
            $raw = $resContrib->json();
            $contribuyentes = is_array($raw['data'] ?? null) ? $raw['data'] : (is_array($raw) ? $raw : []);
        } catch (\Exception $e) {
            $contribuyentes = [];
        }

        try {
            $resPersonas = ApiHelper::getAsUser('/personas?limit=100');
            $rawP = $resPersonas->json();
            $personas = is_array($rawP['data'] ?? null) ? $rawP['data'] : (is_array($rawP) ? $rawP : []);
        } catch (\Exception $e) {
            $personas = [];
        }

        try {
            $tiposDoc = ApiHelper::getAsUser('/tipos-documento')->json();
            $tiposDoc = is_array($tiposDoc) ? $tiposDoc : [];
        } catch (\Exception $e) {
            $tiposDoc = [];
        }

        return Inertia::render('Negocio/Contribuyente/Index', [
            'contribuyentes' => $contribuyentes,
            'personas'       => $personas,
            'tiposDocumento' => $tiposDoc,
        ]);
    }

    public function store(Request $request)
    {
        // Modo A: seleccionar persona existente
        // Modo B: crear persona nueva inline
        $modoPersonaNueva = $request->boolean('persona_nueva');

        if ($modoPersonaNueva) {
            $request->validate([
                'persona.nombre'                         => 'required|string|max:100',
                'persona.apellido'                       => 'required|string|max:100',
                'persona.telefono'                       => 'nullable|string|max:20',
                'persona.documentos'                     => 'required|array|min:1',
                'persona.documentos.*.tipo_documento_id' => 'required|integer',
                'persona.documentos.*.numero'            => 'required|string|max:50',
            ]);

            try {
                $personaCreada = ApiHelper::createAsUser('/personas', $request->input('persona'))->json();
                $personaId = $personaCreada['id'];
            } catch (\Illuminate\Http\Client\RequestException $e) {
                $msg = $e->response->json()['message'] ?? 'Error al crear la persona.';
                return back()->withErrors(['api_error' => 'Error creando persona: ' . $msg]);
            }
        } else {
            $request->validate(['persona_id' => 'required|integer']);
            $personaId = $request->integer('persona_id');
        }

        $request->validate([
            'ruc'           => 'required|string|max:20',
            'dv'            => 'required|integer|min:0|max:9',
            'razon_social'  => 'required|string|max:255',
            'tipo_impuesto' => 'required|in:IVA_GENERAL,IRP_RSP,IRE_RESIMPLE',
        ]);

        try {
            ApiHelper::createAsUser('/negocio/contribuyentes', [
                'persona_id'    => $personaId,
                'ruc'           => $request->input('ruc'),
                'dv'            => $request->integer('dv'),
                'razon_social'  => $request->input('razon_social'),
                'tipo_impuesto' => $request->input('tipo_impuesto'),
            ]);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $errorData = $e->response->json();
            $msg = $errorData['message'] ?? 'Error al crear el contribuyente.';
            if ($e->response->status() === 409) {
                $msg = 'El RUC ' . $request->input('ruc') . ' ya está registrado.';
            }
            return back()->withErrors(['api_error' => $msg]);
        }

        return redirect()->route('negocio.contribuyentes.index')
            ->with('flash', ['type' => 'success', 'message' => 'Contribuyente creado correctamente.']);
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'ruc'           => 'sometimes|required|string|max:20',
            'dv'            => 'sometimes|required|integer|min:0|max:9',
            'razon_social'  => 'sometimes|required|string|max:255',
            'tipo_impuesto' => 'sometimes|required|in:IVA_GENERAL,IRP_RSP,IRE_RESIMPLE',
        ]);

        try {
            ApiHelper::updateAsUser('/negocio/contribuyentes', $id, $validated);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $errorData = $e->response->json();
            $msg = $errorData['message'] ?? 'Error al actualizar el contribuyente.';
            return back()->withErrors(['api_error' => $msg]);
        }

        return redirect()->route('negocio.contribuyentes.index')
            ->with('flash', ['type' => 'success', 'message' => 'Contribuyente actualizado correctamente.']);
    }

    public function destroy(string $id)
    {
        try {
            ApiHelper::deleteAsUser('/negocio/contribuyentes', $id);
        } catch (\Exception $e) {
            return back()->withErrors(['api_error' => 'No se pudo eliminar el contribuyente.']);
        }

        return redirect()->route('negocio.contribuyentes.index')
            ->with('flash', ['type' => 'success', 'message' => 'Contribuyente eliminado correctamente.']);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Rules\NombrePersona;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PersonaController extends Controller
{
    public function index(): Response
    {
        try {
            $resPersonas  = ApiHelper::getAsUser('/personas?limit=100')->json();
            $resTiposDoc  = ApiHelper::getAsUser('/tipos-documento')->json();
            $resCiudades  = ApiHelper::getAll('/ciudad?limit=500')->json(); // ApiKeyGuard
        } catch (\Exception $e) {
            $resPersonas = ['data' => []]; $resTiposDoc = []; $resCiudades = [];
        }

        $personas  = is_array($resPersonas['data'] ?? null) ? $resPersonas['data'] : (is_array($resPersonas) ? $resPersonas : []);
        $tiposDoc  = is_array($resTiposDoc) ? $resTiposDoc : [];
        $ciudades  = is_array($resCiudades['data'] ?? null) ? $resCiudades['data'] : (is_array($resCiudades) ? $resCiudades : []);

        return Inertia::render('Admin/Persona/Index', [
            'personas'       => $personas,
            'tiposDocumento' => $tiposDoc,
            'ciudades'       => $ciudades,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre'                                   => ['required', 'string', 'max:100', new NombrePersona],
            'apellido'                                 => ['required', 'string', 'max:100', new NombrePersona],
            'telefono'                                 => 'nullable|string|max:20',
            'direccion'                                => 'nullable|string|max:255',
            'ciudad_id'                                => 'nullable|integer',
            'documentos'                               => 'required|array|min:1',
            'documentos.*.tipo_documento_id'           => 'required|integer',
            'documentos.*.numero'                      => 'required|string|max:50',
            'documentos.*.fecha_vencimiento'           => 'nullable|date',
        ]);

        try {
            ApiHelper::createAsUser('/personas', $validated);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $msg = $e->response->json()['message'] ?? 'Error al crear la persona.';
            return back()->withErrors(['api_error' => $msg]);
        }

        return redirect()->route('admin.persona.index')
            ->with('flash', ['type' => 'success', 'message' => 'Persona creada exitosamente.']);
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'nombre'    => ['sometimes', 'required', 'string', 'max:100', new NombrePersona],
            'apellido'  => ['sometimes', 'required', 'string', 'max:100', new NombrePersona],
            'telefono'  => 'nullable|string|max:20',
            'direccion' => 'nullable|string|max:255',
            'ciudad_id' => 'nullable|integer',
        ]);

        try {
            ApiHelper::updateAsUser('/personas', $id, $validated);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $msg = $e->response->json()['message'] ?? 'Error al actualizar la persona.';
            return back()->withErrors(['api_error' => $msg]);
        }

        return redirect()->route('admin.persona.index')
            ->with('flash', ['type' => 'success', 'message' => 'Persona actualizada exitosamente.']);
    }

    public function destroy(string $id)
    {
        try {
            ApiHelper::deleteAsUser('/personas', $id);
        } catch (\Exception $e) {
            return back()->withErrors(['api_error' => 'No se pudo eliminar la persona.']);
        }

        return redirect()->route('admin.persona.index')
            ->with('flash', ['type' => 'success', 'message' => 'Persona eliminada exitosamente.']);
    }
}

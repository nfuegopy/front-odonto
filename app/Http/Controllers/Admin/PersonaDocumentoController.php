<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PersonaDocumentoController extends Controller
{
    public function index(): Response
    {
        try {
            $personaDocumentos = ApiHelper::getAsUser('/persona-documentos?limit=100')->json();
        } catch (\Exception $e) {
            $personaDocumentos = [];
        }
        $lista = is_array($personaDocumentos['data'] ?? null) ? $personaDocumentos['data'] : (is_array($personaDocumentos) ? $personaDocumentos : []);
        return Inertia::render('Admin/PersonaDocumento/Index', ['personaDocumentos' => $lista]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'numero'           => 'required|string|max:50',
            'fecha_vencimiento'=> 'nullable|date',
            'persona_id'       => 'required|integer',
            'tipo_documento_id'=> 'required|integer',
        ]);
        ApiHelper::createAsUser('/persona-documentos', $request->all());
        return redirect()->route('admin.personadocumento.index')->with('flash', ['type' => 'success', 'message' => 'Documento guardado.']);
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'numero'           => 'required|string|max:50',
            'fecha_vencimiento'=> 'nullable|date',
        ]);
        ApiHelper::updateAsUser('/persona-documentos', $id, $request->all());
        return redirect()->route('admin.personadocumento.index')->with('flash', ['type' => 'success', 'message' => 'Documento actualizado.']);
    }

    public function destroy(string $id)
    {
        ApiHelper::deleteAsUser('/persona-documentos', $id);
        return redirect()->route('admin.personadocumento.index')->with('flash', ['type' => 'success', 'message' => 'Documento eliminado.']);
    }
}

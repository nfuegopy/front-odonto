<?php

namespace App\Http\Controllers\Parametros;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TipoDocumentoController extends Controller
{
    public function index(): Response
    {
        try {
            $tiposDocumento = ApiHelper::getAsUser('/tipos-documento')->json();
        } catch (\Exception $e) {
            $tiposDocumento = [];
        }
        return Inertia::render('Parametros/TipoDocumento/Index', [
            'tiposDocumento' => is_array($tiposDocumento) ? $tiposDocumento : [],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'codigo' => 'required|string|max:10',
            'nombre' => 'required|string|max:100',
        ]);
        ApiHelper::createAsUser('/tipos-documento', $request->all());
        return redirect()->route('parametros.tipodocumento.index')->with('flash', ['type' => 'success', 'message' => 'Tipo de Documento creado exitosamente.']);
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'codigo' => 'required|string|max:10',
            'nombre' => 'required|string|max:100',
        ]);
        ApiHelper::updateAsUser('/tipos-documento', $id, $request->all());
        return redirect()->route('parametros.tipodocumento.index')->with('flash', ['type' => 'success', 'message' => 'Tipo de Documento actualizado exitosamente.']);
    }

    public function destroy(string $id)
    {
        ApiHelper::deleteAsUser('/tipos-documento', $id);
        return redirect()->route('parametros.tipodocumento.index')->with('flash', ['type' => 'success', 'message' => 'Tipo de Documento eliminado exitosamente.']);
    }
}

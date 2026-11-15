<?php

namespace App\Http\Controllers\Parametros;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaisController extends Controller
{
    public function index(): Response
    {
        try {
            $paises = ApiHelper::getAsUser('/pais')->json();
        } catch (\Exception $e) {
            $paises = [];
        }
        return Inertia::render('Parametros/Pais/Index', [
            'paises' => is_array($paises) ? $paises : [],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(['nombre' => 'required|string|max:100']);
        ApiHelper::createAsUser('/pais', $request->all());
        return redirect()->route('parametros.pais.index')->with('flash', ['type' => 'success', 'message' => 'País creado exitosamente.']);
    }

    public function update(Request $request, string $id)
    {
        $request->validate(['nombre' => 'required|string|max:100']);
        ApiHelper::updateAsUser('/pais', $id, $request->all());
        return redirect()->route('parametros.pais.index')->with('flash', ['type' => 'success', 'message' => 'País actualizado exitosamente.']);
    }

    public function destroy(string $id)
    {
        ApiHelper::deleteAsUser('/pais', $id);
        return redirect()->route('parametros.pais.index')->with('flash', ['type' => 'success', 'message' => 'País eliminado exitosamente.']);
    }
}

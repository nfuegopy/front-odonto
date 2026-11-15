<?php

namespace App\Http\Controllers\Negocio;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AsignacionContableController extends Controller
{
    public function index(): Response
    {
        try {
            $resAsig   = ApiHelper::getAsUser('/negocio/asignaciones-contables?limit=100')->json();
            $asignaciones = is_array($resAsig['data'] ?? null) ? $resAsig['data'] : (is_array($resAsig) ? $resAsig : []);
        } catch (\Exception $e) { $asignaciones = []; }

        try {
            $resUsuarios = ApiHelper::getAsUser('/usuarios?limit=100')->json();
            $usuarios    = is_array($resUsuarios['data'] ?? null) ? $resUsuarios['data'] : [];
        } catch (\Exception $e) { $usuarios = []; }

        try {
            $resContrib    = ApiHelper::getAsUser('/negocio/contribuyentes?limit=100')->json();
            $contribuyentes = is_array($resContrib['data'] ?? null) ? $resContrib['data'] : [];
        } catch (\Exception $e) { $contribuyentes = []; }

        return Inertia::render('Negocio/AsignacionContable/Index', [
            'asignaciones'   => $asignaciones,
            'usuarios'       => $usuarios,
            'contribuyentes' => $contribuyentes,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'usuario_id'      => 'required|integer',
            'contribuyente_id'=> 'required|integer',
        ]);

        try {
            ApiHelper::createAsUser('/negocio/asignaciones-contables', $request->all());
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $msg = $e->response->json()['message'] ?? 'Error al crear la asignación.';
            if ($e->response->status() === 409) {
                $msg = 'Esa asignación ya existe.';
            }
            return back()->withErrors(['api_error' => $msg]);
        }

        return redirect()->route('negocio.asignaciones-contables.index')
            ->with('flash', ['type' => 'success', 'message' => 'Asignación creada correctamente.']);
    }

    public function destroy(string $id)
    {
        try {
            ApiHelper::deleteAsUser('/negocio/asignaciones-contables', $id);
        } catch (\Exception $e) {
            return back()->withErrors(['api_error' => 'No se pudo eliminar la asignación.']);
        }

        return redirect()->route('negocio.asignaciones-contables.index')
            ->with('flash', ['type' => 'success', 'message' => 'Asignación eliminada.']);
    }
}

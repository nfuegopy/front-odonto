<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class UsuarioController extends Controller
{
    public function index(): Response
    {
        try {
            $usuarios     = ApiHelper::getAsUser('/usuarios?limit=100')->json();
            $roles        = ApiHelper::getAsUser('/roles')->json();
            $tiposDoc     = ApiHelper::getAsUser('/tipos-documento')->json();
        } catch (\Exception $e) {
            $usuarios = ['data' => []]; $roles = []; $tiposDoc = [];
        }

        $listaUsuarios = is_array($usuarios['data'] ?? null) ? $usuarios['data'] : (is_array($usuarios) ? $usuarios : []);

        return Inertia::render('Admin/Usuario/Index', [
            'usuarios'       => $listaUsuarios,
            'roles'          => is_array($roles) ? $roles : [],
            'tiposDocumento' => is_array($tiposDoc) ? $tiposDoc : [],
        ]);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'email'                                    => 'required|email',
            'password'                                 => 'required|string|min:8',
            'rol_id'                                   => 'required|integer',
            'persona'                                  => 'required|array',
            'persona.nombre'                           => 'required|string',
            'persona.apellido'                         => 'required|string',
            'persona.telefono'                         => 'nullable|string',
            'persona.documentos'                       => 'required|array|min:1',
            'persona.documentos.*.tipo_documento_id'   => 'required|integer',
            'persona.documentos.*.numero'              => 'required|string',
        ]);

        Log::info('Creando usuario:', $validatedData);

        try {
            ApiHelper::createAsUser('/usuarios', $validatedData);
            return redirect()->route('admin.usuario.index')->with('flash', ['type' => 'success', 'message' => 'Usuario creado exitosamente.']);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $errorData = $e->response->json();
            Log::error('Error al crear usuario:', ['error' => $errorData, 'payload' => $validatedData]);
            return back()->withErrors(['api_error' => 'Error de la API: ' . ($errorData['message'] ?? 'Error desconocido.')]);
        }
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'email'    => 'sometimes|required|email',
            'password' => 'nullable|string|min:8',
            'rol_id'   => 'sometimes|required|integer',
        ]);
        $data = $request->except('password');
        if ($request->filled('password')) {
            $data['password'] = $request->input('password');
        }
        ApiHelper::updateAsUser('/usuarios', $id, $data);
        return redirect()->route('admin.usuario.index')->with('flash', ['type' => 'success', 'message' => 'Usuario actualizado exitosamente.']);
    }

    public function destroy(string $id)
    {
        ApiHelper::deleteAsUser('/usuarios', $id);
        return redirect()->route('admin.usuario.index')->with('flash', ['type' => 'success', 'message' => 'Usuario eliminado exitosamente.']);
    }
}

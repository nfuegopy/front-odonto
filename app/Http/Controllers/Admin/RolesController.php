<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RolesController extends Controller
{
    public function index(): Response
    {
        try {
            $roles = ApiHelper::getAsUser('/roles')->json();
        } catch (\Exception $e) {
            $roles = [];
        }
        return Inertia::render('Admin/Roles/Index', ['roles' => is_array($roles) ? $roles : []]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'      => 'required|string|max:50',
            'descripcion' => 'nullable|string',
        ]);
        try {
            ApiHelper::createAsUser('/roles', $request->all());
        } catch (\Exception $e) {
            return back()->withErrors(['api_error' => 'No se pudo crear el rol.']);
        }
        return redirect()->route('admin.roles.index')->with('success', 'Rol creado exitosamente.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nombre'      => 'required|string|max:50',
            'descripcion' => 'nullable|string',
        ]);
        try {
            ApiHelper::updateAsUser('/roles', $id, $request->all());
        } catch (\Exception $e) {
            return back()->withErrors(['api_error' => 'No se pudo actualizar el rol.']);
        }
        return redirect()->route('admin.roles.index')->with('success', 'Rol actualizado exitosamente.');
    }

    public function destroy($id)
    {
        try {
            ApiHelper::deleteAsUser('/roles', $id);
        } catch (\Exception $e) {
            return back()->withErrors(['api_error' => 'No se pudo eliminar el rol.']);
        }
        return redirect()->route('admin.roles.index')->with('success', 'Rol eliminado exitosamente.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MenuRolesController extends Controller
{
    public function index(): Response
    {
        try {
            $menuroles = ApiHelper::getAsUser('/menu-rol')->json();
            $menus     = ApiHelper::getAsUser('/menu')->json();
            $roles     = ApiHelper::getAsUser('/roles')->json();
        } catch (\Exception $e) {
            $menuroles = []; $menus = []; $roles = [];
        }
        return Inertia::render('Admin/MenuRoles/Index', [
            'menuroles' => is_array($menuroles) ? $menuroles : [],
            'menus'     => is_array($menus) ? $menus : [],
            'roles'     => is_array($roles) ? $roles : [],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'menu_id'          => 'required|integer',
            'rol_id'           => 'required|integer',
            'permitir_listar'  => 'boolean',
            'permitir_guardar' => 'boolean',
            'permitir_editar'  => 'boolean',
            'permitir_eliminar'=> 'boolean',
        ]);
        ApiHelper::createAsUser('/menu-rol', $request->all());
        return redirect()->route('admin.menuroles.index')->with('flash', ['type' => 'success', 'message' => 'Permiso asignado exitosamente.']);
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'permitir_listar'  => 'boolean',
            'permitir_guardar' => 'boolean',
            'permitir_editar'  => 'boolean',
            'permitir_eliminar'=> 'boolean',
        ]);
        ApiHelper::updateAsUser('/menu-rol', $id, $request->all());
        return redirect()->route('admin.menuroles.index')->with('flash', ['type' => 'success', 'message' => 'Permiso actualizado exitosamente.']);
    }

    public function destroy(string $id)
    {
        ApiHelper::deleteAsUser('/menu-rol', $id);
        return redirect()->route('admin.menuroles.index')->with('flash', ['type' => 'success', 'message' => 'Permiso eliminado exitosamente.']);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MenuController extends Controller
{
    public function index(): Response
    {
        try {
            $menus      = ApiHelper::getAsUser('/menu')->json();
            $grupoMenus = ApiHelper::getAsUser('/grupo-menu')->json();
        } catch (\Exception $e) {
            $menus = []; $grupoMenus = [];
        }
        return Inertia::render('Admin/Menu/Index', [
            'menus'      => is_array($menus) ? $menus : [],
            'grupoMenus' => is_array($grupoMenus) ? $grupoMenus : [],
            'flash'      => session('flash'),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'       => 'required|string|max:100',
            'url'          => 'required|string|max:100',
            'icono'        => 'nullable|string|max:50',
            'grupo_menu_id'=> 'required|integer',
        ]);
        $response = ApiHelper::createAsUser('/menu', $request->all());
        if ($response->successful()) {
            return redirect()->route('admin.menu.index')->with('flash', ['type' => 'success', 'message' => 'Menú creado exitosamente.']);
        }
        return back()->with('flash', ['type' => 'error', 'message' => $response->json('message') ?? 'Error al crear el menú.']);
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'nombre'       => 'required|string|max:100',
            'url'          => 'required|string|max:100',
            'icono'        => 'nullable|string|max:50',
            'grupo_menu_id'=> 'required|integer',
        ]);
        $response = ApiHelper::updateAsUser('/menu', $id, $request->all());
        if ($response->successful()) {
            return redirect()->route('admin.menu.index')->with('flash', ['type' => 'success', 'message' => 'Menú actualizado exitosamente.']);
        }
        return back()->with('flash', ['type' => 'error', 'message' => $response->json('message') ?? 'Error al actualizar el menú.']);
    }

    public function destroy(string $id)
    {
        $response = ApiHelper::deleteAsUser('/menu', $id);
        if ($response->successful()) {
            return redirect()->route('admin.menu.index')->with('flash', ['type' => 'success', 'message' => 'Menú eliminado exitosamente.']);
        }
        return back()->with('flash', ['type' => 'error', 'message' => 'Error al eliminar el menú.']);
    }
}

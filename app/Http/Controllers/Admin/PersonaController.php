<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Clinica\Concerns\TraduceErroresApi;
use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use App\Rules\NombrePersona;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PersonaController extends Controller
{
    use TraduceErroresApi;

    public function index(): Response
    {
        $error = null;
        try {
            $resPersonas = ApiHelper::getAsUser('/personas?limit=100')->json();
            $resTiposDoc = ApiHelper::getAsUser('/tipos-documento')->json();
        } catch (\Exception $e) {
            $resPersonas = ['data' => []];
            $resTiposDoc = [];
            $error = 'No se pudieron cargar las personas. Recargá la página para intentar de nuevo.';
        }

        $personas = is_array($resPersonas['data'] ?? null) ? $resPersonas['data'] : (is_array($resPersonas) ? $resPersonas : []);
        $tiposDoc = is_array($resTiposDoc) ? $resTiposDoc : [];

        return Inertia::render('Admin/Persona/Index', [
            'personas' => $personas,
            'tiposDocumento' => $tiposDoc,
            'error' => $error,
        ]);
    }

    /** Motivo para el usuario: nunca textos técnicos ni listas en inglés de la API. */
    private function mensajeError(RequestException|ConnectionException $e): string
    {
        if ($e instanceof ConnectionException) {
            return self::ESCRITURA_SIN_CONFIRMAR;
        }
        $mensaje = $e->response->json('message');

        return match (true) {
            in_array($e->response->status(), [400, 409, 422], true) && is_string($mensaje) => $mensaje,
            $e->response->status() === 400 => 'Revisá los datos ingresados.',
            $e->response->status() === 403 => 'No tenés permiso para gestionar personas.',
            $e->response->status() === 404 => 'La persona ya no existe.',
            default => 'El servicio no está disponible. Intentá nuevamente en unos minutos.',
        };
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100', new NombrePersona],
            'apellido' => ['required', 'string', 'max:100', new NombrePersona],
            'telefono' => 'nullable|string|max:20',
            'direccion' => 'nullable|string|max:255',
            'ciudad_id' => 'nullable|integer|required_with:departamento_id',
            'departamento_id' => 'nullable|integer|required_with:ciudad_id',
            'documentos' => 'required|array|min:1',
            'documentos.*.tipo_documento_id' => 'required|integer',
            'documentos.*.numero' => 'required|string|max:50',
            'documentos.*.fecha_vencimiento' => 'nullable|date',
        ]);

        try {
            ApiHelper::createAsUser('/personas', $validated);
        } catch (RequestException|ConnectionException $e) {
            return back()->withErrors(['api_error' => $this->mensajeError($e)]);
        }

        return redirect()->route('admin.persona.index')
            ->with('flash', ['type' => 'success', 'message' => 'Persona creada exitosamente.']);
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:100', new NombrePersona],
            'apellido' => ['sometimes', 'required', 'string', 'max:100', new NombrePersona],
            'telefono' => 'nullable|string|max:20',
            'direccion' => 'nullable|string|max:255',
            'ciudad_id' => 'nullable|integer|required_with:departamento_id',
            'departamento_id' => 'nullable|integer|required_with:ciudad_id',
        ]);

        try {
            ApiHelper::updateAsUser('/personas', $id, $validated);
        } catch (RequestException|ConnectionException $e) {
            return back()->withErrors(['api_error' => $this->mensajeError($e)]);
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

<?php

namespace App\Http\Controllers\Clinica;

use App\Http\Controllers\Clinica\Concerns\TraduceErroresApi;
use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use App\Http\Helpers\ClinicContext;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Periodontograma: módulo independiente del Odontograma (permisos clinic.periodontogram.*).
 * La API es la autoridad de autoría, estados, reglas y versión; aquí se valida la forma, se
 * traducen errores y se pasan fechas a hora de Paraguay. Un valor vacío es "no registrado"
 * y nunca se convierte en 0.
 */
class PeriodontogramaController extends Controller
{
    use TraduceErroresApi;

    public const SITIOS = ['MV', 'V', 'DV', 'ML', 'L', 'DL'];

    private const HALLAZGOS = ['sangrado', 'placa', 'supuracion'];

    private const FURCAS = ['furca_v', 'furca_l', 'furca_m', 'furca_d'];

    /** Historial de evaluaciones del paciente. */
    public function historial(Request $request, int $paciente): Response
    {
        $props = [
            'paciente' => null,
            'evaluaciones' => [],
            'esProfesional' => false,
            'consultaId' => filter_var($request->query('consulta'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null,
            'puedeEscribir' => ClinicContext::can('clinic.periodontogram.write'),
            'error' => null,
        ];
        try {
            $r = ApiHelper::getAsUser("clinic/patients/{$paciente}/periodontograms")->json();
            $props['evaluaciones'] = array_map([self::class, 'local'], $r['evaluaciones'] ?? []);
            $props['esProfesional'] = is_array($r['profesional_propio'] ?? null);
            $props['paciente'] = OdontogramaController::paciente($paciente);
            $status = 200;
        } catch (RequestException|ConnectionException $e) {
            [$props['error'], $status] = $this->estadoError($e);
        }

        return $this->pagina($request, 'Historial', $props, $status);
    }

    public function crear(Request $request, int $paciente): RedirectResponse
    {
        $d = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d'],
            'hora' => ['required', 'date_format:H:i'],
            'consulta_id' => ['nullable', 'integer', 'min:1'],
        ]);
        try {
            $r = ApiHelper::createAsUser("clinic/patients/{$paciente}/periodontograms", array_filter([
                'evaluado_at' => AgendaController::instante($d['fecha'], $d['hora']),
                'consulta_id' => isset($d['consulta_id']) ? (int) $d['consulta_id'] : null,
            ]))->json();
        } catch (RequestException|ConnectionException $e) {
            throw $this->erroresFormulario($e);
        }

        return redirect()->route('clinica.periodontograma.evaluacion', (int) $r['id'])
            ->with('success', 'Evaluación creada en borrador.');
    }

    public function evaluacion(Request $request, int $evaluacion): Response
    {
        $props = ['paciente' => null, 'evaluacion' => null, 'puedeEscribir' => ClinicContext::can('clinic.periodontogram.write'), 'error' => null];
        try {
            $props['evaluacion'] = $this->obtener($evaluacion);
            $props['paciente'] = OdontogramaController::paciente((int) $props['evaluacion']['paciente_id']);
            $status = 200;
        } catch (RequestException|ConnectionException $e) {
            [$props['error'], $status] = $this->estadoError($e);
        }

        return $this->pagina($request, 'Evaluacion', $props, $status);
    }

    /** Dos evaluaciones del MISMO paciente; siempre de la más antigua a la más nueva. */
    public function comparar(Request $request, int $paciente): Response
    {
        $ids = $request->validate([
            'a' => ['required', 'integer', 'min:1', 'different:b'],
            'b' => ['required', 'integer', 'min:1'],
        ]);
        $props = ['paciente' => null, 'anterior' => null, 'posterior' => null, 'error' => null];
        try {
            $dos = [$this->obtener((int) $ids['a']), $this->obtener((int) $ids['b'])];
            if (array_filter($dos, fn ($e) => (int) $e['paciente_id'] !== $paciente)) {
                return $this->pagina($request, 'Comparar', ['error' => 'not_found'] + $props, 404);
            }
            usort($dos, fn ($x, $y) => [$x['evaluado_at'], $x['id']] <=> [$y['evaluado_at'], $y['id']]);
            [$props['anterior'], $props['posterior']] = $dos;
            $props['paciente'] = OdontogramaController::paciente($paciente);
            $status = 200;
        } catch (RequestException|ConnectionException $e) {
            [$props['error'], $status] = $this->estadoError($e);
        }

        return $this->pagina($request, 'Comparar', $props, $status);
    }

    public function guardar(Request $request, int $evaluacion): RedirectResponse
    {
        $grado = ['nullable', 'integer', 'between:0,3'];
        $d = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'hora' => ['required', 'date_format:H:i'],
            'observaciones' => ['nullable', 'string', 'max:4000'],
            'piezas' => ['present', 'array', 'max:32'],
            'piezas.*.pieza' => ['required', 'integer', 'between:11,48', 'distinct'],
            'piezas.*.estado' => ['required', 'in:presente,ausente,implante'],
            'piezas.*.movilidad' => $grado,
            'piezas.*.furca_v' => $grado,
            'piezas.*.furca_l' => $grado,
            'piezas.*.furca_m' => $grado,
            'piezas.*.furca_d' => $grado,
            'piezas.*.nota' => ['nullable', 'string', 'max:300'],
            'piezas.*.sitios' => ['present', 'array', 'max:6'],
            'piezas.*.sitios.*.sitio' => ['required', 'in:'.implode(',', self::SITIOS)],
            'piezas.*.sitios.*.sondaje' => ['nullable', 'integer', 'between:0,20'],
            'piezas.*.sitios.*.recesion' => ['nullable', 'integer', 'between:-10,20'],
            'piezas.*.sitios.*.sangrado' => ['nullable', 'boolean'],
            'piezas.*.sitios.*.placa' => ['nullable', 'boolean'],
            'piezas.*.sitios.*.supuracion' => ['nullable', 'boolean'],
        ], [
            'piezas.*.sitios.*.sondaje.*' => 'La profundidad de sondaje debe ser un número entero de 0 a 20 mm.',
            'piezas.*.sitios.*.recesion.*' => 'La recesión debe ser un número entero de -10 a 20 mm.',
            'piezas.*.nota.max' => 'La nota de la pieza admite hasta 300 caracteres.',
        ]);
        $entero = fn (array $de, string $k) => isset($de[$k]) ? (int) $de[$k] : null;
        $piezas = array_map(fn ($p) => [
            'pieza' => (int) $p['pieza'],
            'estado' => $p['estado'],
            'movilidad' => $entero($p, 'movilidad'),
            ...array_combine(self::FURCAS, array_map(fn ($f) => $entero($p, $f), self::FURCAS)),
            'nota' => OdontogramaController::texto($p['nota'] ?? null),
            'sitios' => array_map(fn ($s) => [
                'sitio' => $s['sitio'],
                'sondaje' => $entero($s, 'sondaje'),
                'recesion' => $entero($s, 'recesion'),
                ...array_combine(self::HALLAZGOS, array_map(fn ($h) => isset($s[$h]) ? (bool) $s[$h] : null, self::HALLAZGOS)),
            ], array_values($p['sitios'])),
        ], array_values($d['piezas']));

        return $this->accion(fn () => ApiHelper::putAsUser("clinic/periodontograms/{$evaluacion}", [
            'version' => (int) $d['version'],
            'evaluado_at' => AgendaController::instante($d['fecha'], $d['hora']),
            'observaciones' => OdontogramaController::texto($d['observaciones'] ?? null),
            'piezas' => $piezas,
        ]), 'Borrador guardado.');
    }

    public function finalizar(Request $request, int $evaluacion): RedirectResponse
    {
        $d = $request->validate(['version' => ['required', 'integer', 'min:1']]);

        return $this->accion(
            fn () => ApiHelper::createAsUser("clinic/periodontograms/{$evaluacion}/finalize", ['version' => (int) $d['version']]),
            'Evaluación finalizada. Ya no se puede modificar.'
        );
    }

    public function anular(Request $request, int $evaluacion): RedirectResponse
    {
        $d = $request->validate(['motivo' => ['required', 'string', 'max:300']]);

        return $this->accion(
            fn () => ApiHelper::createAsUser("clinic/periodontograms/{$evaluacion}/void", ['motivo' => trim($d['motivo'])]),
            'Evaluación anulada. Queda en el historial con el motivo.'
        );
    }

    /** Documento A4 para imprimir o guardar como PDF desde el navegador. */
    public function imprimir(int $evaluacion): Response
    {
        try {
            $e = $this->obtener($evaluacion);
            $paciente = ApiHelper::getAsUser("clinic/patients/{$e['paciente_id']}")->json();
        } catch (RequestException|ConnectionException $ex) {
            [, $status] = $this->estadoError($ex);
            abort($status);
        }

        return response()->view('periodontograma', [
            'membrete' => ['clinica' => ClinicContext::current()['clinic_name'], 'logo' => null],
            'paciente' => $paciente['persona'] ?? $paciente,
            'ficha' => $paciente['numero_ficha'] ?? $e['paciente_id'],
            'e' => $e,
            'piezas' => array_column($e['piezas'], null, 'pieza'),
        ])->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'same-origin');
    }

    // ------------------------------------------------------------------ internos

    private function obtener(int $id): array
    {
        return self::local(ApiHelper::getAsUser("clinic/periodontograms/{$id}")->json());
    }

    private static function local(array $e): array
    {
        foreach (['evaluado', 'finalizado', 'anulado'] as $k) {
            $e[$k] = OdontogramaController::fecha($e["{$k}_at"] ?? null);
        }

        return $e;
    }

    private function pagina(Request $request, string $vista, array $props, int $status): Response
    {
        return Inertia::render("Clinica/Periodontograma/{$vista}", $props)->toResponse($request)
            ->setStatusCode($status)->header('Cache-Control', 'no-store, private');
    }

    private function accion(callable $call, string $ok): RedirectResponse
    {
        try {
            $call();
        } catch (RequestException|ConnectionException $e) {
            throw $this->erroresFormulario($e);
        }

        return back()->with('success', $ok);
    }
}

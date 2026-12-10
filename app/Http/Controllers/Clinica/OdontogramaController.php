<?php

namespace App\Http\Controllers\Clinica;

use App\Http\Controllers\Clinica\Concerns\TraduceErroresApi;
use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use App\Http\Helpers\ClinicContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * V5 — Odontograma (dato clínico N5). La API exige clinic.records.* y es la autoridad de
 * FDI, superficies, autoría y concurrencia; aquí se valida la forma, se traducen errores
 * y se pasan fechas a hora de Paraguay. Nada clínico se guarda en la sesión.
 */
class OdontogramaController extends Controller
{
    use TraduceErroresApi;

    public const SUPERFICIES = ['O', 'M', 'D', 'V', 'L'];

    public const DENTICIONES = ['permanente', 'temporal', 'mixta'];

    public function show(Request $request, int $paciente): Response
    {
        $consulta = filter_var($request->query('consulta'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $props = [
            'paciente' => null,
            'odontograma' => null,
            'consultaId' => $consulta,
            'puedeEscribir' => ClinicContext::can('clinic.records.write'),
            'error' => null,
        ];
        try {
            $o = ApiHelper::getAsUser("clinic/patients/{$paciente}/odontogram")->json();
            $props['odontograma'] = self::local(is_array($o) ? $o : []);
            $props['paciente'] = self::paciente($paciente);
            $status = 200;
        } catch (RequestException|ConnectionException $e) {
            [$props['error'], $status] = $this->estadoError($e);
        }

        return Inertia::render('Clinica/Pacientes/Odontograma', $props)->toResponse($request)
            ->setStatusCode($status)->header('Cache-Control', 'no-store, private');
    }

    public function denticion(Request $request, int $paciente): RedirectResponse
    {
        $d = $request->validate(['denticion' => ['required', 'in:'.implode(',', self::DENTICIONES)]]);

        return $this->accion(fn () => ApiHelper::putAsUser("clinic/patients/{$paciente}/odontogram/dentition", ['denticion' => $d['denticion']]), 'Dentición actualizada.');
    }

    public function hallazgo(Request $request, int $paciente): RedirectResponse
    {
        $d = $request->validate([
            'pieza' => ['required', 'integer', 'between:11,85'],
            'superficie' => ['nullable', 'in:'.implode(',', self::SUPERFICIES)],
            'finding_code' => ['required', 'string', 'regex:/^[a-z0-9_]{1,40}$/'],
            'nota' => ['nullable', 'string', 'max:500'],
            'consulta_id' => ['nullable', 'integer', 'min:1'],
        ]);

        return $this->accion(fn () => ApiHelper::createAsUser("clinic/patients/{$paciente}/odontogram/findings", array_filter([
            'pieza' => (int) $d['pieza'],
            'superficie' => $d['superficie'] ?? null,
            'finding_code' => $d['finding_code'],
            'nota' => self::texto($d['nota'] ?? null),
            'consulta_id' => isset($d['consulta_id']) ? (int) $d['consulta_id'] : null,
        ], fn ($v) => $v !== null)), 'Hallazgo registrado en el odontograma.');
    }

    public function corregir(Request $request, int $registro): RedirectResponse
    {
        $d = $request->validate(['motivo' => ['required', 'string', 'max:300']]);

        return $this->accion(fn () => ApiHelper::createAsUser("clinic/odontogram/findings/{$registro}/correct", ['motivo' => trim($d['motivo'])]), 'Registro corregido. Queda en el historial con el motivo.');
    }

    /** Datos mínimos de cabecera (requiere clinic.patients.read; si falta, solo el id). */
    public static function paciente(int $id): array
    {
        try {
            $p = ApiHelper::getAsUser("clinic/patients/{$id}")->json();

            return [
                'id' => $id,
                'nombre' => (string) ($p['persona']['nombre'] ?? $p['nombre'] ?? ''),
                'apellido' => (string) ($p['persona']['apellido'] ?? $p['apellido'] ?? ''),
                'numero_ficha' => $p['numero_ficha'] ?? null,
                'status' => (string) ($p['status'] ?? 'active'),
            ];
        } catch (RequestException|ConnectionException) {
            return ['id' => $id, 'nombre' => '', 'apellido' => '', 'numero_ficha' => null, 'status' => 'active'];
        }
    }

    public static function texto(?string $v): ?string
    {
        $v = $v === null ? null : trim($v);

        return $v === '' ? null : $v;
    }

    public static function fecha(?string $iso): ?array
    {
        if (! $iso) {
            return null;
        }
        $d = CarbonImmutable::parse($iso)->setTimezone(AgendaController::TZ);

        return ['fecha' => $d->toDateString(), 'hora' => $d->format('H:i')];
    }

    private static function local(array $o): array
    {
        $o['registros'] = array_values(array_map(function ($r) {
            $r['registrado'] = self::fecha($r['registrado_at'] ?? null);
            $r['cerrado'] = self::fecha($r['cerrado_at'] ?? null);

            return $r;
        }, is_array($o['registros'] ?? null) ? $o['registros'] : []));

        return $o;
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

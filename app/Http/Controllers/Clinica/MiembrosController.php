<?php

namespace App\Http\Controllers\Clinica;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * V1-7 — Equipo de la clínica elegida (GET /clinic/members, permiso clinic.members.read).
 * La API decide: 403 → "sin permiso"; la clínica sale del contexto, nunca de la URL.
 */
class MiembrosController extends Controller
{
    public function index(Request $request): Response
    {
        try {
            $data = ApiHelper::getAsUser('clinic/members')->json();
            $miembros = array_values(array_map(fn ($m) => [
                'membership_id' => (int) ($m['membership_id'] ?? 0),
                'nombre' => trim(($m['user']['nombre'] ?? '').' '.($m['user']['apellido'] ?? '')),
                'email' => (string) ($m['user']['email'] ?? ''),
                'status' => (string) ($m['status'] ?? ''),
                'roles' => array_values(array_map(
                    fn ($r) => ['code' => (string) ($r['code'] ?? ''), 'name' => (string) ($r['name'] ?? ''), 'status' => (string) ($r['status'] ?? '')],
                    is_array($m['roles'] ?? null) ? $m['roles'] : [],
                )),
            ], is_array($data) ? $data : []));
            $error = null;
            $status = 200;
        } catch (RequestException|ConnectionException $e) {
            $code = $e instanceof RequestException ? $e->response?->status() : null;
            $miembros = [];
            [$error, $status] = match (true) {
                $code === 401 => ['session', 401],
                $code === 403 => ['forbidden', 403],
                default => ['unavailable', 503],
            };
        }

        return Inertia::render('Clinica/Miembros', [
            'miembros' => $miembros,
            'error' => $error,
        ])->toResponse($request)->setStatusCode($status);
    }
}

<?php

namespace App\Http\Controllers\Clinica\Concerns;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Validation\ValidationException;

/**
 * V2/V3 — Traducción de respuestas de la API clínica a estados de pantalla.
 * La API es la autoridad: 403 sin permiso, 404 recurso ajeno/inexistente,
 * 409 duplicado o superposición, 422 regla de negocio, 503 módulo sin migrar.
 */
trait TraduceErroresApi
{
    /** 403 cuyo motivo la API explica al usuario (autoría, alcance, vínculo profesional). */
    private const MOTIVOS_403 = [
        'CONSULTATION_NOT_AUTHOR', 'RECORDS_NO_PROFESSIONAL_LINK',
        'APPOINTMENT_SCOPE_DENIED', 'APPOINTMENT_NO_PROFESSIONAL_LINK',
        'FINDING_NOT_AUTHOR', 'PLAN_NOT_RESPONSIBLE', 'PERIO_NOT_AUTHOR',
    ];

    /**
     * C1 — Escritura sin respuesta (timeout o corte de red): la API pudo haberla registrado.
     * No se reintenta y no se invita a "intentar nuevamente" a ciegas (evita duplicados).
     */
    public const ESCRITURA_SIN_CONFIRMAR = 'El servidor no confirmó la operación a tiempo. Verificá si quedó registrada antes de volver a intentarlo.';

    /** 401 en una escritura: los tokens ya se renovaron, pero la escritura no se repite sola. */
    public const SESION_RENOVADA = 'La sesión se renovó y la operación no se guardó. Volvé a intentarlo.';

    /** @return array{0: string, 1: int} */
    protected function estadoError(RequestException|ConnectionException $e): array
    {
        $status = $e instanceof RequestException ? $e->response?->status() : null;
        $code = $e instanceof RequestException ? $e->response?->json('code') : null;

        return match (true) {
            $status === 401 => ['session', 401],
            $status === 403 => ['forbidden', 403],
            $status === 404 => ['not_found', 404],
            $status === 503 && $code === 'CLINIC_MODULE_UNAVAILABLE' => ['module_unavailable', 503],
            default => ['unavailable', 503],
        };
    }

    /**
     * Error de una operación de escritura → errores de formulario. 400/409/422 traen un
     * mensaje para el usuario; el resto se informa de forma genérica. Nunca se muestra
     * el detalle técnico de la API.
     */
    protected function erroresFormulario(RequestException|ConnectionException $e, string $campo = 'general'): ValidationException
    {
        $status = $e instanceof RequestException ? $e->response?->status() : null;
        $body = $e instanceof RequestException ? $e->response?->json() : null;
        $mensaje = match (true) {
            $e instanceof ConnectionException => self::ESCRITURA_SIN_CONFIRMAR,
            in_array($status, [409, 422], true) && is_string($body['message'] ?? null) => $body['message'],
            $status === 401 => self::SESION_RENOVADA,
            $status === 400 => 'Revisá los datos ingresados.',
            $status === 403 && in_array($body['code'] ?? null, self::MOTIVOS_403, true) && is_string($body['message'] ?? null) => $body['message'],
            $status === 403 => 'Tu rol en esta clínica no permite esta acción.',
            $status === 404 => 'El registro ya no existe en esta clínica.',
            $status === 503 && ($body['code'] ?? null) === 'CLINIC_MODULE_UNAVAILABLE' => 'Este módulo todavía no está habilitado en el servidor.',
            default => 'El servicio no está disponible. Intentá nuevamente en unos minutos.',
        };

        return ValidationException::withMessages([$campo => $mensaje]);
    }
}

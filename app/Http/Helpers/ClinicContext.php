<?php

namespace App\Http\Helpers;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;

/**
 * V1-7 (B3) — Clínica elegida por el usuario, guardada SOLO en la sesión del servidor.
 *
 * - Es una selección, no una autorización: la API la revalida en cada petición
 *   (ClinicContextGuard). Aquí solo se guarda lo que la API confirmó en
 *   GET /clinic/context, y se reconfirma al navegar (EnsureClinicContext).
 * - ApiHelper agrega `X-Clinic-Id` a las llamadas del usuario cuando hay selección.
 * - Nunca se toma la clínica, los roles ni los permisos del navegador.
 * - C2 (rendimiento QA): la confirmación de la API se reutiliza hasta
 *   REVALIDATE_AFTER_SECONDS. Es solo para la interfaz: la API relee membresía, roles y
 *   permisos en CADA llamada. Un 403 de acceso a la clínica en cualquier llamada borra
 *   la selección al instante (revokeFromApi) y uno de permiso fuerza revalidación.
 */
class ClinicContext
{
    public const KEY = 'clinic_context';

    public const MEMBERSHIPS_KEY = 'user_from_api.memberships';

    /** Respuestas de la API que significan "sin acceso a esa clínica". */
    public const DENIED = 'denied';

    /** Momento (epoch, servidor) de la última confirmación de la API. Nunca viaja al navegador. */
    public const VALIDATED_AT = 'validated_at';

    /** Ventana máxima sin revalidar contra GET /clinic/context. */
    public const REVALIDATE_AFTER_SECONDS = 60;

    /** Códigos 403 de la API que significan que la membresía ya no da acceso a la clínica. */
    public const ACCESS_LOST_CODES = ['CLINIC_ACCESS_DENIED', 'CLINIC_CONTEXT_REQUIRED'];

    public const PERMISSION_DENIED_CODE = 'CLINIC_PERMISSION_DENIED';

    /** Atributo de la SOLICITUD: la API negó el acceso a la clínica elegida durante esta solicitud. */
    public const REVOKED_ATTRIBUTE = 'clinic_context_revoked';

    /** @return array{clinic_id:int, clinic_name:string, membership_id:int, roles:list<string>, permissions:list<string>}|null */
    public static function current(): ?array
    {
        $ctx = session(self::KEY);

        return is_array($ctx) && is_int($ctx['clinic_id'] ?? null) ? $ctx : null;
    }

    public static function id(): ?int
    {
        return self::current()['clinic_id'] ?? null;
    }

    public static function can(string $permission): bool
    {
        return in_array($permission, self::current()['permissions'] ?? [], true);
    }

    public static function forget(): void
    {
        session()->forget(self::KEY);
    }

    /**
     * true si la API confirmó la clínica elegida hace menos de REVALIDATE_AFTER_SECONDS.
     * Sin marca (sesiones anteriores a C2) o con una marca futura: false → se revalida.
     */
    public static function isFresh(): bool
    {
        $at = self::current()[self::VALIDATED_AT] ?? null;
        $now = now()->getTimestamp();

        return is_int($at) && $at <= $now && ($now - $at) < self::REVALIDATE_AFTER_SECONDS;
    }

    /** Fuerza revalidar en la próxima solicitud (p. ej. tras un 403 por permiso). */
    public static function markStale(): void
    {
        if (self::current() !== null) {
            session()->put(self::KEY.'.'.self::VALIDATED_AT, 0);
        }
    }

    /**
     * Reacción a un 403 de la API para la clínica $clinicId (la del encabezado X-Clinic-Id).
     * Solo afecta a la selección actual: elegir OTRA clínica sin acceso no borra nada.
     */
    public static function handleForbidden(?int $clinicId, ?string $code): void
    {
        if ($clinicId === null || $clinicId !== self::id()) {
            return;
        }
        if (in_array($code, self::ACCESS_LOST_CODES, true)) {
            self::forget();
            request()->attributes->set(self::REVOKED_ATTRIBUTE, true);
        } elseif ($code === self::PERMISSION_DENIED_CODE) {
            self::markStale();
        }
    }

    public static function wasRevoked(Request $request): bool
    {
        return $request->attributes->get(self::REVOKED_ATTRIBUTE) === true;
    }

    public static function clearRevoked(Request $request): void
    {
        $request->attributes->remove(self::REVOKED_ATTRIBUTE);
    }

    /**
     * Membresías activas informadas por la API (login o selector), normalizadas.
     *
     * @return list<array{clinic_id:int, clinic_name:string, roles:list<array{code:string,name:string}>}>
     */
    public static function memberships(): array
    {
        $raw = session(self::MEMBERSHIPS_KEY);

        return is_array($raw) ? $raw : [];
    }

    /**
     * Normaliza la lista de GET /auth/memberships (o `memberships` de /auth/me).
     * Devuelve null si la estructura no es la esperada (el llamador decide, restrictivo).
     *
     * @return list<array{clinic_id:int, clinic_name:string, roles:list<array{code:string,name:string}>}>|null
     */
    public static function normalizeMemberships(mixed $raw): ?array
    {
        if (! is_array($raw) || ! array_is_list($raw)) {
            return null;
        }

        $out = [];
        foreach ($raw as $m) {
            $id = $m['clinic']['id'] ?? null;
            $name = $m['clinic']['name'] ?? null;
            $roles = $m['roles'] ?? null;
            if (! is_int($id) || $id < 1 || ! is_string($name) || ! is_array($roles)) {
                return null;
            }
            $out[] = [
                'clinic_id' => $id,
                'clinic_name' => $name,
                'roles' => array_values(array_filter(array_map(
                    fn ($r) => is_array($r) && is_string($r['code'] ?? null)
                        ? ['code' => $r['code'], 'name' => is_string($r['name'] ?? null) ? $r['name'] : $r['code']]
                        : null,
                    $roles,
                ))),
            ];
        }

        return $out;
    }

    public static function storeMemberships(array $memberships): void
    {
        session()->put(self::MEMBERSHIPS_KEY, $memberships);
    }

    /**
     * Pide a la API el contexto de una clínica y, si lo confirma, lo guarda.
     * Devuelve el contexto, o DENIED si la API respondió 403/400. Los errores de
     * conexión o 5xx se propagan (el llamador no debe borrar una selección por eso).
     *
     * @return array<string, mixed>|string
     */
    public static function select(int $clinicId): array|string
    {
        try {
            $data = ApiHelper::clinicContext($clinicId)->json();
        } catch (RequestException $e) {
            $status = $e->response?->status();
            if ($status === 403 || $status === 400) {
                if (self::id() === $clinicId) {
                    self::forget();
                }

                return self::DENIED;
            }
            throw $e;
        }

        $ctx = self::normalizeContext($data, $clinicId);
        if ($ctx === null) {
            throw new \UnexpectedValueException('Respuesta de contexto clínico inválida.');
        }
        $ctx[self::VALIDATED_AT] = now()->getTimestamp();
        session()->put(self::KEY, $ctx);

        return $ctx;
    }

    /** @return array{clinic_id:int, clinic_name:string, membership_id:int, roles:list<string>, permissions:list<string>}|null */
    public static function normalizeContext(mixed $data, int $expectedClinicId): ?array
    {
        if (! is_array($data) || ($data['clinic_id'] ?? null) !== $expectedClinicId) {
            return null;
        }
        $strings = fn ($v) => is_array($v)
            ? array_values(array_filter($v, fn ($s) => is_string($s) && $s !== ''))
            : null;
        $roles = $strings($data['roles'] ?? null);
        $permissions = $strings($data['permissions'] ?? null);
        // Nombres visibles de los roles, en el mismo orden (una API anterior no los informa).
        $names = $strings($data['role_names'] ?? null);
        if (! is_string($data['clinic_name'] ?? null) || ! is_int($data['membership_id'] ?? null)
            || $roles === null || $permissions === null) {
            return null;
        }

        return [
            'clinic_id' => $expectedClinicId,
            'clinic_name' => $data['clinic_name'],
            'membership_id' => $data['membership_id'],
            'roles' => $roles,
            'permissions' => $permissions,
            ...($names && count($names) === count($roles) ? ['role_names' => $names] : []),
            ...(is_array($data['navigation'] ?? null) ? [
                'navigation' => $data['navigation'],
                'dentistry' => ($data['dentistry'] ?? false) === true,
            ] : []),
        ];
    }
}

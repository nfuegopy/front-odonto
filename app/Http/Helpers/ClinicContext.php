<?php

namespace App\Http\Helpers;

use Illuminate\Http\Client\RequestException;

/**
 * V1-7 (B3) — Clínica elegida por el usuario, guardada SOLO en la sesión del servidor.
 *
 * - Es una selección, no una autorización: la API la revalida en cada petición
 *   (ClinicContextGuard). Aquí solo se guarda lo que la API confirmó en
 *   GET /clinic/context, y se reconfirma al navegar (EnsureClinicContext).
 * - ApiHelper agrega `X-Clinic-Id` a las llamadas del usuario cuando hay selección.
 * - Nunca se toma la clínica, los roles ni los permisos del navegador.
 */
class ClinicContext
{
    public const KEY = 'clinic_context';

    public const MEMBERSHIPS_KEY = 'user_from_api.memberships';

    /** Respuestas de la API que significan "sin acceso a esa clínica". */
    public const DENIED = 'denied';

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
        ];
    }
}

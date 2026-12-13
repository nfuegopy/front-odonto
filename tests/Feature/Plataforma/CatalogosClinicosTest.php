<?php

namespace Tests\Feature\Plataforma;

use App\Http\Helpers\ApiSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CatalogosClinicosTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://api-seguro.test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api_seguro.url' => self::API]);
        $this->withoutVite();
        Http::preventStrayRequests();
    }

    private function jwt(): string
    {
        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');

        return $b64(['alg' => 'HS256']).'.'.$b64([
            'sub' => 1,
            'authz_version' => 1,
            'exp' => now()->getTimestamp() + 900,
        ]).'.firma';
    }

    private function actingAsPlatformAdmin(bool $isAdmin = true): self
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $token = $this->jwt();

        return $this->actingAs($user)->withSession([
            ApiSession::ACCESS => $token,
            ApiSession::REFRESH => 'refresh-token-1234567890',
            ApiSession::EXPIRES => ApiSession::expirationOf($token),
            'user_from_api' => [
                'id' => 1,
                'email' => $user->email,
                'nombre' => 'Admin',
                'apellido' => 'Prueba',
                'platform_roles' => $isAdmin ? ['platform_admin'] : [],
                'rol' => ['nombre' => 'Usuario'],
            ],
            'menu_grupos' => [],
        ]);
    }

    public function test_usuario_sin_platform_admin_recibe_403_en_catalogos(): void
    {
        Http::fake();

        $this->actingAsPlatformAdmin(false)
            ->get('/plataforma/catalogos/hallazgos')
            ->assertForbidden();

        $this->actingAsPlatformAdmin(false)
            ->get('/plataforma/catalogos/procedimientos')
            ->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_flujo_completo_hallazgos_llama_endpoints_correctos(): void
    {
        Http::fake([
            self::API.'/platform/catalogs/findings' => function (Request $req) {
                if ($req->method() === 'GET') {
                    return Http::response([
                        ['id' => 1, 'code' => 'caries', 'name' => 'Caries', 'applies_to' => 'surface', 'category' => 'condition', 'color' => '#D32F2F', 'is_absence' => false, 'active' => true, 'sort_order' => 10],
                    ], 200);
                }

                return Http::response(['id' => 2], 201);
            },
            self::API.'/platform/catalogs/findings/2' => Http::response(['id' => 2], 200),
            self::API.'/platform/catalogs/findings/2/status' => Http::response(['id' => 2, 'active' => false], 200),
        ]);

        $this->actingAsPlatformAdmin(true)
            ->get('/plataforma/catalogos/hallazgos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Plataforma/Catalogos/Hallazgos')
                ->has('hallazgos', 1));

        $this->actingAsPlatformAdmin(true)
            ->post('/plataforma/catalogos/hallazgos', [
                'code' => 'desgaste',
                'name' => 'Desgaste oclusal',
                'applies_to' => 'surface',
                'category' => 'condition',
                'color' => '#aabbcc',
                'is_absence' => false,
                'sort_order' => 120,
            ])
            ->assertRedirect();

        $this->actingAsPlatformAdmin(true)
            ->patch('/plataforma/catalogos/hallazgos/2', [
                'name' => 'Desgaste severo',
                'applies_to' => 'surface',
                'category' => 'condition',
                'color' => '#112233',
                'is_absence' => false,
                'sort_order' => 120,
            ])
            ->assertRedirect();

        $this->actingAsPlatformAdmin(true)
            ->post('/plataforma/catalogos/hallazgos/2/estado', ['active' => false])
            ->assertRedirect();

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->url() === self::API.'/platform/catalogs/findings' && $r['color'] === '#AABBCC');
        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH' && $r->url() === self::API.'/platform/catalogs/findings/2' && $r['name'] === 'Desgaste severo');
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->url() === self::API.'/platform/catalogs/findings/2/status' && $r['active'] === false);
    }

    public function test_flujo_completo_procedimientos_llama_endpoints_correctos(): void
    {
        Http::fake([
            self::API.'/platform/catalogs/procedures' => function (Request $req) {
                if ($req->method() === 'GET') {
                    return Http::response([
                        ['id' => 1, 'code' => 'consulta', 'name' => 'Consulta y diagnóstico', 'requires' => 'none', 'default_price' => 150000, 'result_finding_type_id' => null, 'result_finding_type_name' => null, 'active' => true, 'sort_order' => 10],
                    ], 200);
                }

                return Http::response(['id' => 2], 201);
            },
            self::API.'/platform/catalogs/findings' => Http::response([], 200),
            self::API.'/platform/catalogs/procedures/2' => Http::response(['id' => 2], 200),
            self::API.'/platform/catalogs/procedures/2/status' => Http::response(['id' => 2, 'active' => false], 200),
        ]);

        $this->actingAsPlatformAdmin(true)
            ->get('/plataforma/catalogos/procedimientos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Plataforma/Catalogos/Procedimientos')
                ->has('procedimientos', 1));

        $this->actingAsPlatformAdmin(true)
            ->post('/plataforma/catalogos/procedimientos', [
                'code' => 'fluoracion',
                'name' => 'Fluoración',
                'requires' => 'none',
                'default_price' => 120000,
                'result_finding_type_id' => null,
                'sort_order' => 130,
            ])
            ->assertRedirect();

        $this->actingAsPlatformAdmin(true)
            ->patch('/plataforma/catalogos/procedimientos/2', [
                'name' => 'Fluoración tópica',
                'requires' => 'none',
                'default_price' => 140000,
                'result_finding_type_id' => null,
                'sort_order' => 130,
            ])
            ->assertRedirect();

        $this->actingAsPlatformAdmin(true)
            ->post('/plataforma/catalogos/procedimientos/2/estado', ['active' => false])
            ->assertRedirect();

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->url() === self::API.'/platform/catalogs/procedures' && $r['default_price'] === 120000);
        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH' && $r->url() === self::API.'/platform/catalogs/procedures/2' && $r['default_price'] === 140000);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->url() === self::API.'/platform/catalogs/procedures/2/status' && $r['active'] === false);
    }
}

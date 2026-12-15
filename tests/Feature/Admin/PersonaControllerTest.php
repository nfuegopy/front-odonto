<?php

namespace Tests\Feature\Admin;

use App\Http\Helpers\ApiSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PersonaControllerTest extends TestCase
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

    private function entrar(array $platformRoles = ['platform_admin'], string $rol = 'Usuario'): self
    {
        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
        $token = $b64(['alg' => 'HS256']).'.'.$b64(['sub' => 1, 'authz_version' => 1, 'exp' => now()->getTimestamp() + 900]).'.firma';
        $user = User::factory()->create(['email_verified_at' => now()]);

        return $this->actingAs($user)->withSession([
            ApiSession::ACCESS => $token,
            ApiSession::REFRESH => 'refresh-token-1234567890',
            ApiSession::EXPIRES => ApiSession::expirationOf($token),
            'user_from_api' => ['id' => 1, 'email' => $user->email, 'platform_roles' => $platformRoles, 'rol' => ['nombre' => $rol]],
            'menu_grupos' => [],
        ]);
    }

    public function test_administrador_de_plataforma_abre_persona_sin_rol_heredado(): void
    {
        Http::fake(['*/personas*' => Http::response(['data' => [['id' => 3, 'nombre' => 'Ana', 'apellido' => 'Prueba']]]), '*/tipos-documento*' => Http::response([])]);
        $this->entrar()->get('/admin/persona')->assertOk()
            ->assertInertia(fn ($p) => $p->component('Admin/Persona/Index')->has('personas', 1)->where('error', null));
        // No obtiene acceso a las demás pantallas heredadas.
        $this->get('/admin/usuario')->assertForbidden();
    }

    public function test_administrador_heredado_conserva_el_acceso_y_los_demas_no_entran(): void
    {
        Http::fake(['*' => Http::response([])]);
        $this->entrar([], 'Administrador')->get('/admin/persona')->assertOk();
        $this->entrar([])->get('/admin/persona')->assertForbidden();
        $this->entrar([])->patch('/admin/persona/3', ['nombre' => 'Ana'])->assertForbidden();
    }

    public function test_listado_avisa_si_la_api_no_responde(): void
    {
        Http::fake(['*' => Http::response([], 503)]);
        $this->entrar()->get('/admin/persona')->assertOk()->assertInertia(fn ($p) => $p->whereNot('error', null));
    }

    public function test_editar_telefono_no_envia_ubicacion(): void
    {
        Http::fake(['*/personas/3' => Http::response(['id' => 3])]);
        $this->entrar()->patch('/admin/persona/3', ['nombre' => 'Ana', 'apellido' => 'Prueba', 'telefono' => '0981 123 456'])->assertSessionHasNoErrors();
        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH'
            && ! array_key_exists('ciudad_id', $r->data()) && ! array_key_exists('departamento_id', $r->data()));
    }

    public function test_ubicacion_incompleta_se_rechaza_con_nombres_legibles(): void
    {
        Http::fake();
        $this->entrar()->patch('/admin/persona/3', ['ciudad_id' => 109])->assertSessionHasErrors(['departamento_id' => 'Completá el departamento.']);
        $this->patch('/admin/persona/3', ['departamento_id' => 7, 'ciudad_id' => null])->assertSessionHasErrors(['ciudad_id' => 'Completá la ciudad.']);
        Http::assertNothingSent();
    }

    public function test_alta_informa_tipo_de_documento_y_telefono(): void
    {
        Http::fake();
        $this->entrar()->post('/admin/persona', [
            'nombre' => 'Ana', 'apellido' => 'Prueba', 'telefono' => str_repeat('1', 25),
            'documentos' => [['tipo_documento_id' => null, 'numero' => '9000001']],
        ])->assertSessionHasErrors([
            'telefono' => 'El teléfono no puede tener más de 20 caracteres.',
            'documentos.0.tipo_documento_id' => 'Completá el tipo de documento.',
        ]);
        Http::assertNothingSent();
    }

    #[DataProvider('erroresApi')]
    public function test_errores_de_la_api_se_muestran_en_espanol(int $status, mixed $mensaje, string $esperado): void
    {
        Http::fake(['*' => Http::response(['message' => $mensaje], $status)]);
        $this->entrar()->patch('/admin/persona/3', ['nombre' => 'Ana'])->assertSessionHasErrors(['api_error' => $esperado]);
    }

    public static function erroresApi(): array
    {
        return [
            'lista técnica' => [400, ['telefono must be a string'], 'Revisá los datos ingresados.'],
            'ciudad' => [400, 'Seleccione una ciudad del departamento indicado.', 'Seleccione una ciudad del departamento indicado.'],
            'sin permiso' => [403, 'Sin permiso para PATCH en /personas.', 'No tenés permiso para gestionar personas.'],
            'falla' => [500, 'Internal server error', 'El servicio no está disponible. Intentá nuevamente en unos minutos.'],
        ];
    }

    public function test_corte_de_conexion_no_rompe_la_pantalla(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $this->entrar()->patch('/admin/persona/3', ['nombre' => 'Ana'])->assertSessionHasErrors('api_error');
    }

    public function test_no_existe_la_eliminacion_de_personas(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.persona.destroy'));
        $this->delete('/admin/persona/1')->assertStatus(405);
    }
}

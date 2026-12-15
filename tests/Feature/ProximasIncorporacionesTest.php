<?php

namespace Tests\Feature;

use App\Http\Helpers\ApiSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** «Próximas incorporaciones» se controla por configuración y no tiene rutas detrás. */
class ProximasIncorporacionesTest extends TestCase
{
    use RefreshDatabase;

    private const SIN_IMPLEMENTAR = '/\b(sede|sucursal|consultorio|receta|consentimiento|firma|caja|pago|factura|cobro|whatsapp|recordatorio)/i';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api_seguro.url' => 'http://api-seguro.test']);
        $this->withoutVite();
        Http::preventStrayRequests();
        Http::fake();
    }

    private function ingresar(): void
    {
        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');
        $access = $b64(['alg' => 'HS256']).'.'.$b64(['sub' => 1, 'authz_version' => 1, 'exp' => time() + 900]).'.firma';
        $this->actingAs(User::factory()->create())->withSession([
            ApiSession::ACCESS => $access,
            ApiSession::REFRESH => 'rt-1',
            ApiSession::EXPIRES => ApiSession::expirationOf($access),
            'user_from_api' => ['id' => 1, 'email' => 'x@example.test', 'nombre' => 'Ana', 'apellido' => 'P', 'rol' => null, 'platform_roles' => ['platform_admin']],
            'menu_grupos' => [],
        ]);
    }

    public static function valores(): array
    {
        return [
            'sin definir' => [null, false], 'false' => ['false', false], 'cero' => ['0', false], 'off' => ['off', false],
            'vacía' => ['', false], 'mal escrita' => ['quizas', false], 'true' => ['true', true], 'uno' => ['1', true],
        ];
    }

    #[DataProvider('valores')]
    public function test_la_variable_de_entorno_solo_activa_con_un_valor_explicito(?string $valor, bool $esperado): void
    {
        $previo = $_ENV['MOSTRAR_PROXIMAS_INCORPORACIONES'] ?? null;
        try {
            unset($_ENV['MOSTRAR_PROXIMAS_INCORPORACIONES'], $_SERVER['MOSTRAR_PROXIMAS_INCORPORACIONES']);
            putenv('MOSTRAR_PROXIMAS_INCORPORACIONES');
            if ($valor !== null) {
                $_ENV['MOSTRAR_PROXIMAS_INCORPORACIONES'] = $_SERVER['MOSTRAR_PROXIMAS_INCORPORACIONES'] = $valor;
            }
            $this->assertSame($esperado, (require config_path('tesaia.php'))['proximas_incorporaciones']);
        } finally {
            unset($_SERVER['MOSTRAR_PROXIMAS_INCORPORACIONES']);
            $_ENV['MOSTRAR_PROXIMAS_INCORPORACIONES'] = $previo ?? 'false';
        }
    }

    public function test_el_inicio_recibe_el_valor_configurado(): void
    {
        $this->ingresar();
        $this->get('/dashboard')->assertOk()->assertInertia(fn (Assert $p) => $p->where('proximasIncorporaciones', false));
        config(['tesaia.proximas_incorporaciones' => true]);
        $this->get('/dashboard')->assertOk()->assertInertia(fn (Assert $p) => $p->where('proximasIncorporaciones', true));
    }

    public function test_ninguna_ruta_registrada_corresponde_a_funciones_sin_implementar(): void
    {
        foreach (Route::getRoutes() as $ruta) {
            $this->assertDoesNotMatchRegularExpression(self::SIN_IMPLEMENTAR, $ruta->uri().' '.$ruta->getName());
        }
    }

    public function test_el_acceso_directo_responde_404_aunque_la_seccion_este_activa(): void
    {
        $this->ingresar();
        foreach ([false, true] as $activa) {
            config(['tesaia.proximas_incorporaciones' => $activa]);
            foreach (['sedes', 'consultorios', 'recetas', 'consentimientos', 'caja', 'pagos', 'facturacion', 'whatsapp', 'recordatorios'] as $f) {
                foreach (["/$f", "/clinica/$f", "/plataforma/$f", "/admin/$f"] as $url) {
                    $this->get($url)->assertNotFound();
                    $this->post($url)->assertNotFound();
                }
            }
        }
        Http::assertNothingSent();
    }
}

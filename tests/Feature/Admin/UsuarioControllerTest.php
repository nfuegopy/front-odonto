<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;
use Throwable;

class UsuarioControllerTest extends TestCase
{
    use RefreshDatabase;

    private const API_BASE_URL = 'http://api-seguro.test';
    private const API_USUARIOS_URL = 'http://api-seguro.test/usuarios';

    /**
     * @var array<string, array{
     *     getenv_exists: bool,
     *     getenv_value: string,
     *     env_exists: bool,
     *     env_value: mixed,
     *     server_exists: bool,
     *     server_value: mixed
     * }>
     */
    private array $envSnapshot = [];

    private ?string $tempEnvDir = null;

    public function createApplication()
    {
        $this->assertNoCachedConfigurationBeforeBootstrap();

        /** @var Application $app */
        $app = require __DIR__.'/../../../bootstrap/app.php';

        $this->prepareIsolatedTempEnvironmentDirectory($app);

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        $managedVariables = [
            'APP_ENV',
            'APP_KEY',
            'DB_CONNECTION',
            'DB_DATABASE',
            'SESSION_DRIVER',
            'CACHE_STORE',
            'MAIL_MAILER',
            'LOG_CHANNEL',
        ];

        $this->captureEnvironmentSnapshot($managedVariables);

        try {
            $this->assertNoCachedConfigurationBeforeBootstrap();

            $isolatedEnv = [
                'APP_ENV' => 'testing',
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => ':memory:',
                'SESSION_DRIVER' => 'array',
                'CACHE_STORE' => 'array',
                'MAIL_MAILER' => 'array',
                'LOG_CHANNEL' => 'null',
            ];

            foreach ($isolatedEnv as $key => $value) {
                $this->setEnvVariable($key, $value);
            }

            $currentAppKey = $_ENV['APP_KEY'] ?? ($_SERVER['APP_KEY'] ?? getenv('APP_KEY'));
            if (! is_string($currentAppKey) || trim($currentAppKey) === '') {
                $this->setEnvVariable('APP_KEY', 'base64:'.base64_encode(random_bytes(32)));
            }

            parent::setUp();

            $this->withoutVite();
            Http::preventStrayRequests();
        } catch (Throwable $e) {
            try {
                $this->cleanupTempEnvDir();
            } finally {
                $this->restoreEnvironmentSnapshot();
            }

            throw $e;
        }
    }

    protected function setUpTraits(): array
    {
        if ($this->app->configurationIsCached()) {
            $this->fail('Configuración cacheada detectada; se aborta antes de ejecutar RefreshDatabase.');
        }

        if (empty(config('app.key'))) {
            config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        }

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
            'cache.default' => 'array',
            'mail.default' => 'array',
            'logging.default' => 'null',
            'view.compiled' => $this->tempEnvDir ?: sys_get_temp_dir(),
            'services.api_seguro.url' => self::API_BASE_URL,
        ]);

        return parent::setUpTraits();
    }

    protected function tearDown(): void
    {
        try {
            parent::tearDown();
        } finally {
            try {
                $this->cleanupTempEnvDir();
            } finally {
                $this->restoreEnvironmentSnapshot();
            }
        }
    }

    private function assertNoCachedConfigurationBeforeBootstrap(): void
    {
        $frontendRoot = dirname(__DIR__, 3);
        $defaultCachedConfig = $frontendRoot.DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'cache'.DIRECTORY_SEPARATOR.'config.php';

        $customConfigCache = $_ENV['APP_CONFIG_CACHE'] ?? ($_SERVER['APP_CONFIG_CACHE'] ?? getenv('APP_CONFIG_CACHE'));
        $customCachedPath = is_string($customConfigCache) && $customConfigCache !== ''
            ? $customConfigCache
            : null;

        if (is_file($defaultCachedConfig) || ($customCachedPath !== null && is_file($customCachedPath))) {
            $this->fail('Se detectó configuración cacheada antes del arranque de pruebas.');
        }
    }

    private function prepareIsolatedTempEnvironmentDirectory(Application $app): void
    {
        $this->cleanupTempEnvDir();

        $baseTemp = realpath(sys_get_temp_dir()) ?: sys_get_temp_dir();
        $dir = rtrim($baseTemp, "\\/").DIRECTORY_SEPARATOR.'odonto_test_env_'.bin2hex(random_bytes(8));

        if (! is_dir($dir) && ! mkdir($dir, 0700, true) && ! is_dir($dir)) {
            throw new RuntimeException('No se pudo crear el directorio temporal aislado para pruebas.');
        }

        $this->tempEnvDir = realpath($dir) ?: $dir;
        file_put_contents($this->tempEnvDir.DIRECTORY_SEPARATOR.'.env', '');

        $app->useEnvironmentPath($this->tempEnvDir);
        $app->loadEnvironmentFrom('.env');
    }

    private function cleanupTempEnvDir(): void
    {
        if ($this->tempEnvDir === null) {
            return;
        }

        $dir = $this->tempEnvDir;
        $this->tempEnvDir = null;

        $baseTemp = realpath(sys_get_temp_dir());
        $realDir = realpath($dir);

        if (
            $baseTemp === false
            || $realDir === false
            || is_link($dir)
            || ! is_dir($realDir)
            || ! str_starts_with($realDir, rtrim($baseTemp, "\\/").DIRECTORY_SEPARATOR.'odonto_test_env_')
        ) {
            return;
        }

        foreach (scandir($realDir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $filePath = $realDir.DIRECTORY_SEPARATOR.$entry;
            if (is_file($filePath) && ! is_link($filePath)) {
                unlink($filePath);
            }
        }

        rmdir($realDir);
    }

    /**
     * @param  list<string>  $keys
     */
    private function captureEnvironmentSnapshot(array $keys): void
    {
        $this->envSnapshot = [];

        foreach ($keys as $key) {
            $getenvVal = getenv($key);

            $this->envSnapshot[$key] = [
                'getenv_exists' => $getenvVal !== false,
                'getenv_value' => $getenvVal !== false ? $getenvVal : '',
                'env_exists' => array_key_exists($key, $_ENV),
                'env_value' => $_ENV[$key] ?? null,
                'server_exists' => array_key_exists($key, $_SERVER),
                'server_value' => $_SERVER[$key] ?? null,
            ];
        }
    }

    private function setEnvVariable(string $key, string $value): void
    {
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }

    private function restoreEnvironmentSnapshot(): void
    {
        foreach ($this->envSnapshot as $key => $state) {
            if ($state['getenv_exists']) {
                putenv("{$key}={$state['getenv_value']}");
            } else {
                putenv($key);
            }

            if ($state['env_exists']) {
                $_ENV[$key] = $state['env_value'];
            } else {
                unset($_ENV[$key]);
            }

            if ($state['server_exists']) {
                $_SERVER[$key] = $state['server_value'];
            } else {
                unset($_SERVER[$key]);
            }
        }

        $this->envSnapshot = [];
    }

    private function createAuthenticatedAdmin(string $apiToken = 'jwt-admin-session-token-123'): User
    {
        $user = User::factory()->create([
            'email' => 'admin@odontologia.test',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)->withSession([
            'api_token' => $apiToken,
            'user_from_api' => [
                'id' => 1,
                'email' => 'admin@odontologia.test',
                'nombre' => 'Admin',
                'apellido' => 'Principal',
                'rol' => ['id' => 1, 'nombre' => 'Administrador'],
            ],
            'menu_grupos' => [],
        ]);

        return $user;
    }

    public function test_index_renders_users_preserving_current_roles_and_stripping_unexpected_secrets(): void
    {
        $this->createAuthenticatedAdmin();

        Http::fake([
            self::API_BASE_URL.'/usuarios*' => Http::response([
                'data' => [
                    [
                        'id' => 7,
                        'email' => 'odontologa@odontologia.test',
                        'persona_id' => 3,
                        'rol_id' => 2,
                        'activo' => true,
                        'account_status' => 'active',
                        'password' => '$2b$10$unexpectedLeakedHashShouldBeStripped',
                        'refresh_token' => 'unexpected_refresh_token_secret',
                        'persona' => [
                            'id' => 3,
                            'nombre' => 'Laura',
                            'apellido' => 'Méndez',
                            'ciudad' => [
                                'id' => 10,
                                'nombre' => 'Asunción',
                                'departamento_id' => 1,
                                'codigo_aplicacion' => 'app:PY/ASU',
                                'codigo_oficial' => '00',
                                'ciudad_secret' => 'should_not_pass_ciudad',
                                'departamento' => [
                                    'id' => 1,
                                    'nombre' => 'Asunción',
                                    'pais_id' => 1,
                                    'codigo_aplicacion' => 'app:PY/ASU',
                                    'codigo_oficial' => '00',
                                    'depto_secret' => 'should_not_pass_depto',
                                    'pais' => [
                                        'id' => 1,
                                        'nombre' => 'Paraguay',
                                        'codigo_iso' => 'PY',
                                        'codigo_aplicacion' => 'app:PY',
                                        'codigo_oficial' => 'PY',
                                        'pais_secret' => 'should_not_pass_pais',
                                    ],
                                ],
                            ],
                            'documentos' => [
                                [
                                    'id' => 10,
                                    'numero' => '3456789',
                                    'doc_secret' => 'should_not_pass_doc',
                                    'tipoDocumento' => [
                                        'id' => 1,
                                        'nombre' => 'Cédula de Identidad',
                                        'codigo' => 'CI',
                                        'tipo_doc_secret' => 'should_not_pass_tipo_doc',
                                    ],
                                ],
                            ],
                            'internal_secret' => 'should_not_pass',
                        ],
                        'rol' => [
                            'id' => 2,
                            'nombre' => 'Odontólogo',
                            'descripcion' => 'Profesional clínico',
                            'secret_key' => 'should_not_pass',
                        ],
                    ],
                ],
                'total' => 1,
                'page' => 1,
                'limit' => 100,
                'totalPages' => 1,
            ], 200),
            self::API_BASE_URL.'/roles' => Http::response([
                ['id' => 1, 'nombre' => 'Administrador', 'role_secret' => 'should_not_pass_catalog_role'],
                ['id' => 2, 'nombre' => 'Odontólogo'],
            ], 200),
            self::API_BASE_URL.'/tipos-documento' => Http::response([
                ['id' => 1, 'nombre' => 'Cédula de Identidad', 'codigo' => 'CI', 'catalog_secret' => 'should_not_pass_catalog_tipo'],
            ], 200),
        ]);

        $response = $this->get(route('admin.usuario.index'));

        $response->assertStatus(200);
        Http::assertSent(fn (Request $r): bool => $r->url() === self::API_BASE_URL.'/usuarios?limit=100' && $r->method() === 'GET');
        Http::assertSent(fn (Request $r): bool => $r->url() === self::API_BASE_URL.'/roles' && $r->method() === 'GET');
        Http::assertSent(fn (Request $r): bool => $r->url() === self::API_BASE_URL.'/tipos-documento' && $r->method() === 'GET');

        $content = (string) $response->getContent();
        $this->assertStringContainsString('odontologa@odontologia.test', $content);
        $this->assertStringContainsString('Odont\u00f3logo', $content);
        $this->assertStringContainsString('Paraguay', $content);
        $this->assertStringNotContainsString('unexpectedLeakedHashShouldBeStripped', $content);
        $this->assertStringNotContainsString('unexpected_refresh_token_secret', $content);
        $this->assertStringNotContainsString('should_not_pass', $content);
        $this->assertStringNotContainsString('should_not_pass_ciudad', $content);
        $this->assertStringNotContainsString('should_not_pass_depto', $content);
        $this->assertStringNotContainsString('should_not_pass_pais', $content);
        $this->assertStringNotContainsString('should_not_pass_doc', $content);
        $this->assertStringNotContainsString('should_not_pass_tipo_doc', $content);
        $this->assertStringNotContainsString('should_not_pass_catalog_role', $content);
        $this->assertStringNotContainsString('should_not_pass_catalog_tipo', $content);
    }

    public function test_store_creates_user_without_requiring_or_forwarding_rol_id_or_unauthorized_fields(): void
    {
        $this->createAuthenticatedAdmin('jwt-session-create-999');

        $capturedPayload = null;
        Http::fake([
            self::API_USUARIOS_URL => function (Request $request) use (&$capturedPayload) {
                $capturedPayload = $request->data();

                return Http::response([
                    'id' => 15,
                    'email' => 'nuevo@odontologia.test',
                    'rol_id' => null,
                    'rol' => null,
                ], 201);
            },
        ]);

        $response = $this->from(route('admin.usuario.index'))->post(route('admin.usuario.store'), [
            'email' => 'nuevo@odontologia.test',
            'password' => 'ClaveSegura2026!',
            // Campos no autorizados que un cliente manipulado podría intentar inyectar:
            'rol_id' => 1,
            'rol' => ['id' => 1, 'nombre' => 'Administrador'],
            'permisos' => ['admin'],
            'account_status' => 'active',
            'activo' => true,
            'email_verified_at' => '2026-11-19T00:00:00Z',
            'authz_version' => 99,
            'email_version' => 99,
            'es_temporal' => false,
            'persona' => [
                'nombre' => 'Carlos',
                'apellido' => 'Benítez',
                'telefono' => '0981222333',
                'direccion' => 'Asunción',
                'ciudad_id' => 1,
                'departamento_id' => 2,
                'campo_no_autorizado' => 'hacker',
                'documentos' => [
                    [
                        'tipo_documento_id' => 1,
                        'numero' => '4567890',
                        'fecha_vencimiento' => '2030-12-31',
                        'extra_secret' => 'no-enviar',
                    ],
                ],
            ],
        ]);

        $response->assertRedirect(route('admin.usuario.index'));
        $response->assertSessionHasNoErrors();

        $this->assertIsArray($capturedPayload);
        $this->assertSame([
            'email' => 'nuevo@odontologia.test',
            'password' => 'ClaveSegura2026!',
            'persona' => [
                'nombre' => 'Carlos',
                'apellido' => 'Benítez',
                'documentos' => [
                    [
                        'tipo_documento_id' => 1,
                        'numero' => '4567890',
                        'fecha_vencimiento' => '2030-12-31',
                    ],
                ],
                'telefono' => '0981222333',
                'direccion' => 'Asunción',
                'ciudad_id' => 1,
                'departamento_id' => 2,
            ],
        ], $capturedPayload);

        $this->assertArrayNotHasKey('rol_id', $capturedPayload);
        $this->assertArrayNotHasKey('rol', $capturedPayload);
        $this->assertArrayNotHasKey('permisos', $capturedPayload);
        $this->assertArrayNotHasKey('account_status', $capturedPayload);
        $this->assertArrayNotHasKey('activo', $capturedPayload);
    }

    public function test_store_supports_persona_id_without_rol_id(): void
    {
        $this->createAuthenticatedAdmin();

        $capturedPayload = null;
        Http::fake([
            self::API_USUARIOS_URL => function (Request $request) use (&$capturedPayload) {
                $capturedPayload = $request->data();

                return Http::response(['id' => 16, 'email' => 'existente@odontologia.test'], 201);
            },
        ]);

        $response = $this->post(route('admin.usuario.store'), [
            'email' => 'existente@odontologia.test',
            'password' => 'ClaveSegura2026!',
            'persona_id' => 8,
            'rol_id' => 1,
        ]);

        $response->assertRedirect(route('admin.usuario.index'));
        $this->assertSame([
            'email' => 'existente@odontologia.test',
            'password' => 'ClaveSegura2026!',
            'persona_id' => 8,
        ], $capturedPayload);
    }

    public function test_store_validation_rejects_invalid_payloads_before_calling_api(): void
    {
        $this->createAuthenticatedAdmin();
        Http::fake();

        $response = $this->from(route('admin.usuario.index'))->post(route('admin.usuario.store'), [
            'email' => 'correo-invalido',
            'password' => 'corta',
        ]);

        $response->assertRedirect(route('admin.usuario.index'));
        $response->assertSessionHasErrors(['email', 'password', 'persona']);
        Http::assertNothingSent();
    }

    public function test_update_validation_rejects_invalid_email_and_short_password_without_requiring_rol_id(): void
    {
        $this->createAuthenticatedAdmin();
        Http::fake();

        $response = $this->from(route('admin.usuario.index'))->patch(route('admin.usuario.update', '7'), [
            'email' => 'correo-no-valido',
            'password' => '1234567',
        ]);

        $response->assertRedirect(route('admin.usuario.index'));
        $response->assertSessionHasErrors(['email', 'password']);
        $response->assertSessionDoesntHaveErrors(['rol_id']);
        Http::assertNothingSent();
    }

    public function test_update_sends_only_allowed_dto_fields_and_strips_rol_id_and_empty_password(): void
    {
        $this->createAuthenticatedAdmin();

        $capturedPayloads = [];
        Http::fake([
            self::API_USUARIOS_URL.'/7' => function (Request $request) use (&$capturedPayloads) {
                $capturedPayloads[] = [
                    'method' => $request->method(),
                    'data' => $request->data(),
                ];

                return Http::response(['id' => 7, 'email' => 'editado@odontologia.test'], 200);
            },
        ]);

        // Caso 1: Edición de email con password en blanco y campos no autorizados inyectados
        $response1 = $this->from(route('admin.usuario.index'))->patch(route('admin.usuario.update', '7'), [
            'email' => 'editado@odontologia.test',
            'password' => '',
            'rol_id' => 1,
            'rol' => ['id' => 1],
            'activo' => true,
            'account_status' => 'active',
            'permisos' => ['admin'],
            'authz_version' => 10,
        ]);

        $response1->assertRedirect(route('admin.usuario.index'));
        $response1->assertSessionHasNoErrors();

        // Caso 2: Edición de email, nueva contraseña válida y persona_id
        $response2 = $this->from(route('admin.usuario.index'))->patch(route('admin.usuario.update', '7'), [
            'email' => 'editado2@odontologia.test',
            'password' => 'NuevaClaveSegura123!',
            'persona_id' => 5,
            'rol_id' => 2,
        ]);

        $response2->assertRedirect(route('admin.usuario.index'));
        $response2->assertSessionHasNoErrors();

        $this->assertCount(2, $capturedPayloads);
        $this->assertSame('PATCH', $capturedPayloads[0]['method']);
        $this->assertSame([
            'email' => 'editado@odontologia.test',
        ], $capturedPayloads[0]['data']);

        $this->assertSame('PATCH', $capturedPayloads[1]['method']);
        $this->assertSame([
            'email' => 'editado2@odontologia.test',
            'password' => 'NuevaClaveSegura123!',
            'persona_id' => 5,
        ], $capturedPayloads[1]['data']);
    }

    public function test_store_and_update_handle_api_errors_and_disconnections_safely_including_array_messages(): void
    {
        $this->createAuthenticatedAdmin();

        Http::fake([
            self::API_USUARIOS_URL => Http::sequence()
                ->push([
                    'statusCode' => 400,
                    'message' => ['Correo invalido.', 'La contraseña debe tener al menos 8 caracteres'],
                    'error' => 'Bad Request',
                ], 400)
                ->push([
                    'statusCode' => 500,
                    'message' => 'Internal database stack error with secret',
                ], 500),
            self::API_USUARIOS_URL.'/7' => function () {
                throw new ConnectionException('Connection refused to API host');
            },
        ]);

        $validCreatePayload = [
            'email' => 'test@odontologia.test',
            'password' => 'ClaveSegura2026!',
            'persona_id' => 3,
        ];

        // 1. Error 400 con message array conocido desde ValidationPipe de NestJS -> mapeado a mensajes locales y por campo
        $res400 = $this->from(route('admin.usuario.index'))->post(route('admin.usuario.store'), $validCreatePayload);
        $res400->assertRedirect(route('admin.usuario.index'));
        $res400->assertSessionHasErrors([
            'email' => 'El correo electrónico ingresado no es válido.',
            'password' => 'La contraseña debe tener al menos 8 caracteres.',
            'api_error' => 'Error de la API: El correo electrónico ingresado no es válido. La contraseña debe tener al menos 8 caracteres.',
        ]);

        // 2. Error 500: no debe filtrar el mensaje interno del servidor
        $res500 = $this->from(route('admin.usuario.index'))->post(route('admin.usuario.store'), $validCreatePayload);
        $res500->assertRedirect(route('admin.usuario.index'));
        $res500->assertSessionHasErrors([
            'api_error' => 'Error de la API: No se pudo crear el usuario.',
        ]);

        // 3. Desconexión en update
        $resConn = $this->from(route('admin.usuario.index'))->patch(route('admin.usuario.update', '7'), [
            'email' => 'nuevo@odontologia.test',
        ]);
        $resConn->assertRedirect(route('admin.usuario.index'));
        $resConn->assertSessionHasErrors([
            'api_error' => 'El servicio de usuarios no está disponible. Intente nuevamente más tarde.',
        ]);
    }

    public function test_logs_never_contain_passwords_tokens_emails_or_raw_payloads_on_success_or_failure(): void
    {
        $secretApiToken = 'jwt-token-confidencial-sesion-888777';
        $secretPassword = 'PasswordUltraSecretoFormulario2026!';
        $secretNewPassword = 'NewPasswordUltraSecretoUpdate2026!';
        $sensitiveEmail = 'paciente.confidencial@odontologia.test';
        $sensitiveDocNumber = '9988776655';
        $internalApiLeak = 'INTERNAL_SQL_SECRET_DUMP_DO_NOT_LOG';

        $this->createAuthenticatedAdmin($secretApiToken);

        $loggedEntries = [];
        Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$loggedEntries): void {
            $loggedEntries[] = [
                'level' => $event->level,
                'message' => $event->message,
                'context' => $event->context,
            ];
        });

        Http::fake([
            self::API_USUARIOS_URL => Http::sequence()
                ->push(['id' => 20, 'email' => $sensitiveEmail], 201)
                ->push([
                    'statusCode' => 409,
                    'message' => "Correo {$sensitiveEmail} ya registrado ({$internalApiLeak})",
                ], 409),
            self::API_USUARIOS_URL.'/20' => Http::sequence()
                ->push(['id' => 20, 'email' => $sensitiveEmail], 200)
                ->push(['statusCode' => 500, 'message' => $internalApiLeak], 500),
        ]);

        $createInput = [
            'email' => $sensitiveEmail,
            'password' => $secretPassword,
            'rol_id' => 1,
            'persona' => [
                'nombre' => 'NombreSensibleLog',
                'apellido' => 'ApellidoSensibleLog',
                'documentos' => [
                    [
                        'tipo_documento_id' => 1,
                        'numero' => $sensitiveDocNumber,
                    ],
                ],
            ],
        ];

        // Alta exitosa
        $this->post(route('admin.usuario.store'), $createInput)
            ->assertRedirect(route('admin.usuario.index'));

        // Alta rechazada por API (409)
        $this->from(route('admin.usuario.index'))
            ->post(route('admin.usuario.store'), $createInput)
            ->assertRedirect(route('admin.usuario.index'));

        // Edición exitosa con contraseña
        $this->patch(route('admin.usuario.update', '20'), [
            'email' => $sensitiveEmail,
            'password' => $secretNewPassword,
            'rol_id' => 1,
        ])->assertRedirect(route('admin.usuario.index'));

        // Eliminación con fallo 500
        $this->from(route('admin.usuario.index'))
            ->delete(route('admin.usuario.destroy', '20'))
            ->assertRedirect(route('admin.usuario.index'));

        $this->assertNotEmpty($loggedEntries);
        $serializedLogs = json_encode($loggedEntries, JSON_UNESCAPED_UNICODE);
        $this->assertIsString($serializedLogs);

        $this->assertStringNotContainsString($secretPassword, $serializedLogs);
        $this->assertStringNotContainsString($secretNewPassword, $serializedLogs);
        $this->assertStringNotContainsString($secretApiToken, $serializedLogs);
        $this->assertStringNotContainsString($sensitiveEmail, $serializedLogs);
        $this->assertStringNotContainsString($sensitiveDocNumber, $serializedLogs);
        $this->assertStringNotContainsString('NombreSensibleLog', $serializedLogs);
        $this->assertStringNotContainsString('ApellidoSensibleLog', $serializedLogs);
        $this->assertStringNotContainsString($internalApiLeak, $serializedLogs);
    }

    public function test_password_utf8_byte_length_validation_enforces_72_byte_limit_on_store_and_update(): void
    {
        $this->createAuthenticatedAdmin();
        Http::fake([
            self::API_USUARIOS_URL => Http::response(['id' => 30, 'email' => 'bytes@odontologia.test'], 201),
            self::API_USUARIOS_URL.'/30' => Http::response(['id' => 30, 'email' => 'bytes@odontologia.test'], 200),
        ]);

        // 72 bytes ASCII exactos -> aceptado en alta y edición
        $exact72Ascii = str_repeat('A', 72);
        $this->from(route('admin.usuario.index'))->post(route('admin.usuario.store'), [
            'email' => 'bytes@odontologia.test',
            'password' => $exact72Ascii,
            'persona_id' => 3,
        ])->assertRedirect(route('admin.usuario.index'))->assertSessionHasNoErrors();

        $this->from(route('admin.usuario.index'))->patch(route('admin.usuario.update', '30'), [
            'email' => 'bytes@odontologia.test',
            'password' => $exact72Ascii,
        ])->assertRedirect(route('admin.usuario.index'))->assertSessionHasNoErrors();

        Http::assertSentCount(2);

        // 73 bytes ASCII -> rechazado sin llamar a la API
        $tooLongAscii = str_repeat('A', 73);
        $resAscii73 = $this->from(route('admin.usuario.index'))->post(route('admin.usuario.store'), [
            'email' => 'bytes@odontologia.test',
            'password' => $tooLongAscii,
            'persona_id' => 3,
        ]);
        $resAscii73->assertRedirect(route('admin.usuario.index'));
        $resAscii73->assertSessionHasErrors('password');

        // 37 caracteres 'ñ' = 37 caracteres (< 72 chars) pero 74 bytes UTF-8 (> 72 bytes) -> rechazado
        $multibyte74Bytes = str_repeat('ñ', 37);
        $this->assertSame(37, mb_strlen($multibyte74Bytes, 'UTF-8'));
        $this->assertSame(74, strlen($multibyte74Bytes));

        $resMultiStore = $this->from(route('admin.usuario.index'))->post(route('admin.usuario.store'), [
            'email' => 'bytes@odontologia.test',
            'password' => $multibyte74Bytes,
            'persona_id' => 3,
        ]);
        $resMultiStore->assertRedirect(route('admin.usuario.index'));
        $resMultiStore->assertSessionHasErrors('password');

        // 19 emojis '🦷' = 19 caracteres (< 72 chars) pero 76 bytes UTF-8 (> 72 bytes) -> rechazado en update
        $emoji76Bytes = str_repeat('🦷', 19);
        $this->assertSame(19, mb_strlen($emoji76Bytes, 'UTF-8'));
        $this->assertSame(76, strlen($emoji76Bytes));

        $resMultiUpdate = $this->from(route('admin.usuario.index'))->patch(route('admin.usuario.update', '30'), [
            'email' => 'bytes@odontologia.test',
            'password' => $emoji76Bytes,
        ]);
        $resMultiUpdate->assertRedirect(route('admin.usuario.index'));
        $resMultiUpdate->assertSessionHasErrors('password');

        // Ninguno de los 3 rechazos llamó a la API
        Http::assertSentCount(2);
    }

    public function test_api_error_handling_never_forwards_arbitrary_upstream_messages_even_without_obvious_keywords(): void
    {
        $this->createAuthenticatedAdmin();

        $syntheticSensitiveValue1 = 'ValorPrivado_XYZ_998877';
        $syntheticSensitiveValue2 = 'clinica_asuncion_lote_42_interno';
        $syntheticSensitiveValue3 = 'dato_confidencial_sin_palabras_clave_8811';

        $loggedEntries = [];
        Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$loggedEntries): void {
            $loggedEntries[] = [
                'level' => $event->level,
                'message' => $event->message,
                'context' => $event->context,
            ];
        });

        Http::fake([
            self::API_USUARIOS_URL => Http::sequence()
                // El 401 ya no se mapea a un error de formulario: sin refresh token renovable la
                // sesión se cierra y redirige al login (continuidad de sesión). Cubierto en
                // tests/Feature/Auth/ApiSessionContinuityTest.php.
                ->push(['statusCode' => 403, 'message' => "Denegado {$syntheticSensitiveValue2}"], 403)
                ->push(['statusCode' => 409, 'message' => "Duplicado {$syntheticSensitiveValue3}"], 409)
                ->push(['statusCode' => 429, 'message' => "Cuota {$syntheticSensitiveValue1}"], 429)
                // 400 con texto arbitrario sin palabras clave obvias (sin password, token, secret, sql):
                ->push([
                    'statusCode' => 400,
                    'message' => "El campo auxiliar {$syntheticSensitiveValue1} no coincide con {$syntheticSensitiveValue2}",
                ], 400)
                // 422 con mezcla de código reconocido y texto arbitrario sensible:
                ->push([
                    'statusCode' => 422,
                    'code' => 'PERSONA_NOT_FOUND',
                    'message' => ["Detalle interno {$syntheticSensitiveValue3}"],
                ], 422)
                // Respuesta malformada no JSON:
                ->push('<<<HTML_502_GATEWAY_'. $syntheticSensitiveValue1 .'>>>', 400, ['Content-Type' => 'text/plain']),
            self::API_USUARIOS_URL.'/7' => Http::sequence()
                ->push(['statusCode' => 404, 'message' => "No existe {$syntheticSensitiveValue2}"], 404),
        ]);

        $validPayload = [
            'email' => 'seguro@odontologia.test',
            'password' => 'ClaveSegura2026!',
            'persona_id' => 3,
        ];

        $this->from(route('admin.usuario.index'))
            ->post(route('admin.usuario.store'), $validPayload)
            ->assertSessionHasErrors(['api_error' => 'Error de la API: No tiene permisos para realizar esta operación.']);

        $this->from(route('admin.usuario.index'))
            ->post(route('admin.usuario.store'), $validPayload)
            ->assertSessionHasErrors(['api_error' => 'Error de la API: Conflicto con un registro existente.']);

        $this->from(route('admin.usuario.index'))
            ->post(route('admin.usuario.store'), $validPayload)
            ->assertSessionHasErrors(['api_error' => 'Error de la API: Demasiadas solicitudes. Intente nuevamente más tarde.']);

        // 400 con texto arbitrario -> fallback genérico seguro
        $resArbitrary400 = $this->from(route('admin.usuario.index'))
            ->post(route('admin.usuario.store'), $validPayload);
        $resArbitrary400->assertSessionHasErrors([
            'api_error' => 'Error de la API: No se pudo crear el usuario.',
        ]);

        // 422 con code reconocido + mensaje arbitrario -> mapeo controlado por código, descarta texto arbitrario
        $resMapped422 = $this->from(route('admin.usuario.index'))
            ->post(route('admin.usuario.store'), $validPayload);
        $resMapped422->assertSessionHasErrors([
            'persona_id' => 'La persona seleccionada no existe.',
            'api_error' => 'Error de la API: La persona seleccionada no existe.',
        ]);

        // 400 malformado no JSON -> fallback genérico seguro
        $resMalformed = $this->from(route('admin.usuario.index'))
            ->post(route('admin.usuario.store'), $validPayload);
        $resMalformed->assertSessionHasErrors([
            'api_error' => 'Error de la API: No se pudo crear el usuario.',
        ]);

        $this->from(route('admin.usuario.index'))
            ->patch(route('admin.usuario.update', '7'), ['email' => 'seguro@odontologia.test'])
            ->assertSessionHasErrors(['api_error' => 'Error de la API: Recurso no encontrado.']);

        // ID malformado en update/destroy no debe disparar llamada HTTP
        $this->from(route('admin.usuario.index'))
            ->patch(route('admin.usuario.update', 'abc'), ['email' => 'seguro@odontologia.test'])
            ->assertSessionHasErrors(['api_error' => 'Identificador de usuario inválido.']);

        $this->from(route('admin.usuario.index'))
            ->delete(route('admin.usuario.destroy', '0'))
            ->assertSessionHasErrors(['api_error' => 'Identificador de usuario inválido.']);

        // Verificar que ninguno de los valores sintéticos sensibles llegó a sesión ni a logs
        $serializedSession = json_encode(session()->all(), JSON_UNESCAPED_UNICODE) ?: '';
        $serializedLogs = json_encode($loggedEntries, JSON_UNESCAPED_UNICODE) ?: '';
        foreach ([$syntheticSensitiveValue1, $syntheticSensitiveValue2, $syntheticSensitiveValue3] as $leak) {
            $this->assertStringNotContainsString($leak, $serializedSession);
            $this->assertStringNotContainsString($leak, $serializedLogs);
        }
    }

    public function test_index_rejects_malicious_objects_and_arrays_inside_permitted_scalar_fields(): void
    {
        $this->createAuthenticatedAdmin();

        $markers = [
            'LEAK_USER_SCALAR_OBJ',
            'LEAK_ROLE_SCALAR_ARR',
            'LEAK_PERSONA_SCALAR_OBJ',
            'LEAK_CIUDAD_SCALAR_OBJ',
            'LEAK_DEPTO_SCALAR_ARR',
            'LEAK_PAIS_SCALAR_OBJ',
            'LEAK_DOC_SCALAR_OBJ',
            'LEAK_TIPODOC_SCALAR_OBJ',
            'LEAK_CATALOG_ROLE_OBJ',
            'LEAK_CATALOG_TIPO_ARR',
        ];

        Http::fake([
            self::API_BASE_URL.'/usuarios?limit=100' => Http::response([
                'data' => [
                    [
                        // Usuario válido + campo escalar contaminado con objeto/array
                        'id' => 11,
                        'email' => 'valida@odontologia.test',
                        'persona_id' => 21,
                        'rol_id' => null,
                        'account_status' => ['token' => $markers[0]],
                        'activo' => false,
                        'es_temporal' => false,
                        'rol' => [
                            'id' => 2,
                            'nombre' => 'Odontólogo',
                            'descripcion' => ['nested' => $markers[1]],
                        ],
                        'persona' => [
                            'id' => 21,
                            'nombre' => 'Camila',
                            'apellido' => 'Duarte',
                            'telefono' => ['raw' => $markers[2]],
                            'direccion' => null,
                            'ciudad_id' => 5,
                            'ciudad' => [
                                'id' => 5,
                                'nombre' => 'Asunción',
                                'departamento_id' => 1,
                                'codigo_aplicacion' => ['secret' => $markers[3]],
                                'codigo_oficial' => '00',
                                'departamento' => [
                                    'id' => 1,
                                    'nombre' => 'Asunción',
                                    'pais_id' => 1,
                                    'codigo_aplicacion' => 'app:PY/ASU',
                                    'codigo_oficial' => [$markers[4]],
                                    'pais' => [
                                        'id' => 1,
                                        'nombre' => 'Paraguay',
                                        'codigo_iso' => ['x' => $markers[5]],
                                        'codigo_aplicacion' => 'app:PY',
                                        'codigo_oficial' => 'PY',
                                    ],
                                ],
                            ],
                            'documentos' => [
                                [
                                    'id' => 31,
                                    'numero' => '5556667',
                                    'fecha_vencimiento' => ['date' => $markers[6]],
                                    'persona_id' => 21,
                                    'tipo_documento_id' => 1,
                                    'tipoDocumento' => [
                                        'id' => 1,
                                        'nombre' => ['token' => $markers[7]],
                                        'codigo' => 'CI',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                'total' => 1,
                'page' => 1,
                'limit' => 100,
                'totalPages' => 1,
            ], 200),
            self::API_BASE_URL.'/roles' => Http::response([
                ['id' => 1, 'nombre' => 'Administrador', 'descripcion' => ['leak' => $markers[8]]],
            ], 200),
            self::API_BASE_URL.'/tipos-documento' => Http::response([
                ['id' => 1, 'nombre' => [$markers[9]], 'codigo' => 'CI'],
            ], 200),
        ]);

        $response = $this->get(route('admin.usuario.index'));
        $response->assertStatus(200);

        $content = (string) $response->getContent();
        foreach ($markers as $marker) {
            $this->assertStringNotContainsString($marker, $content);
        }

        $decoded = html_entity_decode($content, ENT_QUOTES, 'UTF-8');

        // Verifica que los valores escalares y nulos legítimos permanecen intactos para Vue
        $this->assertStringContainsString('valida@odontologia.test', $decoded);
        $this->assertStringContainsString('Camila', $decoded);
        $this->assertStringContainsString('Duarte', $decoded);
        $this->assertStringContainsString('5556667', $decoded);
        $this->assertStringContainsString('Paraguay', $decoded);
        $this->assertStringContainsString('"rol_id":null', $decoded);
        $this->assertStringContainsString('"direccion":null', $decoded);
        $this->assertStringContainsString('"activo":false', $decoded);
    }

    public function test_update_password_handles_omitted_empty_whitespace_only_and_exterior_spaces_without_trimming(): void
    {
        $this->createAuthenticatedAdmin();

        $capturedPayloads = [];
        Http::fake([
            self::API_USUARIOS_URL => function (Request $request) use (&$capturedPayloads) {
                $capturedPayloads[] = ['op' => 'store', 'data' => $request->data()];

                return Http::response(['id' => 40, 'email' => 'espacios@odontologia.test'], 201);
            },
            self::API_USUARIOS_URL.'/40' => function (Request $request) use (&$capturedPayloads) {
                $capturedPayloads[] = ['op' => 'update', 'data' => $request->data()];

                return Http::response(['id' => 40, 'email' => 'espacios@odontologia.test'], 200);
            },
        ]);

        // 1. Update con password omitida -> válido, no incluye password
        $this->from(route('admin.usuario.index'))
            ->patch(route('admin.usuario.update', '40'), ['email' => 'espacios@odontologia.test'])
            ->assertRedirect(route('admin.usuario.index'))
            ->assertSessionHasNoErrors();

        // 2. Update con password vacía '' -> válido por contrato opcional, no incluye password
        $this->from(route('admin.usuario.index'))
            ->patch(route('admin.usuario.update', '40'), [
                'email' => 'espacios@odontologia.test',
                'password' => '',
            ])
            ->assertRedirect(route('admin.usuario.index'))
            ->assertSessionHasNoErrors();

        // 3. Update con 73 espacios ASCII -> RECHAZADO con error en campo password, NO llama a API
        $this->from(route('admin.usuario.index'))
            ->patch(route('admin.usuario.update', '40'), [
                'email' => 'espacios@odontologia.test',
                'password' => str_repeat(' ', 73),
            ])
            ->assertRedirect(route('admin.usuario.index'))
            ->assertSessionHasErrors('password');

        // 4. Update con 3 espacios ASCII -> RECHAZADO con error en campo password, NO llama a API
        $this->from(route('admin.usuario.index'))
            ->patch(route('admin.usuario.update', '40'), [
                'email' => 'espacios@odontologia.test',
                'password' => '   ',
            ])
            ->assertRedirect(route('admin.usuario.index'))
            ->assertSessionHasErrors('password');

        // 5. Update con 73 bytes UTF-8 multibyte -> RECHAZADO, NO llama a API
        $this->from(route('admin.usuario.index'))
            ->patch(route('admin.usuario.update', '40'), [
                'email' => 'espacios@odontologia.test',
                'password' => str_repeat('á', 37), // 74 bytes UTF-8
            ])
            ->assertRedirect(route('admin.usuario.index'))
            ->assertSessionHasErrors('password');

        // 6. Contraseña válida con espacios exteriores -> ACEPTADA y enviada intacta (sin trim) en store y update
        $passwordWithSpaces = '  ClaveSegura 2026!  ';
        $this->from(route('admin.usuario.index'))
            ->post(route('admin.usuario.store'), [
                'email' => 'espacios@odontologia.test',
                'password' => $passwordWithSpaces,
                'persona_id' => 3,
            ])
            ->assertRedirect(route('admin.usuario.index'))
            ->assertSessionHasNoErrors();

        $this->from(route('admin.usuario.index'))
            ->patch(route('admin.usuario.update', '40'), [
                'email' => 'espacios@odontologia.test',
                'password' => $passwordWithSpaces,
            ])
            ->assertRedirect(route('admin.usuario.index'))
            ->assertSessionHasNoErrors();

        // Solo las 4 peticiones válidas (2 opcionales sin password + 1 store + 1 update con password intacta) llegaron a la API
        $this->assertCount(4, $capturedPayloads);
        $this->assertArrayNotHasKey('password', $capturedPayloads[0]['data']);
        $this->assertArrayNotHasKey('password', $capturedPayloads[1]['data']);
        $this->assertSame($passwordWithSpaces, $capturedPayloads[2]['data']['password']);
        $this->assertSame($passwordWithSpaces, $capturedPayloads[3]['data']['password']);
    }
}

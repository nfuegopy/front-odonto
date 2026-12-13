<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Models\User;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\SessionManager;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;
use Throwable;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const API_BASE_URL = 'http://api-seguro.test';
    private const API_LOGIN_URL = 'http://api-seguro.test/auth/login';
    // V1-7a: el login consulta los roles de plataforma activos en /auth/me.
    private const API_ME_URL = 'http://api-seguro.test/auth/me';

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
            'services.api_seguro.url' => self::API_BASE_URL,
        ]);

        if (
            config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || config('session.driver') !== 'array'
            || config('cache.default') !== 'array'
            || config('mail.default') !== 'array'
        ) {
            $this->fail('El aislamiento en memoria (SQLite :memory:, session/cache/mail array) no está activo antes de migrar.');
        }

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
            $this->fail('Se detectó configuración cacheada antes del arranque de pruebas. No se abrirán ni migrarán bases de datos.');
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

        foreach (['.env', '.env.testing'] as $envFile) {
            $filePath = $realDir.DIRECTORY_SEPARATOR.$envFile;
            if (is_file($filePath) && ! is_link($filePath)) {
                unlink($filePath);
            }
        }

        rmdir($realDir);
    }

    /**
     * @param   list<string>  $keys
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

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validApiPayload(array $overrides = []): array
    {
        return array_replace_recursive([
            'access_token' => 'jwt-simulated-token-admin-987654',
            'user' => [
                'id' => 42,
                'nombre' => 'María',
                'apellido' => 'Gómez',
                'email' => 'admin@odontologia.test',
                'rol' => [
                    'id' => 1,
                    'nombre' => 'Administrador',
                ],
            ],
        ], $overrides);
    }

    public function test_login_screen_can_be_rendered_in_isolated_environment(): void
    {
        $this->assertFalse($this->app->configurationIsCached());
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertSame('array', config('session.driver'));
        $this->assertSame('array', config('cache.default'));
        $this->assertSame('array', config('mail.default'));

        $response = $this->get('/login');

        $response->assertStatus(200);
        Http::assertNothingSent();
    }

    public function test_admin_user_can_authenticate_successfully(): void
    {
        $payload = $this->validApiPayload();

        Http::fake([
            self::API_LOGIN_URL => Http::response($payload, 200),
            self::API_ME_URL => Http::response(['platform_roles' => []], 200),
        ]);

        $this->get('/login')->assertStatus(200);
        $sessionIdBeforeLogin = session()->getId();
        $this->assertNotEmpty($sessionIdBeforeLogin);

        $response = $this->post('/login', [
            'email' => 'admin@odontologia.test',
            'password' => 'ClaveSegura123!',
        ]);

        $sessionIdAfterLogin = session()->getId();
        $this->assertNotEmpty($sessionIdAfterLogin);
        $this->assertNotSame($sessionIdBeforeLogin, $sessionIdAfterLogin);

        Http::assertSentCount(2);
        Http::assertSent(function (Request $request): bool {
            return $request->url() === self::API_LOGIN_URL
                && $request->method() === 'POST'
                && $request['email'] === 'admin@odontologia.test'
                && $request['password'] === 'ClaveSegura123!';
        });

        $this->assertAuthenticated('web');
        $response->assertRedirect(route('dashboard', absolute: false));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('api_token', 'jwt-simulated-token-admin-987654');
        $response->assertSessionHas('user_from_api', $payload['user'] + ['platform_roles' => [], 'memberships' => []]);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@odontologia.test',
            'name' => 'María Gómez',
        ]);
    }

    public function test_users_cannot_authenticate_with_invalid_credentials(): void
    {
        Http::fake([
            self::API_LOGIN_URL => Http::response([
                'statusCode' => 401,
                'message' => 'Credenciales inválidas',
            ], 401),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'admin@odontologia.test',
            'password' => 'clave-incorrecta',
        ]);

        Http::assertSentCount(1);
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => trans('auth.failed'),
        ]);
        $this->assertGuest('web');
        $response->assertSessionMissing('api_token');
        $response->assertSessionMissing('user_from_api');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_non_admin_user_cannot_authenticate(): void
    {
        $payload = $this->validApiPayload([
            'user' => [
                'email' => 'odontologo@odontologia.test',
                'rol' => [
                    'id' => 2,
                    'nombre' => 'Odontologo',
                ],
            ],
        ]);

        Http::fake([
            self::API_LOGIN_URL => Http::response($payload, 200),
            // Sin rol de plataforma activo según la API.
            self::API_ME_URL => Http::response(['platform_roles' => []], 200),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'odontologo@odontologia.test',
            'password' => 'ClaveSegura123!',
        ]);

        Http::assertSentCount(2);
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => AuthenticatedSessionController::SIN_ACCESO,
        ]);
        $this->assertGuest('web');
        $response->assertSessionMissing('api_token');
        $response->assertSessionMissing('user_from_api');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_fails_when_api_is_disconnected(): void
    {
        $attemptedUrls = [];

        Http::fake([
            self::API_LOGIN_URL => function (Request $request) use (&$attemptedUrls) {
                $attemptedUrls[] = $request->url();

                throw new ConnectionException('No se pudo conectar al host remoto');
            },
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'admin@odontologia.test',
            'password' => 'ClaveSegura123!',
        ]);

        $this->assertSame([self::API_LOGIN_URL], $attemptedUrls);
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => 'El servicio de autenticación no está disponible. Intente nuevamente más tarde.',
        ]);
        $this->assertGuest('web');
        $response->assertSessionMissing('api_token');
        $response->assertSessionMissing('user_from_api');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_fails_when_api_returns_http_5xx(): void
    {
        $email = 'admin@odontologia.test';
        $throttleKey = Str::transliterate(Str::lower($email).'|127.0.0.1');

        Http::fake([
            self::API_LOGIN_URL => Http::sequence()
                ->push([
                    'statusCode' => 500,
                    'message' => 'Internal Server Error',
                ], 500)
                ->push([
                    'statusCode' => 503,
                    'message' => 'Service Unavailable',
                ], 503),
        ]);

        $this->assertSame(0, RateLimiter::attempts($throttleKey));

        $response = $this->from('/login')->post('/login', [
            'email' => $email,
            'password' => 'ClaveSegura123!',
        ]);

        Http::assertSentCount(1);
        $this->assertSame(0, RateLimiter::attempts($throttleKey));
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest('web');
        $response->assertSessionMissing('api_token');
        $response->assertSessionMissing('user_from_api');
        $this->assertDatabaseCount('users', 0);

        RateLimiter::hit($throttleKey);
        RateLimiter::hit($throttleKey);
        $this->assertSame(2, RateLimiter::attempts($throttleKey));

        $secondResponse = $this->from('/login')->post('/login', [
            'email' => $email,
            'password' => 'ClaveSegura123!',
        ]);

        Http::assertSentCount(2);
        $this->assertSame(2, RateLimiter::attempts($throttleKey));
        $secondResponse->assertRedirect('/login');
        $secondResponse->assertSessionHasErrors('email');
        $this->assertGuest('web');
        $secondResponse->assertSessionMissing('api_token');
        $secondResponse->assertSessionMissing('user_from_api');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_fails_when_api_returns_invalid_non_json_body(): void
    {
        Http::fake([
            self::API_LOGIN_URL => Http::response('<<<INVALID_JSON_PAYLOAD>>>', 200, [
                'Content-Type' => 'application/json',
            ]),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'admin@odontologia.test',
            'password' => 'ClaveSegura123!',
        ]);

        Http::assertSentCount(1);
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => 'No se pudo completar el inicio de sesión. Intente nuevamente más tarde.',
        ]);
        $this->assertGuest('web');
        $response->assertSessionMissing('api_token');
        $response->assertSessionMissing('user_from_api');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_fails_when_api_response_is_missing_token(): void
    {
        $payload = $this->validApiPayload();
        unset($payload['access_token']);

        Http::fake([
            self::API_LOGIN_URL => Http::response($payload, 200),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'admin@odontologia.test',
            'password' => 'ClaveSegura123!',
        ]);

        Http::assertSentCount(1);
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => 'No se pudo completar el inicio de sesión. Intente nuevamente más tarde.',
        ]);
        $this->assertGuest('web');
        $response->assertSessionMissing('api_token');
        $response->assertSessionMissing('user_from_api');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_fails_when_api_response_is_missing_role(): void
    {
        $payload = $this->validApiPayload();
        unset($payload['user']['rol']);

        Http::fake([
            self::API_LOGIN_URL => Http::response($payload, 200),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'admin@odontologia.test',
            'password' => 'ClaveSegura123!',
        ]);

        Http::assertSentCount(1);
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => 'No se pudo completar el inicio de sesión. Intente nuevamente más tarde.',
        ]);
        $this->assertGuest('web');
        $response->assertSessionMissing('api_token');
        $response->assertSessionMissing('user_from_api');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_users_can_logout_locally_cleaning_and_invalidating_session(): void
    {
        Http::fake();

        $user = User::factory()->create([
            'email' => 'admin@odontologia.test',
        ]);

        $initialCsrfToken = 'csrf-token-antes-de-logout';

        $this->actingAs($user)
            ->withSession([
                '_token' => $initialCsrfToken,
                'api_token' => 'jwt-activo-para-eliminar',
                'user_from_api' => ['id' => 42, 'email' => 'admin@odontologia.test'],
                'menu_grupos' => ['configuracion', 'usuarios'],
                'custom_session_marker' => 'debe-invalidarse',
            ])
            ->get('/login');

        $sessionIdBeforeLogout = session()->getId();
        $this->assertNotEmpty($sessionIdBeforeLogout);

        $response = $this->actingAs($user)->post('/logout', [
            '_token' => $initialCsrfToken,
        ]);

        $sessionIdAfterLogout = session()->getId();
        $this->assertNotEmpty($sessionIdAfterLogout);
        $this->assertNotSame($sessionIdBeforeLogout, $sessionIdAfterLogout);

        Http::assertNothingSent();
        $this->assertGuest('web');
        $response->assertRedirect('/');
        $response->assertSessionMissing('api_token');
        $response->assertSessionMissing('user_from_api');
        $response->assertSessionMissing('menu_grupos');
        $response->assertSessionMissing('custom_session_marker');
        $this->assertNotSame($initialCsrfToken, session()->token());
        $this->assertNotEmpty(session()->token());
    }

    public function test_login_accepts_empty_nombre_and_apellido_strings(): void
    {
        $payload = $this->validApiPayload([
            'user' => [
                'nombre' => '',
                'apellido' => '',
            ],
        ]);

        Http::fake([
            self::API_LOGIN_URL => Http::response($payload, 200),
            self::API_ME_URL => Http::response(['platform_roles' => []], 200),
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@odontologia.test',
            'password' => 'ClaveSegura123!',
        ]);

        $this->assertAuthenticated('web');
        $response->assertRedirect(route('dashboard', absolute: false));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('api_token', 'jwt-simulated-token-admin-987654');
        $response->assertSessionHas('user_from_api', $payload['user'] + ['platform_roles' => [], 'memberships' => []]);
        $this->assertDatabaseHas('users', [
            'email' => 'admin@odontologia.test',
        ]);
    }

    public function test_login_rejects_payloads_with_invalid_types_before_authenticating(): void
    {
        $missingNombre = $this->validApiPayload();
        unset($missingNombre['user']['nombre']);

        $missingApellido = $this->validApiPayload();
        unset($missingApellido['user']['apellido']);

        $invalidPayloads = [
            $this->validApiPayload(['access_token' => 123456]),
            $this->validApiPayload(['user' => ['id' => 0]]),
            $this->validApiPayload(['user' => ['id' => ['invalido']]]),
            $this->validApiPayload(['user' => ['email' => 'formato-invalido']]),
            $this->validApiPayload(['user' => ['nombre' => 123]]),
            $this->validApiPayload(['user' => ['nombre' => null]]),
            $this->validApiPayload(['user' => ['apellido' => ['invalido']]]),
            $this->validApiPayload(['user' => ['rol' => 'Administrador']]),
            $this->validApiPayload(['user' => ['rol' => ['nombre' => 999]]]),
            $missingNombre,
            $missingApellido,
        ];

        $sequence = Http::sequence();
        foreach ($invalidPayloads as $payload) {
            $sequence->push($payload, 200);
        }

        Http::fake([
            self::API_LOGIN_URL => $sequence,
        ]);

        foreach ($invalidPayloads as $index => $invalidPayload) {
            $email = "admin{$index}@odontologia.test";

            $response = $this->from('/login')->post('/login', [
                'email' => $email,
                'password' => 'ClaveSegura123!',
            ]);

            $response->assertRedirect('/login');
            $response->assertSessionHasErrors([
                'email' => 'No se pudo completar el inicio de sesión. Intente nuevamente más tarde.',
            ]);
            $this->assertGuest('web');
            $response->assertSessionMissing('api_token');
            $response->assertSessionMissing('user_from_api');
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_logs_omit_sensitive_data_and_rate_limiter_increments_and_clears(): void
    {
        $email = 'admin.auditoria@odontologia.test';
        $password = 'ContrasenaSecretaAuditoria99!';
        $token = 'jwt-token-confidencial-no-loguear-777';
        $apiUserId = 987654321;
        $throttleKey = Str::transliterate(Str::lower($email).'|127.0.0.1');

        $loggedEntries = [];
        Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$loggedEntries): void {
            $loggedEntries[] = [
                'level' => $event->level,
                'message' => $event->message,
                'context' => $event->context,
            ];
        });

        $validSuccessPayload = $this->validApiPayload([
            'access_token' => $token,
            'user' => [
                'id' => $apiUserId,
                'nombre' => 'NombrePayloadSecreto',
                'apellido' => 'ApellidoPayloadSecreto',
                'email' => $email,
                'rol' => [
                    'id' => 1,
                    'nombre' => 'Administrador',
                ],
            ],
        ]);

        Http::fake([
            self::API_LOGIN_URL => Http::sequence()
                ->push(['message' => 'Unauthorized'], 401)
                ->push($validSuccessPayload, 200),
        ]);

        $this->assertSame(0, RateLimiter::attempts($throttleKey));

        $failedResponse = $this->from('/login')->post('/login', [
            'email' => $email,
            'password' => $password,
        ]);

        $failedResponse->assertRedirect('/login');
        $this->assertGuest('web');
        $this->assertSame(1, RateLimiter::attempts($throttleKey));

        $successResponse = $this->post('/login', [
            'email' => $email,
            'password' => $password,
        ]);

        $successResponse->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated('web');
        $this->assertSame(0, RateLimiter::attempts($throttleKey));

        $this->assertNotEmpty($loggedEntries);
        $serializedLogs = json_encode($loggedEntries, JSON_UNESCAPED_UNICODE);
        $this->assertIsString($serializedLogs);

        $this->assertStringNotContainsString($email, $serializedLogs);
        $this->assertStringNotContainsString($password, $serializedLogs);
        $this->assertStringNotContainsString($token, $serializedLogs);
        $this->assertStringNotContainsString((string) $apiUserId, $serializedLogs);
        $this->assertStringNotContainsString('NombrePayloadSecreto', $serializedLogs);
        $this->assertStringNotContainsString('ApellidoPayloadSecreto', $serializedLogs);
    }

    private function createFailingSessionStore(): Store
    {
        return new class('array', new ArraySessionHandler(120)) extends Store
        {
            public ?string $failOnceOnPutKey = null;
            public int $failOnGuardMigrateCount = 0;
            public int $failOnRegenerateCount = 0;
            public int $putFailureCount = 0;
            public int $guardMigrateCalls = 0;
            public int $guardMigrateFailureCount = 0;
            public int $controllerRegenerateCalls = 0;
            public int $controllerRegenerateFailureCount = 0;
            public int $guardMigrateCallsAtLastFailure = 0;
            public int $controllerRegenerateCallsAtLastFailure = 0;
            public ?string $lastFailureSite = null;
            private bool $inRegenerate = false;
            private bool $inInvalidate = false;

            public function resetStepMetrics(): void
            {
                $this->guardMigrateCalls = 0;
                $this->controllerRegenerateCalls = 0;
                $this->guardMigrateCallsAtLastFailure = 0;
                $this->controllerRegenerateCallsAtLastFailure = 0;
                $this->lastFailureSite = null;
            }

            public function put($key, $value = null): void
            {
                $targetKey = $this->failOnceOnPutKey;
                if ($targetKey !== null) {
                    if (is_array($key) && array_key_exists($targetKey, $key)) {
                        foreach ($key as $k => $v) {
                            if ($k === $targetKey) {
                                $this->failOnceOnPutKey = null;
                                $this->putFailureCount++;
                                $this->guardMigrateCallsAtLastFailure = $this->guardMigrateCalls;
                                $this->controllerRegenerateCallsAtLastFailure = $this->controllerRegenerateCalls;
                                $this->lastFailureSite = 'session_put:'.$targetKey;
                                throw new RuntimeException('Fallo controlado al escribir clave en sesión');
                            }

                            parent::put($k, $v);
                        }

                        return;
                    }

                    if ($key === $targetKey) {
                        $this->failOnceOnPutKey = null;
                        $this->putFailureCount++;
                        $this->guardMigrateCallsAtLastFailure = $this->guardMigrateCalls;
                        $this->controllerRegenerateCallsAtLastFailure = $this->controllerRegenerateCalls;
                        $this->lastFailureSite = 'session_put:'.$targetKey;
                        throw new RuntimeException('Fallo controlado al escribir clave en sesión');
                    }
                }

                parent::put($key, $value);
            }

            public function migrate($destroy = false): bool
            {
                if (! $this->inRegenerate && ! $this->inInvalidate) {
                    $this->guardMigrateCalls++;

                    if ($this->failOnGuardMigrateCount > 0) {
                        $this->failOnGuardMigrateCount--;
                        $this->guardMigrateFailureCount++;
                        $this->guardMigrateCallsAtLastFailure = $this->guardMigrateCalls;
                        $this->controllerRegenerateCallsAtLastFailure = $this->controllerRegenerateCalls;
                        $this->lastFailureSite = 'guard_login_migrate';
                        throw new RuntimeException('Fallo controlado durante login del guard');
                    }
                }

                return parent::migrate($destroy);
            }

            public function regenerate($destroy = false): bool
            {
                // Laravel 12.77+: SessionGuard::updateSession() llama regenerate(true)
                // (además de migrate(true)) para rotar el token CSRF al iniciar sesión.
                if ($destroy === true && ! $this->inInvalidate) {
                    $this->guardMigrateCalls++;

                    if ($this->failOnGuardMigrateCount > 0) {
                        $this->failOnGuardMigrateCount--;
                        $this->guardMigrateFailureCount++;
                        $this->guardMigrateCallsAtLastFailure = $this->guardMigrateCalls;
                        $this->controllerRegenerateCallsAtLastFailure = $this->controllerRegenerateCalls;
                        $this->lastFailureSite = 'guard_login_migrate';
                        throw new RuntimeException('Fallo controlado durante login del guard');
                    }

                    $this->inRegenerate = true;
                    try {
                        return parent::regenerate($destroy);
                    } finally {
                        $this->inRegenerate = false;
                    }
                }

                $this->controllerRegenerateCalls++;

                if ($this->failOnRegenerateCount > 0) {
                    $this->failOnRegenerateCount--;
                    $this->controllerRegenerateFailureCount++;
                    $this->guardMigrateCallsAtLastFailure = $this->guardMigrateCalls;
                    $this->controllerRegenerateCallsAtLastFailure = $this->controllerRegenerateCalls;
                    $this->lastFailureSite = 'controller_regenerate';
                    throw new RuntimeException('Fallo controlado al regenerar sesión');
                }

                $this->inRegenerate = true;
                try {
                    return parent::regenerate($destroy);
                } finally {
                    $this->inRegenerate = false;
                }
            }

            public function invalidate(): bool
            {
                $this->inInvalidate = true;
                try {
                    return parent::invalidate();
                } finally {
                    $this->inInvalidate = false;
                }
            }
        };
    }

    private function installFailingSessionStore(Store $failingStore): void
    {
        $this->app->singleton('session', function (Application $app) use ($failingStore): SessionManager {
            return new class($app, $failingStore) extends SessionManager
            {
                public function __construct(Application $app, private readonly Store $store)
                {
                    parent::__construct($app);
                }

                protected function buildSession($handler): Store
                {
                    if (! $handler instanceof \SessionHandlerInterface) {
                        throw new RuntimeException('El handler de sesión debe implementar SessionHandlerInterface.');
                    }

                    return $this->store;
                }
            };
        });

        $this->app->instance('session.store', $failingStore);
        $this->app->forgetInstance(StartSession::class);
        Session::clearResolvedInstances();

        $guard = $this->app['auth']->guard('web');
        if (method_exists($guard, 'setSession')) {
            $guard->setSession($failingStore);
        }

        $this->assertInstanceOf(\SessionHandlerInterface::class, $failingStore->getHandler());
        $this->assertSame($failingStore, Session::driver());
        $this->assertSame($failingStore, $this->app['session']->driver());
        $this->assertSame($failingStore, $this->app['session.store']);
        $this->assertSame($failingStore, $this->app['auth']->guard('web')->getSession());
        $this->assertSame(
            $failingStore,
            $this->app->make(StartSession::class)->getSession(HttpRequest::create('/login'))
        );
    }

    public function test_controlled_failures_leave_no_partial_auth_or_tokens_for_guest(): void
    {
        $payload = $this->validApiPayload();

        Http::fake([
            self::API_LOGIN_URL => Http::sequence()
                ->push($payload, 200)
                ->push($payload, 200)
                ->push($payload, 200)
                ->push($payload, 200),
        ]);

        $failingStore = $this->createFailingSessionStore();
        $this->installFailingSessionStore($failingStore);

        // 1. Fallo controlado de escritura local de usuario (User::creating)
        $failUserWriteOnce = true;
        $userCreatingFailureCount = 0;
        User::creating(function () use (&$failUserWriteOnce, &$userCreatingFailureCount): void {
            if ($failUserWriteOnce) {
                $failUserWriteOnce = false;
                $userCreatingFailureCount++;
                throw new RuntimeException('Fallo controlado al crear usuario local');
            }
        });

        $failingStore->resetStepMetrics();

        try {
            $responseWrite = $this->from('/login')->post('/login', [
                'email' => 'admin@odontologia.test',
                'password' => 'ClaveSegura123!',
            ]);
        } finally {
            User::flushEventListeners();
        }

        $this->assertFalse($failUserWriteOnce);
        $this->assertSame(1, $userCreatingFailureCount);
        $this->assertNull($failingStore->lastFailureSite);
        $this->assertDatabaseCount('users', 0);
        $responseWrite->assertRedirect('/login');
        $responseWrite->assertSessionHasErrors('email');
        $this->assertGuest('web');
        $responseWrite->assertSessionMissing('api_token');
        $responseWrite->assertSessionMissing('user_from_api');

        // 2. Fallo controlado durante login del guard (antes de regenerate final del controlador)
        $failingStore->resetStepMetrics();
        $failingStore->failOnGuardMigrateCount = 1;

        $responseGuardLogin = $this->from('/login')->post('/login', [
            'email' => 'admin@odontologia.test',
            'password' => 'ClaveSegura123!',
        ]);

        $this->assertSame(0, $failingStore->failOnGuardMigrateCount);
        $this->assertSame(1, $failingStore->guardMigrateFailureCount);
        $this->assertSame('guard_login_migrate', $failingStore->lastFailureSite);
        $this->assertSame(1, $failingStore->guardMigrateCallsAtLastFailure);
        $this->assertSame(0, $failingStore->controllerRegenerateCallsAtLastFailure);
        // Comportamiento actual: firstOrCreate ya persistió el usuario antes del fallo de sesión en guard
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', [
            'email' => 'admin@odontologia.test',
            'name' => 'María Gómez',
        ]);
        $responseGuardLogin->assertRedirect('/login');
        $responseGuardLogin->assertSessionHasErrors('email');
        $this->assertGuest('web');
        $responseGuardLogin->assertSessionMissing('api_token');
        $responseGuardLogin->assertSessionMissing('user_from_api');

        // 3. Fallo controlado al escribir contexto en sesión tras Auth::login
        $failingStore->resetStepMetrics();
        $failingStore->failOnceOnPutKey = 'user_from_api';

        $responseSessionPut = $this->from('/login')->post('/login', [
            'email' => 'admin@odontologia.test',
            'password' => 'ClaveSegura123!',
        ]);

        $this->assertNull($failingStore->failOnceOnPutKey);
        $this->assertSame(1, $failingStore->putFailureCount);
        $this->assertSame('session_put:user_from_api', $failingStore->lastFailureSite);
        $this->assertSame(1, $failingStore->guardMigrateCallsAtLastFailure);
        $this->assertSame(0, $failingStore->controllerRegenerateCallsAtLastFailure);
        $this->assertDatabaseCount('users', 1);
        $responseSessionPut->assertRedirect('/login');
        $responseSessionPut->assertSessionHasErrors('email');
        $this->assertGuest('web');
        $responseSessionPut->assertSessionMissing('api_token');
        $responseSessionPut->assertSessionMissing('user_from_api');

        // 4. Fallo controlado durante regenerate final del controlador
        $failingStore->resetStepMetrics();
        $failingStore->failOnRegenerateCount = 1;

        $responseRegenerate = $this->from('/login')->post('/login', [
            'email' => 'admin@odontologia.test',
            'password' => 'ClaveSegura123!',
        ]);

        $this->assertSame(0, $failingStore->failOnRegenerateCount);
        $this->assertSame(1, $failingStore->controllerRegenerateFailureCount);
        $this->assertSame('controller_regenerate', $failingStore->lastFailureSite);
        $this->assertSame(1, $failingStore->guardMigrateCallsAtLastFailure);
        $this->assertSame(1, $failingStore->controllerRegenerateCallsAtLastFailure);
        $this->assertDatabaseCount('users', 1);
        $responseRegenerate->assertRedirect('/login');
        $responseRegenerate->assertSessionHasErrors([
            'email' => 'No se pudo completar el inicio de sesión. Intente nuevamente más tarde.',
        ]);
        $this->assertGuest('web');
        $responseRegenerate->assertSessionMissing('api_token');
        $responseRegenerate->assertSessionMissing('user_from_api');
        Http::assertSentCount(4);
    }

    public function test_controlled_failure_preserves_previous_identity_and_context_for_authenticated_user(): void
    {
        $previousUser = User::factory()->create([
            'email' => 'admin.previo@odontologia.test',
            'name' => 'Admin Previo',
        ]);

        $previousApiUser = [
            'id' => 7,
            'nombre' => 'Admin',
            'apellido' => 'Previo',
            'email' => 'admin.previo@odontologia.test',
            'rol' => ['id' => 1, 'nombre' => 'Administrador'],
        ];

        $failingStore = $this->createFailingSessionStore();
        $this->installFailingSessionStore($failingStore);

        $this->actingAs($previousUser, 'web')
            ->withSession([
                'api_token' => 'jwt-token-previo-valido',
                'user_from_api' => $previousApiUser,
                'menu_grupos' => ['usuarios', 'auditoria'],
            ])
            ->get('/login');

        $sessionIdBefore = session()->getId();
        $this->assertNotEmpty($sessionIdBefore);
        $this->assertDatabaseCount('users', 1);

        $newAdminPayload = $this->validApiPayload([
            'access_token' => 'jwt-token-nuevo-fallido',
            'user' => [
                'id' => 99,
                'email' => 'nuevo.admin@odontologia.test',
            ],
        ]);

        Http::fake([
            self::API_LOGIN_URL => Http::sequence()
                ->push($newAdminPayload, 200)
                ->push($newAdminPayload, 200),
        ]);

        // 1. Fallo controlado durante login del guard con usuario previo autenticado
        $failingStore->resetStepMetrics();
        $failingStore->failOnGuardMigrateCount = 1;

        $responseGuardFailure = $this->withoutMiddleware(RedirectIfAuthenticated::class)
            ->actingAs($previousUser, 'web')
            ->from('/login')
            ->post('/login', [
                'email' => 'nuevo.admin@odontologia.test',
                'password' => 'ClaveSegura123!',
            ]);

        $this->assertSame(0, $failingStore->failOnGuardMigrateCount);
        $this->assertSame(1, $failingStore->guardMigrateFailureCount);
        $this->assertSame('guard_login_migrate', $failingStore->lastFailureSite);
        $this->assertSame(1, $failingStore->guardMigrateCallsAtLastFailure);
        $this->assertSame(0, $failingStore->controllerRegenerateCallsAtLastFailure);
        // Comportamiento actual: firstOrCreate persiste nuevo.admin@odontologia.test antes del fallo de sesión
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseHas('users', ['email' => 'admin.previo@odontologia.test']);
        $this->assertDatabaseHas('users', ['email' => 'nuevo.admin@odontologia.test']);
        $responseGuardFailure->assertRedirect('/login');
        $responseGuardFailure->assertSessionHasErrors([
            'email' => 'No se pudo completar el inicio de sesión. Intente nuevamente más tarde.',
        ]);
        $this->assertAuthenticatedAs($previousUser, 'web');
        $responseGuardFailure->assertSessionHas('api_token', 'jwt-token-previo-valido');
        $responseGuardFailure->assertSessionHas('user_from_api', $previousApiUser);
        $responseGuardFailure->assertSessionHas('menu_grupos', ['usuarios', 'auditoria']);

        // 2. Fallo controlado durante regenerate final del controlador con usuario previo autenticado
        $failingStore->resetStepMetrics();
        $failingStore->failOnRegenerateCount = 1;

        $responseRegenerateFailure = $this->withoutMiddleware(RedirectIfAuthenticated::class)
            ->actingAs($previousUser, 'web')
            ->from('/login')
            ->post('/login', [
                'email' => 'nuevo.admin@odontologia.test',
                'password' => 'ClaveSegura123!',
            ]);

        $this->assertSame(0, $failingStore->failOnRegenerateCount);
        $this->assertSame(1, $failingStore->controllerRegenerateFailureCount);
        $this->assertSame('controller_regenerate', $failingStore->lastFailureSite);
        $this->assertSame(1, $failingStore->guardMigrateCallsAtLastFailure);
        $this->assertSame(1, $failingStore->controllerRegenerateCallsAtLastFailure);
        $this->assertDatabaseCount('users', 2);
        $responseRegenerateFailure->assertRedirect('/login');
        $responseRegenerateFailure->assertSessionHasErrors([
            'email' => 'No se pudo completar el inicio de sesión. Intente nuevamente más tarde.',
        ]);
        $this->assertAuthenticatedAs($previousUser, 'web');
        $responseRegenerateFailure->assertSessionHas('api_token', 'jwt-token-previo-valido');
        $responseRegenerateFailure->assertSessionHas('user_from_api', $previousApiUser);
        $responseRegenerateFailure->assertSessionHas('menu_grupos', ['usuarios', 'auditoria']);
        Http::assertSentCount(2);
    }
}



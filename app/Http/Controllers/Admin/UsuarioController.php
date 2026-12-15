<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiHelper;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response as HttpClientResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class UsuarioController extends Controller
{
    private const MAX_PASSWORD_UTF8_BYTES = 72;

    /**
     * Esquema tipado de campos escalares públicos permitidos para Usuario.
     *
     * @var array<string, string>
     */
    private const PUBLIC_USUARIO_SCALAR_SCHEMA = [
        'id'                => 'int',
        'email'             => 'string',
        'persona_id'        => 'int',
        'rol_id'            => 'int|null',
        'fecha_creacion'    => 'string|null',
        'account_status'    => 'string',
        'email_verified_at' => 'string|null',
        'activo'            => 'bool',
        'es_temporal'       => 'bool',
    ];

    private const PUBLIC_ROL_SCHEMA = [
        'id'          => 'int',
        'nombre'      => 'string',
        'descripcion' => 'string|null',
    ];

    private const PUBLIC_TIPO_DOCUMENTO_SCHEMA = [
        'id'     => 'int',
        'nombre' => 'string',
        'codigo' => 'string',
    ];

    private const PUBLIC_PAIS_SCHEMA = [
        'id'                => 'int',
        'nombre'            => 'string',
        'codigo_iso'        => 'string',
        'codigo_aplicacion' => 'string',
        'codigo_oficial'    => 'string|null',
    ];

    private const PUBLIC_DEPARTAMENTO_SCHEMA = [
        'id'                => 'int',
        'nombre'            => 'string',
        'pais_id'           => 'int',
        'codigo_aplicacion' => 'string',
        'codigo_oficial'    => 'string|null',
    ];

    private const PUBLIC_CIUDAD_SCHEMA = [
        'id'                => 'int',
        'nombre'            => 'string',
        'departamento_id'   => 'int',
        'codigo_aplicacion' => 'string',
        'codigo_oficial'    => 'string|null',
    ];

    private const PUBLIC_PERSONA_SCHEMA = [
        'id'        => 'int',
        'nombre'    => 'string',
        'apellido'  => 'string',
        'telefono'  => 'string|null',
        'direccion' => 'string|null',
        'ciudad_id' => 'int|null',
    ];

    private const PUBLIC_DOCUMENTO_SCHEMA = [
        'id'                => 'int',
        'numero'            => 'string',
        'fecha_vencimiento' => 'string|null',
        'persona_id'        => 'int',
        'tipo_documento_id' => 'int',
    ];

    public function index(): Response
    {
        try {
            $usuarios = ApiHelper::getAsUser('/usuarios', ['limit' => 100])->json();
            $roles = ApiHelper::getAsUser('/roles')->json();
            $tiposDoc = ApiHelper::getAsUser('/tipos-documento')->json();
        } catch (RequestException $e) {
            Log::warning('Usuarios: la API rechazó la consulta del listado.', [
                'status' => $e->response?->status(),
            ]);
            $usuarios = ['data' => []];
            $roles = [];
            $tiposDoc = [];
        } catch (ConnectionException $e) {
            Log::error('Usuarios: no se pudo conectar con la API al consultar el listado.');
            $usuarios = ['data' => []];
            $roles = [];
            $tiposDoc = [];
        } catch (Throwable $e) {
            Log::error('Usuarios: error inesperado al consultar el listado.', [
                'exception' => get_class($e),
            ]);
            $usuarios = ['data' => []];
            $roles = [];
            $tiposDoc = [];
        }

        $rawUsuarios = is_array($usuarios['data'] ?? null)
            ? $usuarios['data']
            : (is_array($usuarios) ? $usuarios : []);

        $listaUsuarios = array_values(array_filter(array_map(
            fn ($item): ?array => is_array($item) ? $this->proyectarUsuarioPublico($item) : null,
            $rawUsuarios
        )));

        $listaRoles = is_array($roles)
            ? array_values(array_filter(array_map(
                fn ($rol): ?array => is_array($rol) ? $this->proyectarRolPublico($rol) : null,
                $roles
            )))
            : [];

        $listaTiposDoc = is_array($tiposDoc)
            ? array_values(array_filter(array_map(
                fn ($tipo): ?array => is_array($tipo) ? $this->proyectarTipoDocumentoPublico($tipo) : null,
                $tiposDoc
            )))
            : [];

        return Inertia::render('Admin/Usuario/Index', [
            'usuarios'       => $listaUsuarios,
            'roles'          => $listaRoles,
            'tiposDocumento' => $listaTiposDoc,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validatedData = $request->validate([
            'email'                                  => 'required|string|email|max:255',
            'password'                               => ['required', 'string', 'min:8', $this->reglaMaxBytesUtf8()],
            'persona_id'                             => 'nullable|integer|required_without:persona',
            'persona'                                => 'nullable|array|required_without:persona_id',
            'persona.nombre'                         => 'required_with:persona|string|max:100',
            'persona.apellido'                       => 'required_with:persona|string|max:100',
            'persona.telefono'                       => 'nullable|string|max:20',
            'persona.direccion'                      => 'nullable|string|max:255',
            'persona.ciudad_id'                      => 'nullable|integer',
            'persona.departamento_id' => 'nullable|integer|required_with:persona.ciudad_id',
            'persona.documentos'                     => 'required_with:persona|array|min:1',
            'persona.documentos.*.tipo_documento_id' => 'required_with:persona|integer',
            'persona.documentos.*.numero'            => 'required_with:persona|string|max:50',
            'persona.documentos.*.fecha_vencimiento' => 'nullable|date',
        ]);

        $payload = $this->construirPayloadCreacion($validatedData);

        try {
            ApiHelper::createAsUser('/usuarios', $payload);
        } catch (RequestException $e) {
            Log::warning('Usuarios: la API rechazó el alta de usuario.', [
                'status' => $e->response?->status(),
            ]);

            return back()->withErrors($this->construirErroresApi(
                $e->response,
                'No se pudo crear el usuario.'
            ));
        } catch (ConnectionException $e) {
            Log::error('Usuarios: no se pudo conectar con la API al crear usuario.');

            return back()->withErrors([
                'api_error' => 'El servicio de usuarios no está disponible. Intente nuevamente más tarde.',
            ]);
        } catch (Throwable $e) {
            Log::error('Usuarios: error inesperado al crear usuario.', [
                'exception' => get_class($e),
            ]);

            return back()->withErrors([
                'api_error' => 'No se pudo crear el usuario. Intente nuevamente más tarde.',
            ]);
        }

        Log::info('Usuarios: alta de usuario completada exitosamente.');

        return redirect()
            ->route('admin.usuario.index')
            ->with('flash', ['type' => 'success', 'message' => 'Usuario creado exitosamente.']);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        if (! ctype_digit($id) || (int) $id <= 0) {
            return back()->withErrors([
                'api_error' => 'Identificador de usuario inválido.',
            ]);
        }

        $validator = Validator::make($request->all(), [
            'email'      => 'sometimes|required|string|email|max:255',
            'persona_id' => 'sometimes|nullable|integer',
        ]);

        $rawPassword = $request->input('password');
        $passwordSupplied = $request->exists('password')
            && $rawPassword !== null
            && $rawPassword !== '';

        $validator->after(function ($validator) use ($passwordSupplied, $rawPassword): void {
            if (! $passwordSupplied) {
                return;
            }

            if (! is_string($rawPassword)) {
                $validator->errors()->add('password', 'La contraseña debe ser una cadena de texto.');
                return;
            }

            if (mb_strlen($rawPassword, 'UTF-8') < 8) {
                $validator->errors()->add('password', 'La contraseña debe tener al menos 8 caracteres.');
            }

            if (strlen($rawPassword) > self::MAX_PASSWORD_UTF8_BYTES) {
                $validator->errors()->add(
                    'password',
                    'La contraseña no puede superar los ' . self::MAX_PASSWORD_UTF8_BYTES . ' bytes UTF-8.'
                );
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $validatedData = $validator->validated();
        $payload = $this->construirPayloadActualizacion(
            $validatedData,
            $passwordSupplied ? $rawPassword : null
        );

        try {
            ApiHelper::updateAsUser('/usuarios', $id, $payload);
        } catch (RequestException $e) {
            Log::warning('Usuarios: la API rechazó la actualización de usuario.', [
                'status' => $e->response?->status(),
            ]);

            return back()->withErrors($this->construirErroresApi(
                $e->response,
                'No se pudo actualizar el usuario.'
            ));
        } catch (ConnectionException $e) {
            Log::error('Usuarios: no se pudo conectar con la API al actualizar usuario.');

            return back()->withErrors([
                'api_error' => 'El servicio de usuarios no está disponible. Intente nuevamente más tarde.',
            ]);
        } catch (Throwable $e) {
            Log::error('Usuarios: error inesperado al actualizar usuario.', [
                'exception' => get_class($e),
            ]);

            return back()->withErrors([
                'api_error' => 'No se pudo actualizar el usuario. Intente nuevamente más tarde.',
            ]);
        }

        Log::info('Usuarios: actualización de usuario completada exitosamente.');

        return redirect()
            ->route('admin.usuario.index')
            ->with('flash', ['type' => 'success', 'message' => 'Usuario actualizado exitosamente.']);
    }

    public function destroy(string $id): RedirectResponse
    {
        if (! ctype_digit($id) || (int) $id <= 0) {
            return back()->withErrors([
                'api_error' => 'Identificador de usuario inválido.',
            ]);
        }

        try {
            ApiHelper::deleteAsUser('/usuarios', $id);
        } catch (RequestException $e) {
            Log::warning('Usuarios: la API rechazó la eliminación de usuario.', [
                'status' => $e->response?->status(),
            ]);

            return back()->withErrors($this->construirErroresApi(
                $e->response,
                'No se pudo eliminar el usuario.'
            ));
        } catch (ConnectionException $e) {
            Log::error('Usuarios: no se pudo conectar con la API al eliminar usuario.');

            return back()->withErrors([
                'api_error' => 'El servicio de usuarios no está disponible. Intente nuevamente más tarde.',
            ]);
        } catch (Throwable $e) {
            Log::error('Usuarios: error inesperado al eliminar usuario.', [
                'exception' => get_class($e),
            ]);

            return back()->withErrors([
                'api_error' => 'No se pudo eliminar el usuario. Intente nuevamente más tarde.',
            ]);
        }

        Log::info('Usuarios: eliminación de usuario completada exitosamente.');

        return redirect()
            ->route('admin.usuario.index')
            ->with('flash', ['type' => 'success', 'message' => 'Usuario eliminado exitosamente.']);
    }

    /**
     * Regla de validación que impide superar 72 bytes UTF-8 para evitar
     * truncamiento silencioso en bcrypt.
     */
    private function reglaMaxBytesUtf8(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value)) {
                return;
            }

            if (strlen($value) > self::MAX_PASSWORD_UTF8_BYTES) {
                $fail('La contraseña no puede superar los ' . self::MAX_PASSWORD_UTF8_BYTES . ' bytes UTF-8.');
            }
        };
    }

    /**
     * Construye el payload estricto permitido por CreateUsuarioDto en la API.
     * Excluye rol_id, estados, permisos y cualquier campo no autorizado.
     *
     * @param  array<string, mixed>  $validatedData
     * @return array<string, mixed>
     */
    private function construirPayloadCreacion(array $validatedData): array
    {
        $payload = [
            'email'    => (string) $validatedData['email'],
            'password' => (string) $validatedData['password'],
        ];

        if (isset($validatedData['persona_id']) && $validatedData['persona_id'] !== '') {
            $payload['persona_id'] = (int) $validatedData['persona_id'];
        }

        if (isset($validatedData['persona']) && is_array($validatedData['persona'])) {
            $rawPersona = $validatedData['persona'];
            $documentos = [];

            foreach ($rawPersona['documentos'] ?? [] as $doc) {
                if (! is_array($doc)) {
                    continue;
                }

                $item = [
                    'tipo_documento_id' => (int) $doc['tipo_documento_id'],
                    'numero'            => (string) $doc['numero'],
                ];

                if (! empty($doc['fecha_vencimiento']) && is_string($doc['fecha_vencimiento'])) {
                    $item['fecha_vencimiento'] = $doc['fecha_vencimiento'];
                }

                $documentos[] = $item;
            }

            $personaPayload = [
                'nombre'     => (string) $rawPersona['nombre'],
                'apellido'   => (string) $rawPersona['apellido'],
                'documentos' => $documentos,
            ];

            if (isset($rawPersona['telefono']) && is_string($rawPersona['telefono']) && $rawPersona['telefono'] !== '') {
                $personaPayload['telefono'] = $rawPersona['telefono'];
            }

            if (isset($rawPersona['direccion']) && is_string($rawPersona['direccion']) && $rawPersona['direccion'] !== '') {
                $personaPayload['direccion'] = $rawPersona['direccion'];
            }

            if (isset($rawPersona['ciudad_id']) && $rawPersona['ciudad_id'] !== '') {
                $personaPayload['ciudad_id'] = (int) $rawPersona['ciudad_id'];
                $personaPayload['departamento_id'] = (int) ($rawPersona['departamento_id'] ?? 0);
            }

            $payload['persona'] = $personaPayload;
        }

        return $payload;
    }

    /**
     * Construye el payload estricto permitido por UpdateUsuarioDto en la API
     * (únicamente email, password si fue suministrado sin recortar y persona_id).
     *
     * @param  array<string, mixed>  $validatedData
     * @return array<string, mixed>
     */
    private function construirPayloadActualizacion(array $validatedData, ?string $suppliedPassword): array
    {
        $payload = [];

        if (array_key_exists('email', $validatedData) && $validatedData['email'] !== null) {
            $payload['email'] = (string) $validatedData['email'];
        }

        if ($suppliedPassword !== null) {
            $payload['password'] = $suppliedPassword;
        }

        if (array_key_exists('persona_id', $validatedData) && $validatedData['persona_id'] !== null && $validatedData['persona_id'] !== '') {
            $payload['persona_id'] = (int) $validatedData['persona_id'];
        }

        return $payload;
    }

    /**
     * Proyecta únicamente campos escalares permitidos que cumplan exactamente con
     * su tipo esperado. Descarta objetos, arrays o tipos incompatibles sin convertirlos
     * a cadena, preservando los `null` explícitamente autorizados.
     *
     * @param  array<string, mixed>   $source
     * @param  array<string, string>  $schema
     * @return array<string, mixed>
     */
    private function pickTypedScalars(array $source, array $schema): array
    {
        $result = [];
        foreach ($schema as $key => $expectedType) {
            if (! array_key_exists($key, $source)) {
                continue;
            }

            $value = $source[$key];
            if ($this->esEscalarValido($value, $expectedType)) {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    private function esEscalarValido(mixed $value, string $expectedType): bool
    {
        if ($value === null) {
            return str_ends_with($expectedType, '|null');
        }

        $baseType = str_ends_with($expectedType, '|null')
            ? substr($expectedType, 0, -5)
            : $expectedType;

        return match ($baseType) {
            'int' => is_int($value),
            'string' => is_string($value),
            'bool' => is_bool($value),
            default => false,
        };
    }

    /**
     * Proyección recursiva explícita de campos públicos de Usuario y todas sus
     * relaciones anidadas para impedir cualquier filtración indirecta.
     *
     * @param  array<string, mixed>  $usuario
     * @return array<string, mixed>
     */
    private function proyectarUsuarioPublico(array $usuario): array
    {
        $proyectado = $this->pickTypedScalars($usuario, self::PUBLIC_USUARIO_SCALAR_SCHEMA);

        if (array_key_exists('rol', $usuario)) {
            $proyectado['rol'] = is_array($usuario['rol'])
                ? $this->proyectarRolPublico($usuario['rol'])
                : null;
        }

        if (array_key_exists('persona', $usuario)) {
            $proyectado['persona'] = is_array($usuario['persona'])
                ? $this->proyectarPersonaPublica($usuario['persona'])
                : null;
        }

        return $proyectado;
    }

    /**
     * @param  array<string, mixed>  $rol
     * @return array<string, mixed>
     */
    private function proyectarRolPublico(array $rol): array
    {
        return $this->pickTypedScalars($rol, self::PUBLIC_ROL_SCHEMA);
    }

    /**
     * @param  array<string, mixed>  $tipoDocumento
     * @return array<string, mixed>
     */
    private function proyectarTipoDocumentoPublico(array $tipoDocumento): array
    {
        return $this->pickTypedScalars($tipoDocumento, self::PUBLIC_TIPO_DOCUMENTO_SCHEMA);
    }

    /**
     * @param  array<string, mixed>  $persona
     * @return array<string, mixed>
     */
    private function proyectarPersonaPublica(array $persona): array
    {
        $proyectada = $this->pickTypedScalars($persona, self::PUBLIC_PERSONA_SCHEMA);

        if (array_key_exists('ciudad', $persona)) {
            $proyectada['ciudad'] = is_array($persona['ciudad'])
                ? $this->proyectarCiudadPublica($persona['ciudad'])
                : null;
        }

        if (array_key_exists('documentos', $persona)) {
            $proyectada['documentos'] = is_array($persona['documentos'])
                ? array_values(array_filter(array_map(
                    fn ($doc): ?array => is_array($doc) ? $this->proyectarDocumentoPublico($doc) : null,
                    $persona['documentos']
                )))
                : [];
        }

        return $proyectada;
    }

    /**
     * @param  array<string, mixed>  $ciudad
     * @return array<string, mixed>
     */
    private function proyectarCiudadPublica(array $ciudad): array
    {
        $proyectada = $this->pickTypedScalars($ciudad, self::PUBLIC_CIUDAD_SCHEMA);

        if (array_key_exists('departamento', $ciudad)) {
            if (is_array($ciudad['departamento'])) {
                $depto = $this->pickTypedScalars($ciudad['departamento'], self::PUBLIC_DEPARTAMENTO_SCHEMA);
                if (array_key_exists('pais', $ciudad['departamento'])) {
                    $depto['pais'] = is_array($ciudad['departamento']['pais'])
                        ? $this->pickTypedScalars($ciudad['departamento']['pais'], self::PUBLIC_PAIS_SCHEMA)
                        : null;
                }
                $proyectada['departamento'] = $depto;
            } else {
                $proyectada['departamento'] = null;
            }
        }

        return $proyectada;
    }

    /**
     * @param  array<string, mixed>  $documento
     * @return array<string, mixed>
     */
    private function proyectarDocumentoPublico(array $documento): array
    {
        $proyectado = $this->pickTypedScalars($documento, self::PUBLIC_DOCUMENTO_SCHEMA);

        if (array_key_exists('tipoDocumento', $documento)) {
            $proyectado['tipoDocumento'] = is_array($documento['tipoDocumento'])
                ? $this->proyectarTipoDocumentoPublico($documento['tipoDocumento'])
                : null;
        }

        return $proyectado;
    }

    /**
     * Construye errores controlados localmente a partir de códigos HTTP o reglas de
     * validación explícitamente reconocidas de la API. Nunca reenvía cadenas
     * arbitrarias del upstream hacia sesiones, Inertia, logs o navegador.
     *
     * @return array<string, string>
     */
    private function construirErroresApi(?HttpClientResponse $response, string $fallback): array
    {
        if ($response === null || $response->serverError()) {
            return ['api_error' => 'Error de la API: ' . $fallback];
        }

        $status = $response->status();

        if ($status === 401) {
            return ['api_error' => 'Error de la API: Sesión expirada o no autenticada.'];
        }
        if ($status === 403) {
            return ['api_error' => 'Error de la API: No tiene permisos para realizar esta operación.'];
        }
        if ($status === 404) {
            return ['api_error' => 'Error de la API: Recurso no encontrado.'];
        }
        if ($status === 409) {
            return ['api_error' => 'Error de la API: Conflicto con un registro existente.'];
        }
        if ($status === 429) {
            return ['api_error' => 'Error de la API: Demasiadas solicitudes. Intente nuevamente más tarde.'];
        }

        if ($status !== 400 && $status !== 422) {
            return ['api_error' => 'Error de la API: ' . $fallback];
        }

        $errorData = $response->json();
        if (! is_array($errorData)) {
            return ['api_error' => 'Error de la API: ' . $fallback];
        }

        $mappedErrors = [];

        $code = $errorData['code'] ?? null;
        if (is_string($code)) {
            $byCode = $this->mapearCodigoErrorConocido($code);
            if ($byCode !== null) {
                $mappedErrors[$byCode['field']] = $byCode['message'];
            }
        }

        $fieldErrors = $errorData['field_errors'] ?? null;
        if (is_array($fieldErrors)) {
            foreach ($fieldErrors as $field => $fieldCode) {
                if (! is_string($field) || ! is_string($fieldCode)) {
                    continue;
                }
                $mappedField = $this->mapearCampoErrorConocido($field, $fieldCode);
                if ($mappedField !== null) {
                    $mappedErrors[$mappedField['field']] = $mappedField['message'];
                }
            }
        }

        $rawMessage = $errorData['message'] ?? null;
        $candidates = [];
        if (is_string($rawMessage)) {
            $candidates = [$rawMessage];
        } elseif (is_array($rawMessage)) {
            $candidates = array_values(array_filter($rawMessage, 'is_string'));
        }

        foreach ($candidates as $candidate) {
            $normalized = trim((string) preg_replace('/\s+/', ' ', $candidate));
            $mapped = $this->mapearMensajeValidacionConocido($normalized);
            if ($mapped !== null && ! array_key_exists($mapped['field'], $mappedErrors)) {
                $mappedErrors[$mapped['field']] = $mapped['message'];
            }
        }

        if ($mappedErrors === []) {
            return ['api_error' => 'Error de la API: ' . $fallback];
        }

        if (! array_key_exists('api_error', $mappedErrors)) {
            $mappedErrors['api_error'] = 'Error de la API: ' . implode(' ', array_values($mappedErrors));
        }

        return $mappedErrors;
    }

    /**
     * @return array{field: string, message: string}|null
     */
    private function mapearCodigoErrorConocido(string $code): ?array
    {
        return match ($code) {
            'EMAIL_INVALID' => [
                'field' => 'email',
                'message' => 'El correo electrónico ingresado no es válido.',
            ],
            'EMAIL_ALREADY_EXISTS' => [
                'field' => 'email',
                'message' => 'El correo electrónico ya se encuentra registrado.',
            ],
            'PASSWORD_TOO_SHORT' => [
                'field' => 'password',
                'message' => 'La contraseña debe tener al menos 8 caracteres.',
            ],
            'PASSWORD_TOO_LONG_BYTES' => [
                'field' => 'password',
                'message' => 'La contraseña no puede superar los 72 bytes UTF-8.',
            ],
            'PERSONA_REQUIRED' => [
                'field' => 'persona',
                'message' => 'Debe seleccionar una persona existente o completar los datos personales.',
            ],
            'PERSONA_NOT_FOUND' => [
                'field' => 'persona_id',
                'message' => 'La persona seleccionada no existe.',
            ],
            default => null,
        };
    }

    /**
     * @return array{field: string, message: string}|null
     */
    private function mapearCampoErrorConocido(string $field, string $codeOrRule): ?array
    {
        return match ($field) {
            'email' => [
                'field' => 'email',
                'message' => 'El correo electrónico ingresado no es válido.',
            ],
            'password' => [
                'field' => 'password',
                'message' => $codeOrRule === 'PASSWORD_TOO_LONG_BYTES'
                    ? 'La contraseña no puede superar los 72 bytes UTF-8.'
                    : 'La contraseña no cumple con los requisitos de seguridad.',
            ],
            'persona_id' => [
                'field' => 'persona_id',
                'message' => 'El identificador de persona no es válido.',
            ],
            'persona' => [
                'field' => 'persona',
                'message' => 'Los datos de la persona son inválidos o están incompletos.',
            ],
            default => null,
        };
    }

    /**
     * Tabla cerrada de coincidencia exacta contra mensajes conocidos del backend.
     * Cualquier texto no reconocido devuelve null para forzar el fallback genérico.
     *
     * @return array{field: string, message: string}|null
     */
    private function mapearMensajeValidacionConocido(string $normalizedMessage): ?array
    {
        $catalog = [
            'Correo invalido.' => [
                'field' => 'email',
                'message' => 'El correo electrónico ingresado no es válido.',
            ],
            'email must be an email' => [
                'field' => 'email',
                'message' => 'El correo electrónico ingresado no es válido.',
            ],
            'email must be shorter than or equal to 255 characters' => [
                'field' => 'email',
                'message' => 'El correo electrónico no puede superar los 255 caracteres.',
            ],
            'La contraseña debe tener al menos 8 caracteres' => [
                'field' => 'password',
                'message' => 'La contraseña debe tener al menos 8 caracteres.',
            ],
            'password must be longer than or equal to 8 characters' => [
                'field' => 'password',
                'message' => 'La contraseña debe tener al menos 8 caracteres.',
            ],
            'La contraseña no puede superar los 72 bytes UTF-8.' => [
                'field' => 'password',
                'message' => 'La contraseña no puede superar los 72 bytes UTF-8.',
            ],
            'password must not exceed 72 bytes' => [
                'field' => 'password',
                'message' => 'La contraseña no puede superar los 72 bytes UTF-8.',
            ],
            'Correo ya registrado.' => [
                'field' => 'email',
                'message' => 'El correo electrónico ya se encuentra registrado.',
            ],
            'Debe proporcionar persona_id o persona.' => [
                'field' => 'persona',
                'message' => 'Debe seleccionar una persona existente o completar los datos personales.',
            ],
            'Persona no encontrada.' => [
                'field' => 'persona_id',
                'message' => 'La persona seleccionada no existe.',
            ],
            'Cambio de estado, permisos o persona anidada no habilitado en esta ruta.' => [
                'field' => 'api_error',
                'message' => 'Error de la API: Operación no permitida sobre el usuario.',
            ],
        ];

        return $catalog[$normalizedMessage] ?? null;
    }
}

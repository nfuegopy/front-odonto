# OD-007-R2 — aceptación verificada

Estado: **OD-007 cerrado para su alcance de login Laravel con API simulada**. P1 continúa en ejecución. Resultados ejecutados por Codex, no inferidos de los informes de agentes.

## Archivos y evidencia

Revisados controlador y AuthenticationTest contra sus tickets R2 y ACEPTACION_OD_007_R1.md. No se modificaron aplicaciones durante esta validación.

SHA-256:

- AuthenticatedSessionController.php: E7BF4178947ADF8A157E2900897F774637D92EE95424F7F70C52452897587EBF.
- AuthenticationTest.php: 632CC51FC68824EEADF40249C03C143F69D634542F3CCAFDA125E41726F4E14B.

Desde sistema-odontologico/frontend:

| Verificación | Resultado real |
|---|---|
| php -l app/Http/Controllers/Auth/AuthenticatedSessionController.php | Sin errores, exit 0 |
| php -l tests/Feature/Auth/AuthenticationTest.php | Sin errores, exit 0 |
| php artisan test --filter=AuthenticationTest --display-warnings | **15 aprobadas, 313 aserciones, 0 fallos/errores, 0 warnings; exit 0**, duración 1,06 s |

SQLite :memory:, sesión/cache/correo array, HTTP fake con bloqueo de peticiones no simuladas. Sin MySQL ni API remota. El entorno temporal de tests mantiene resuelta la advertencia .env/bootstrap; no se suprimieron warnings ni se creó/leyó .env real para ejecutar la suite.

## Verificaciones de R2

- **HTTP 5xx**: controlador distingue serverError antes de hit. HTTP 500 conserva contador 0 y HTTP 503 conserva 2 intentos previos: aserciones ejecutadas. Sin autenticación/tokens ni usuarios creados en esos rechazos. No se limpian intentos previos por caída del servicio.
- **RateLimiter**: 401 incrementa de 0 a 1 y login correcto limpia a 0. ConnectionException conserva una ruta sin hit en el controlador; ese caso controla error/guest/tokens, pero no agrega una aserción específica de contador. No afirmar cobertura experimental de todos los códigos HTTP.
- **Fixtures**: SessionManager de pruebas entrega el Store correcto en buildSession, con handler compatible. Aserciones verifican misma instancia en facade, manager, binding, guard y middleware. Los dos casos antes bloqueados ya se ejecutan.
- **Fallos controlados de invitado**: se alcanzan creating, migrate del guard, escritura user_from_api y regenerate final del controlador, con marcadores/contadores que distinguen cada sitio. En todos los caminos previstos se verifica guest y ausencia de tokens nuevos.
- **Sesión previa**: errores durante migrate del guard y regenerate final preservan usuario anterior, token/contexto previos y menú. Sin sustitución de identidad por el usuario nuevo en los caminos probados.
- **Persistencia BD**: creating fallido deja 0 usuarios. Fallo posterior del guard deja 1 usuario creado; errores posteriores de sesión lo conservan sin duplicarlo. Con identidad previa, crear el usuario nuevo y luego fallar deja 2 registros, conservando autenticación/contexto anteriores. Esto se demuestra con aserciones SQLite: **rollback de sesión no significa rollback de BD**.
- **Regresión**: se mantienen casos de éxito, credenciales inválidas, no Administrador, desconexión, 5xx, JSON inválido/incompleto, nombres vacíos y tipos inválidos. IDs de sesión cambian en login/logout; limpieza/CSRF y logs sin los valores sensibles de prueba se verifican. Aislamiento y restauración de entorno continúan implementados.

## Límites de la aceptación

Se acepta persistencia del usuario local como comportamiento explícito solicitado por R2; no se añadió transacción ni limpieza de usuarios. remember=true/remember_token y un backend de sesión permanentemente caído no están cubiertos: no se certifican esos caminos ni atomicidad BD/sesión. Las pruebas de sesión previa omiten RedirectIfAuthenticated deliberadamente para ejercitar la defensa del controlador. No certifican el flujo ordinario de reautenticación de rutas guest.

No se probaron MySQL, API Nest real, refresh/revocación, permisos clínicos ni tenant. Este cierre no implica aceptación final P1 ni autorización de otros módulos.

## Siguiente acción OD-006

Preparar el manifiesto mínimo de entidades/dependencias de login y tokens en api/ y el plan de migración baseline local. Verificar versión/motor de MySQL local en 127.0.0.1:3306; seleccionar una base nueva exclusiva y configuración/usuario propios. Generar y revisar migraciones explícitas (incluidas refresh/reset), synchronize=false, sin importar dumps/datos IVA ni ejecutar migraciones automáticas. La ejecución de esta acción no forma parte de la presente validación.

Arquitectura preservada: api/ → nfuegopy/api-odonto y frontend/ → nfuegopy/front-odonto, a1 en ambos como objetivo documentado; Git local no reestructurado. Fuente sin acceso. Sin remotos, commits, push o despliegues modificados.

# Frontend Odontológico — baseline completa de código

Laravel 12 + Inertia.js + Vue 3 + Vite. https://github.com/nfuegopy/front-odonto, rama a1. Incluye artisan/bootstrap, controllers/helpers/middleware/requests/models/providers, rutas/config, migraciones/factories, páginas/componentes/layouts/assets y configuración Vite/Tailwind con locks. No requiere checkout IVA.

## Instalar y compilar

Requisitos usados: PHP 8.4.12 (proyecto ^8.2), Composer 2.8.11, Node 22.11.0 y npm. Extensiones según composer.lock, pdo_sqlite para tests.

```powershell
composer install --no-scripts --no-plugins --no-interaction --prefer-dist
npm ci --ignore-scripts --no-audit --no-fund
npm run build
php artisan test --filter=AuthenticationTest --display-warnings
```

Composer primero: app.js importa ZiggyVue de vendor/tightenco/ziggy. Se incluyen marcadores .gitignore de storage/framework y bootstrap/cache; no vendor/node_modules/build/runtime. Composer scripts heredados incluyen migraciones en post-create-project: no usar create-project ni habilitarlos sin revisión.

## Configuración y límites

**`MOSTRAR_PROXIMAS_INCORPORACIONES`** (`config/tesaia.php`): muestra u oculta la sección informativa «Próximas incorporaciones» del Inicio.

| Valor | Resultado |
|---|---|
| Sin definir, `false`, vacío o no reconocido | Oculta: no se renderiza. **Usar en QA y Producción** |
| `true` o `1` | Visible. Solo textos: no habilita funciones ni rutas |

Ejecutar `php artisan config:clear` después de cambiarla. No hace falta recompilar.

.env.example solo configuración local sin claves; para ejecución futura copiar a .env y generar APP_KEY con php artisan key:generate. Nunca publicar .env. AuthenticationTest usa entorno temporal/SQLite :memory:/HTTP fake, sin API ni MySQL real. No ejecutar migraciones de desarrollo ni seeds por esta publicación. DatabaseSeeder no crea usuarios por defecto.

Código estructuralmente completo para instalar/build; uso funcional requiere API configurada y esquema local autorizado. Login conserva contrato Administrador de OD-007; verificación/membresías multirrol siguen pendientes OD-006. Sin usuarios iniciales ni acceso clínico certificado.

Se conservan pantallas de negocio/cobranzas y referencias IVA/seguros sin datos fiscales/clientes. resources/js/ziggy.js es snapshot local antiguo sin import directo; la app usa @routes/Ziggy de Laravel. No se presenta ese snapshot como contrato vigente. Assets demo no son expedientes clínicos. Tests Breeze restantes conservados sin afirmar que pasan: algunos presuponen rutas deshabilitadas. Suite autorizada: AuthenticationTest, evidencia en docs. G02b pausado durante publicación; sin correo real, dumps, claves o handoffs versionados.

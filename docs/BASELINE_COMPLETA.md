# Corrección de publicación — baseline de código completa

La entrega inicial de 11 archivos no era una aplicación Laravel instalable/buildable. Se agregan los 154 archivos fuente/config omitidos y este informe: **11 → 166 archivos rastreados**. Se conserva Laravel + Inertia + Vue 3 + Vite, con código heredado completo y sin datos reales. Los 353 archivos seleccionados del manifiesto local P1 de ambos proyectos quedan representados en los índices; no se accedió a Fuente.

Recuperados para Git: artisan/bootstrap/providers, controllers/helpers/middleware/requests/models, rutas y config Laravel, migraciones/factories/seeders, todas las páginas/components/layouts/composables Vue, CSS/blade, assets demo, Vite/Tailwind/PostCSS/JS config, pruebas heredadas y marcadores .gitignore de directorios runtime vacíos. Locks/manifests ya rastreados se preservan. Ningún .env real, DB/dump, vendor/node_modules, build, cache/vista compilada/log o AI handoff incluido.

## Revisión previa a staging

- Se conservan pantallas de negocio/IVA/cobranzas y controladores legacy de seguros por requisito del propietario: publicación de baseline no implica adaptación ni aceptación funcional de cada módulo. Sin documentos fiscales/clientes.
- resources/js/ziggy.js mantiene snapshot de rutas locales antiguas, sin secretos/URL de QA: no tiene imports directos. app.js usa ZiggyVue de vendor instalado por Composer y @routes en la vista. No se reemplazó funcionalidad ni se generaron páginas falsas.
- Se reemplazó placeholder de correo por example.test y DatabaseSeeder queda sin creación automática de usuarios. UserFactory permanece como infraestructura de pruebas; no es semilla de producción y no habilita roles. No se ejecutaron factories o migraciones contra bases reales.
- Runtime necesita APP_KEY propia, API configurada y esquema local autorizado. .env.example contiene solo defaults locales/secretos vacíos; no acceso a IVA ni credencial conocida. Registro verificado/membresías multirrol OD-006 pendientes. Test suite Breeze restante no se declara aceptada ni se ejecuta por esta entrega.

## Evidencia real

- Vite build en árbol local completo: exit 0; avisos de metadata de navegadores antigua y bundle >500 kB pendientes, no errores.
- AuthenticationTest: **15 aprobadas, 313 aserciones, cero fallos/warnings**. SQLite en memoria y API fake, sin MySQL ni correo real.
- Extracción limpia del índice con checkout-index, sin caches/env/código local no rastreado: Vite build exit 0 con los mismos avisos. Solo node_modules y vendor ya instalados enlazados como dependencias externas; no se presenta como instalación fresca descargada. Composer antes de npm build es requisito real por import de ZiggyVue.
- composer validate y check-platform-reqs --lock: exit 0; requisitos PHP/extensiones satisfechos. route:list local registra rutas sin error, sin peticiones a API/BD.
- Escaneo staged sin firmas de secretos, correos reales de usuarios ni rutas de datos detectadas; contactos públicos de autores en composer.lock conservados como metadata, no usuarios de aplicación.

Controlador y AuthenticationTest aceptados OD-007 se preservan sin cambios. El código queda completo para instalación/build con configuración propia, pero el funcionamiento clínico y baseline MySQL aún requieren OD-006/OD-008. No se corrieron migraciones/seeds, no SMTP/Hostinger/producción ni despliegues. G02b pausado; push manual normal a a1, sin reescritura de historia.

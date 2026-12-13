# Handoff para AGY: Sistema Odontológico

Fecha de corte: 2026-12-10. Rama de trabajo: `a1` en ambos repositorios.

Este documento alcanza para retomar el proyecto sin leer el historial de conversaciones. Para el detalle cronológico de cada etapa, ver `docs/HANDOFF_SESION_2026-12-09.md` en la carpeta de trabajo local (§1–§20). Esa carpeta no está versionada.

---

## 1. Reglas vigentes del propietario (obligatorias)

**Prohibido sin autorización expresa:**
- Hacer push. **Nunca force push.**
- Ejecutar migraciones o DML persistente. Cambiar permisos MySQL.
- Desplegar o tocar Hostinger o producción.
- Hacer cambios funcionales en la API (DTO, entidades, controladores, servicios, contratos).

**Bases de datos:**
- `odontologia_api_dev` es **intocable**.
- En `odontologia_api_test` no se ejecutan pruebas que escriban sobre datos persistentes. Las pruebas reales usan tablas temporales o transacciones revertidas.

**Credenciales y datos:**
- Las contraseñas las escribe el propietario. No se piden, no se reutilizan contraseñas compartidas antes y no se guardan en repositorios.
- No modificar las cuentas personales del propietario.
- No usar datos clínicos reales. El paciente **47** (nombre de apariencia real) y el paciente que cargó el propietario no se modifican ni aparecen en capturas.
- Los registros sintéticos de la prueba de revocación se conservan como evidencia de auditoría (ver §10).

**Pruebas y repositorios:**
- No ocultar fallos con `skip`, `todo`, borrados ni aserciones más débiles.
- Nunca subir secretos, `.env` ni respaldos.
- Git en Windows marca "dubious ownership". Usar `git -c safe.directory=<ruta exacta> ...`, nunca `*`, y no tocar la configuración global.

---

## 2. Arquitectura

```
Navegador ──▶ Laravel 12 + Inertia (laravel 2.x, vue3 1.x) + Vue 3 + PrimeVue 4  (puerto 8100)
                 │  sesión Laravel (SQLite propio) guarda el JWT de la API
                 │  HTTP servidor→servidor con API_SEGURO_URL / API_SEGURO_KEY
                 ▼
             NestJS 11 + TypeORM + MySQL  (puerto 9131 por defecto; 9132 en pruebas locales)
                 │
                 ▼
             MySQL local: odontologia_api_test (pruebas), odontologia_api_dev (intocable)
```

**Laravel** es la capa web (BFF):
- No accede a MySQL clínico. Toda la información pasa por la API.
- Convierte zonas horarias (America/Asunción, UTC−3 todo el año) en PHP.
- El ICU de Node y del navegador aplica el horario de verano viejo de Paraguay. **No convertir zonas en el navegador ni en Node.**

**API:**
- Autenticación y autorización por clínica (multitenancy).
- Auditoría de eventos de seguridad.
- Las fechas se guardan en UTC. TypeORM usa `dateStrings: ['DATE']` para que las columnas DATE no pierdan un día.

**Correo local:** Mailpit, SMTP 1125 y UI 8025, solo en loopback.

---

## 3. Repositorios y carpeta de trabajo

| Ruta local | Remoto | Contenido |
|---|---|---|
| `sistema-odontologico/api` | `github.com/nfuegopy/api-odonto` (rama `a1`) | API NestJS |
| `sistema-odontologico/frontend` | `github.com/nfuegopy/front-odonto` (rama `a1`) | Laravel + Inertia + Vue |
| `docs/` (raíz de trabajo, **sin Git**) | — | Diseños, handoffs, manuales PDF, instrucciones de restauración |
| `.ai-local/` (**sin Git, privado**) | — | Scripts de migración y verificación, respaldos, secretos, herramientas (Mailpit) |

**API (`api/src`):**
- `auth/`: login, JWT, refresh, recuperación de contraseña, Google OAuth heredado.
- `identidad/`: cuentas pendientes, verificación de correo, roles de plataforma, `security-events`, CLI `bootstrap:platform-admin`.
- `organizacion/`: clínicas, membresías, roles por miembro, invitaciones, contexto de clínica, guards.
- `clinica/`: pacientes, profesionales, agenda y horarios, ficha clínica, odontograma, tratamientos y presupuestos.
- `referenciales/` y `gestion/`: catálogos y personas heredados.
- `database/`: migraciones `1800000000001`–`1800000000014`, `baseline.registry.ts` (registro B5), seeds, `assert-local-target.ts` (impide apuntar a hosts no locales).

**Frontend:**
- `app/Http/Controllers/` (Clinica, Plataforma, Admin legado).
- `app/Rules/` (validaciones).
- `app/Support/FechaParaguay.php`.
- `resources/js/Pages/{Auth,Clinica,Plataforma,Admin,Parametros}`.
- `resources/js/Composables/` (`useValidacion.js`, `useClinic.js`).
- `tests/` (Feature, Unit, `js/`).

**Dependencias:**
- API: `@nestjs/*`, `typeorm`, `mysql2`, `passport-jwt`, `bcrypt`, `class-validator`, `@nestjs/throttler`, `@nestjs-modules/mailer`.
- Frontend: `laravel/framework ^12`, `inertiajs/inertia-laravel ^2`, `tightenco/ziggy`, `primevue`, `@primeuix/themes`.
- Pruebas JS con `node --test`, sin dependencias nuevas.

---

## 4. Comandos y configuración local

Los nombres de las variables están en `.env.example` de cada repositorio. **Los valores reales no se versionan.**

**API:**
- Variables: `DB_*`, `JWT_SECRET`, `JWT_EXPIRES_IN`, `MAIL_*`, `FRONTEND_URL`, `API_KEY`, `PUBLIC_REGISTRATION_ENABLED=false`.
- Comandos, desde `sistema-odontologico/api`:

```bash
npm run build                                   # nest build
DB_DATABASE=odontologia_api_test PORT=9132 node dist/main
npx jest                                        # suite completa
OD_MYSQL_TEMP=1 npx jest src/clinica/clinica.mysql-temp.spec.ts   # 16 pruebas contra MySQL con tablas temporales
npx tsc --noEmit -p tsconfig.json
npx eslint <archivos>                           # aviso: ~1010 avisos Prettier son CRLF por autocrlf; no agregar eslint-disable
```

**Frontend:**
- Variables: `API_SEGURO_URL`, `API_SEGURO_KEY`; SQLite propio.
- Comandos, desde `sistema-odontologico/frontend`:

```bash
API_SEGURO_URL=http://127.0.0.1:9132 php artisan serve --host=127.0.0.1 --port=8100
php artisan test          # SQLite :memory:, aislado
npm run test:js           # node --test "tests/js/**/*.test.js"
npm run build             # vite build
vendor/bin/pint --test    # hay avisos de estilo anteriores; no introducir nuevos
```

**Mailpit:**

```bash
.ai-local/tools/mailpit/mailpit.exe --smtp 127.0.0.1:1125 --listen 127.0.0.1:8025
```

**Scripts de `.ai-local/scripts`** (ts-node; necesitan `NODE_PATH=<api>/node_modules` y `TS_NODE_PROJECT=tsconfig.json`):
- `aplicar-XX-test.ts`: aplican migraciones con respaldo previo verificado. La segunda ejecución aborta.
- `verificar-XX-mysql.ts --pre|--post`.
- `probar-*-mysql.ts`: pruebas reales con rollback.
- `auditar-integridad-clinica.cjs`.
- `restaurar-respaldo-verificacion.ts`.
- `probar-revocacion-sesion-real.mjs`.

**No ejecutar ninguno sin autorización si escribe datos.**

---

## 5. Módulos implementados (estado en `odontologia_api_test`)

| Módulo | API | Pantallas | Estado |
|---|---|---|---|
| Plataforma: clínicas, miembros, agregar/quitar rol, revocar membresía | ✔ | ✔ | Verificado en navegador |
| Invitaciones por correo (único alta de cuentas; registro público cerrado) | ✔ | ✔ | Verificado |
| Login, selector de clínica, recuperación de contraseña (`/olvide-contrasena`, `/restablecer-contrasena`) | ✔ | ✔ | Verificado |
| Pacientes y profesionales (persona por clínica en `clinic_personas`) | ✔ | ✔ | Migración 09 aplicada |
| Agenda, horarios, "Mis turnos", reprogramación, conflictos | ✔ | ✔ | Migraciones 10 y 11 aplicadas |
| Ficha clínica: antecedentes, consultas, "Atender" / "Ver consulta" | ✔ | ✔ | Migración 12 aplicada |
| Odontograma FDI (permanente, temporal, mixta; superficies; historial append-only) | ✔ | ✔ | Migración 13 aplicada |
| Diagnósticos, planes, presupuesto PYG, seguimiento de procedimientos | ✔ | ✔ | Migración 14 aplicada; catálogo sembrado (13 hallazgos, 12 procedimientos) |
| Cambio de la contraseña propia | ✔ (`POST /auth/cambiar-password`) | ✘ | **Falta pantalla** |
| WhatsApp, archivos clínicos | — | — | Solo diseño (§12) |

---

## 6. Multitenancy, roles y permisos

**Clínicas y membresías:**
- Cada usuario tiene **membresías** por clínica. Una membresía puede tener **varios roles**, y los permisos son la unión.
- El contexto de clínica viaja en cada petición. Los guards verifican la membresía activa y el permiso.
- Un recurso de otra clínica responde **404** (no revela existencia).
- Persona por clínica: tabla `clinic_personas` con FK compuesta `(clinic_id, persona_id)`. La tabla global `personas` no se modifica.

**Roles de clínica** (17 + 2 permisos clínicos = 19 asignaciones verificadas):

| Rol | Permisos |
|---|---|
| `clinic_admin` | Pacientes read/create/update/manage, profesionales r/w, turnos r/w, agenda `manage_all`, `override_schedule`, `settings.write`, `members.read`. **Sin datos clínicos.** |
| `dentist` | Pacientes read/update, profesionales read, turnos r/w (su propia agenda), `clinic.records.read/write` (ficha, odontograma, tratamientos) |
| `staff_future` | Nada |
| `platform_admin` | Rol de plataforma: gestiona clínicas y miembros. **Sin acceso a datos de clínicas** (403) |

**Revocación:**
- Quitar un rol o una membresía incrementa `authz_version` y la sesión siguiente ya no tiene acceso.
- Revocar la membresía invalida el JWT (401).
- Aceptar una invitación también incrementa `authz_version`, así que hay que volver a iniciar sesión.

**Auditoría** (`security-events`): invitaciones, roles otorgados y revocados, membresías y vistas del odontograma. Registra solo ids, sin texto clínico.

---

## 7. Autenticación

- **JWT emitido por la API.** El refresh token se guarda con hash (migración 08) y `token-cleanup.service` limpia los vencidos.
- **Throttling** en los endpoints de autenticación.
- **Alta solo por invitación** del administrador (`PUBLIC_REGISTRATION_ENABLED=false`). Una invitación crea una cuenta pendiente y el invitado define su contraseña.
- **Las rutas Breeze de Laravel están retiradas.** Registro, verificación de correo, confirmación y perfil devuelven 404; las pruebas lo comprueban.
- **Sesión en Laravel.** Una sesión inválida redirige a `/login`. Las props compartidas de Inertia son closures perezosas, incluido `hoy`, la fecha de hoy en Asunción.

---

## 8. Base de datos y migraciones

| # | Migración | Contenido |
|---|---|---|
| 01–08 | IdentityLegacyBaseline … HashedAuthTokens | Identidad, geografía, verificación de correo, roles de plataforma, clínicas, membresías, invitaciones y eventos, tokens con hash |
| 09 | ClinicPersonasPatientsProfessionals | Personas por clínica, pacientes, profesionales |
| 10 | Appointments | Turnos |
| 11 | AgendaSchedules | Horarios y configuración de agenda |
| 12 | ClinicalRecords | Antecedentes, consultas |
| 13 | Odontogram | Odontograma |
| 14 | Treatments | Diagnósticos, planes, procedimientos, presupuestos |

- **Las 14 están aplicadas en `odontologia_api_test`** (40 tablas). Cada una se registró en la tabla `migrations` y en `baseline.registry.ts` (B5).
- `synchronize` está en `false` siempre.

---

## 9. Validaciones

> **Las validaciones del frontend son una primera capa de experiencia de usuario. No sustituyen las validaciones de seguridad e integridad de la API.**

**Implementadas en Vue y en Laravel (servidor):**
- Viven en `resources/js/Composables/useValidacion.js`, `app/Rules/NombrePersona.php`, `app/Rules/FechaNoFutura.php` y en los controladores de Pacientes, Profesionales, Plataforma/Clínica (invitación) y Admin/Persona.
- **Nombres y apellidos:**
  - acepta letras Unicode, marcas combinantes, espacios, `'`, `’` y `-`;
  - debe empezar y terminar en letra;
  - rechaza dígitos, símbolos, vacíos, solo espacios y textos que superan el máximo.
- **Fecha de nacimiento:**
  - formato `Y-m-d` y fecha real de calendario;
  - **no posterior a hoy en America/Asunción**: "hoy" se calcula en PHP y se comparte como prop `hoy`;
  - edad por mes y día;
  - sin edad máxima arbitraria.
  - Se corrigió un defecto: antes comparaba en UTC y aceptaba "mañana" entre las 21:00 y las 24:00 de Paraguay.
- **Documento:**
  - CI admite dígitos y puntos;
  - pasaporte y extranjero sin reglas paraguayas;
  - se guarda como texto, conservando los ceros a la izquierda.
- **Teléfono:** formato internacional en texto, con al menos 6 dígitos; nunca se convierte a número.
- **Correo:** formato de email, obligatorio en la invitación.
- **Montos PYG:** InputNumber de PrimeVue con mínimo y máximo, más la validación de Laravel.
- **Experiencia de uso:**
  - error en español debajo del campo; se conservan los valores;
  - no se envía la petición mientras haya errores; el error se limpia al corregir;
  - formularios con `novalidate`;
  - probado a 360 y 390 px.

**Implementadas en NestJS (2026-12-10, centralizadas en `src/common/validators/person.validators.ts`):**
1. `@IsPersonName()` en `PersonaDataDto`, `CreateInvitationDto`, `RegisterDto`, `CreatePersonaDto` y `UpdatePersonaDto` (misma regla Unicode que Vue/Laravel; no se aplica a clínicas, direcciones ni texto libre).
2. `@IsBirthDateParaguay()` en `PersonaDataDto` (fecha real de calendario con bisiestos, `<= hoy` en Paraguay UTC−3 permanente sin depender de ICU/UTC, sin edad máxima arbitraria).

**Pendientes en NestJS (requieren autorización del propietario; NO implementadas):**
- Los accesos clínicos denegados (403) no se registran en la auditoría.

---

## 10. Resultados de pruebas (comprobados 2026-12-10)

**Suites:**

| Suite | Resultado |
|---|---|
| API Jest | **58 suites OK, 1 omitida; 792 pruebas OK, 16 omitidas, 0 fallidas** |
| API MySQL condicionada | `clinica.mysql-temp.spec`: **16 pruebas**, solo con `OD_MYSQL_TEMP=1` (tablas temporales). Son las 16 omitidas de la fila anterior. |
| Laravel | **230 OK (2033 aserciones), 0 fallidas** |
| JavaScript (`node --test`) | **21/21** |
| Builds | Vite OK, `tsc` OK, `nest build` OK |

**Scripts MySQL reales:**
- revocación sintética 14/14;
- auditoría de integridad 14/14;
- odontograma y tratamientos 78/78;
- concurrencias 10/10 y 10/10;
- `verificar-13-14` 323/0.

**Pruebas heredadas reparadas el 10/12, solo en código de prueba:**
- **API, 19 suites:**
  - 10 por configuración: faltaba el `moduleNameMapper` de Jest para `src/...`;
  - 9 scaffolds desactualizados: sin mocks de repositorio, DataSource o ConfigService, y uno contenía el controlador en lugar de pruebas.
- **Laravel, 19 pruebas Breeze:** funcionalidad retirada. Se reescribieron para comprobar el contrato actual.
- No aparecieron defectos reales de la API.

**Prueba con sesión real (HTTP + JWT):**
- Quitar `dentist` da 403 clínico.
- Revocar la membresía da 401.
- La otra clínica no se afecta.
- Registros sintéticos conservados: usuario 8, clínica 34, membresías 100000006 y 100000007, eventos 533–539. **No borrar.**

---

## 11. Respaldos y restauración

**Respaldos** de `odontologia_api_test` en `.ai-local/backups/` (fuera de Git):
- pre07, pre09, pre11, pre12, pre13-14;
- **post14** (`odontologia_api_test-post14-20261210T120152.sql`: 40 tablas, 311 filas, 14 migraciones).

**Restauración real demostrada (22/22):**
- Se restauró post14 en `odontologia_restore_verif` con el usuario `odontologia_restore@localhost`. Ese usuario tiene 7 privilegios mínimos solo sobre esa base, sin DROP ni GRANT.
- Se usó `mysql --one-database`. El script rechaza volcados con USE, CREATE/DROP DATABASE, GRANT o DEFINER.
- Coincidieron tablas, filas, 96 FKs, 82 CHECKs y 166 índices; CHECK TABLE sin errores.
- Las bases originales no cambiaron.

**Pasos y retiro:** ver `docs/INSTRUCCIONES_RESTAURACION_RESPALDO.md`. La base de verificación se conserva hasta que el propietario decida.

**Falta:**
- respaldo automático programado;
- copia fuera del equipo.

---

## 12. Documentación, manuales y diseños futuros

Todo en la carpeta `docs/` de la raíz de trabajo, que no está versionada.

**Manuales PDF v1.1** en `docs/manuales/pdf/`:
- `Manual_Administrador_Plataforma.pdf` (11 págs.);
- `Manual_Administrador_Clinica.pdf` (8);
- `Manual_Odontologo.pdf` (11);
- `Manual_Completo_Sistema_Odontologico.pdf` (27).
- Fuentes Markdown en `docs/manuales/fuente/` y capturas enmascaradas en `docs/manuales/img/`.
- Generador: `node docs/manuales/construir-pdf.mjs` (Chrome headless, sin dependencias).
- Regenerar solo si cambian los procedimientos.

**Otros documentos:**
- Manual breve también en `docs/MANUAL_USUARIO.md` de este repositorio.
- **WhatsApp (futuro):** `docs/DISENO_WHATSAPP_FUTURO.md`. Solo diseño: sin código ni migraciones.
- **Almacenamiento clínico privado (futuro):** `docs/DISENO_ARCHIVOS_CLINICOS_FUTURO.md`. Bucket privado R2 con réplica B2, WebP con sharp, cuarentena, URL firmadas. Solo diseño.

---

## 13. Problemas conocidos

- Faltan la auditoría de los 403 en NestJS y la pantalla de cambio de la contraseña propia.
- Los formularios legados de Admin (Usuario) no se revisaron.
- Avisos anteriores sin resolver:
  - Pint con avisos de estilo antiguos;
  - ESLint con ~1010 avisos CRLF y deuda en `auth.controller.ts` (Google) y `notifications.service.ts`.
- Algunos scripts antiguos (`probar-v2-v3`, `probar-alcance-horarios`, `probar-multirrol`, `probar-roles-miembro`) abortan a propósito porque suponen tablas vacías. Los reemplazan las pruebas sintéticas.
- Los catálogos `tipos_documento` y `ciudades` están vacíos en test. El documento usa códigos fijos (`ci`, `pasaporte`, `extranjero`, `otro`) y la ciudad es texto libre.
- Correo real (SMTP), dominio y producción sin configurar. No es parte de esta etapa.

---

## 14. Próximas tareas sugeridas (cada una requiere autorización del propietario)

1. Validaciones de NestJS: patrón de nombre en `PersonaDataDto` y en las invitaciones, y rechazo de `fecha_nacimiento` futura con la zona de Asunción. Con pruebas.
2. Auditoría de los accesos clínicos denegados (403), registrando solo ids.
3. Pantalla de cambio de la contraseña propia.
4. Respaldo automático programado y copia fuera del equipo.
5. Recién después: preparación del piloto (SMTP, dominio). Archivos clínicos y WhatsApp según sus diseños.

---

## 15. Estado de Git al traspaso

**Rama `a1` en ambos repositorios, árboles limpios.** Últimos commits publicados en esta etapa:
- Frontend: `457b8e7` (texto de Plataforma), `0677b76` (validaciones), `87aadb3` (pruebas Breeze reescritas), `16cb644` (orden de imports) y el commit de este handoff.
- API: `31ea4d5` (19 suites heredadas reparadas, sin código productivo).

---

## 16. Modelo de datos navegable (2026-12-12)

Documentación técnica de la estructura real de MySQL, para entender la arquitectura antes de agregar módulos. **Solo documenta: no se corrigió nada.**

**Dónde (repo API):**
- `docs/database/modelo/` contiene:
  - el explorador HTML;
  - el DER Mermaid y DBML, completo y por 9 dominios;
  - el DDL por tabla;
  - el diccionario de datos;
  - el informe de consistencia.
- `tools/db-docs/` contiene los generadores.
- Uso y actualización: `docs/database/modelo/README.md`.

**Abrir:** `api/docs/database/modelo/explorador/index.html` con doble clic. Es un archivo estático sin red (CSP `default-src 'none'`); no se integra a Laravel ni expone endpoints.

**Cómo se obtuvo:**
- **Esquema real de `odontologia_api_test`:**
  - transacción READ ONLY con el usuario migrador acotado a test;
  - solo `INFORMATION_SCHEMA` y `SHOW CREATE TABLE`, sin filas de datos;
  - `odontologia_api_dev` no se tocó.
- **Migraciones:** se capturó el SQL de cada `up()` con un QueryRunner simulado, sin base.
- **Entidades:** se leyeron con los metadatos de TypeORM, sin conexión.
- **Prueba de mutación:** se alteraron copias de los datos y el comparador detectó 7 de 7 diferencias inyectadas.

**Cifras:**
- 40 tablas y 366 columnas.
- 96 FK, de las cuales 32 son compuestas "misma clínica".
- 166 índices y 82 CHECK.
- Multitenancy: 19 tablas por clínica, 1 con clínica opcional (`security_events`), 19 compartidas y la raíz `clinics`.

**Hallazgos (pendientes de decisión del propietario; no corregidos):**
1. **MySQL ↔ migraciones: sin diferencias estructurales.** Solo hay observaciones informativas:
   - índices que MySQL crea implícitamente para las FK;
   - expresiones CHECK que MySQL reescribe.
2. **Entidades `GrupoMenu`, `Menu` y `MenuRol` sin tabla.** No existen en MySQL ni en ninguna migración, pero sus módulos se cargan.
   - `MenuRolGuard` consulta `menu_rol` en las rutas heredadas `personas`, `persona-documentos` y `usuarios` (Admin).
   - Con `usuarios.rol_id` NULL responde 403 antes de la consulta. Con `rol_id` daría un error 500.
   - No afecta los módulos clínicos ni la organización.
3. **`security_events.invitation_id` es una FK simple** hacia `clinic_invitations`, entre tablas por clínica: la base no garantiza que sea la misma clínica.
4. **Las entidades clínicas no declaran relaciones TypeORM.** Usan columnas `*_id` y la integridad la dan las FK de la base. Es una decisión de diseño, informativa.

**Commits locales sin push (API):** `b557e2b` (herramientas) y `2a8b889` (documentación).

---

## 17. Auditoría de identidad y empleados, y manual v2.0 (2026-12-12, Claude)

Revisión independiente de los commits locales de AGY: API `3b46a01` (migración 15, `/clinic/employees`) y front `6bc1ed6` (PersonaPicker, Empleados, «Vincular mi cuenta»). **No se corrigió código.**

**Informe completo:** `api/docs/auditorias/AUDITORIA_2026-12-12_IDENTIDAD_EMPLEADOS.md`.

**Recomendación: no desplegar todavía.** Antes hay que resolver lo siguiente:
- **H-01 (Alta):**
  - El código mapea `clinic_employees.persona_id`.
  - En una base sin la migración 15 (hoy `odontologia_api_test`), `GET /clinic/personas/candidates` responde **500** (`ER_BAD_FIELD_ERROR`) en cuanto hay coincidencias.
  - Orden obligatorio: primero la migración y el respaldo, después el código.
- **H-02:** Jest con **3 fallas**:
  - `tenant-schema.spec.ts` (2), que no se actualizó para la migración 15;
  - `clinica.validation.http.spec.ts` (1). El `jest.spyOn(todayParaguay)` no surte efecto y la prueba vence desde el 11/12. El validador es correcto.
- **H-03:** la migración 15 está fuera de `baseline.registry.ts` (B5), no tiene verificación previa y su `down` borra los vínculos sin verificar.
- **Decisiones del propietario:**
  - **H-04:** desactivar un empleado **no** revoca su membresía.
  - **H-06:** no se puede vincular un empleado existente con una persona; `PATCH {persona}` se ignora en silencio y `PATCH {persona_id}` da 400.
  - **H-07:** no existe un rol de recepción; `staff_future` no tiene permisos.

**Verificado bien:**
- El registro laboral **no** otorga permisos: una cuenta con rol «Personal» recibe 403 en todo lo clínico y administrativo.
- Hay aislamiento entre clínicas (404).
- Los documentos duplicados dan 409, sin importar puntos ni espacios.
- Las carreras siempre terminan en 201 + 409.
- Un 409 no deja una persona huérfana.

**Agenda:** el contrato es `from`/`to` en ISO **con zona**, con un máximo de 42 días. Con eso, 200. El 400 que vio AGY corresponde a `desde`/`hasta` o a fechas sin zona.

**Pruebas:**
- Laravel 230/230, JS 21/21, `tsc` OK, Vite OK.
- 80 verificaciones de escenarios A–L en `odonto-lab`, con datos sintéticos.
- Flujo de Empleados completo por la interfaz.

**Datos sintéticos en `odontologia_lab`:**
- Clínicas `demo-norte`, `demo-sur` y `demo-centro`; 5 cuentas `@odonto-lab.invalid`.
- Las contraseñas están solo en `.ai-local/secrets/odonto-lab-auditoria.env`.
- Scripts en `.ai-local/scripts/auditoria-*`.
- `lab-a` y `lab-b` no se tocaron.

**Manual v2.0** en `docs/manual/`:
- Manual completo con las 8 partes pedidas, glosario y ayuda rápida.
- Manuales por rol: plataforma, administración de clínica, odontólogo y **recepción**.
- 30 capturas con datos ficticios.
- `construir-pdf.mjs` genera los PDF en `docs/manual/pdf/` (ignorado por Git). Copia de distribución en `docs/manuales/pdf/` de la carpeta de trabajo; la v1.1 se movió a `v1.1-reemplazada/`.
- `docs/MANUAL_USUARIO.md` ahora es un enlace.
- Cuando se corrijan H-04, H-06, H-07 o H-09, actualizar los avisos del manual y el `CHANGELOG.md`.

**Modelo de datos regenerado** (`api/docs/database/modelo/`): muestra la migración 15 sin aplicar en `test` y la columna `persona_id` ausente. Coincide con H-01.

### 17.1 Revisión final de la remediación H-01..H-12 (2026-12-12, tarde)

Se revisaron API `5e024e2` y front `02639c7`. Detalle en la sección «Revisión final» de `api/docs/auditorias/AUDITORIA_2026-12-12_IDENTIDAD_EMPLEADOS.md`.

**Resultado: REQUIERE CORRECCIÓN.**
- **Cerrados y verificados:** H-01..H-06 y H-08..H-12.
- **H-07 parcial:** el rol `receptionist` es correcto en la API (34/34 en permitidos y denegados), pero no se puede asignar desde la web.

**Pruebas:**
- Jest 799 OK, 16 omitidas, 0 fallidas.
- Laravel 235 OK, JS 21/21, `tsc` OK, Vite OK.
- Migraciones 01→16 en MySQL efímero: 15/15.

**Antes del push** (cambios funcionales chicos que requieren autorización):
- **N-02:** `ClinicaController.php:33` `INVITABLE_ROLES` y `Show.vue:90` `ASSIGNABLE` no incluyen `receptionist`. La invitación con Recepción falla en silencio y no existe «+ Recepción». Revisar también `max:2` en `role_codes`.
- **N-01:** un `clinic_admin` puede revocar la membresía de **cualquier** miembro, incluida la propia, vinculándola a un empleado y desactivándolo con `revoke_membership=true`. Reproducido con un odontólogo (queda con 401) y con autorrevocación. Sugerencia: aceptar solo membresías cuyos roles activos sean `receptionist` o `staff_future`, y nunca la del actor.

**Antes del despliegue privado:**
- **D-01:** en una base nueva, la migración 16 aborta porque falta el catálogo de permisos. La matriz de 19 asignaciones solo existe en scripts `.ai-local`, sin versionar.
- **D-02:** no hay comando versionado de migraciones ni verificación del esquema al arrancar.
- **D-03:** `docker-compose.odonto-lab.yml` y `.env.odonto-lab.example` están fuera de Git.

**Laboratorio:**
- `api`, `web` y `nginx` se reconstruyeron desde HEAD; los datos persistieron.
- Cuentas descartables nuevas en `demo-centro`: `baja.centro`, `admin2.centro` y `odonto2.centro`. Las dos primeras quedaron revocadas por las pruebas, a propósito.
- Lucía tiene `receptionist` en Centro (otorgado por la API).
- El sistema tradicional (8100, 9132, 8025, 3306) sigue funcionando sin cambios.

**Manual 2.1:**
- Documenta Recepción, la desactivación con decisión, el vínculo de empleados antiguos y la búsqueda nueva.
- Incluye avisos explícitos para N-01 y N-02.
- 11 capturas nuevas y 12 actualizadas.
- PDF regenerados (copia en `docs/manuales/pdf/`).
- Cuando se corrijan N-01 o N-02, quitar esos avisos y anotar el cambio en `CHANGELOG.md`.

#### 17.1.1 Revisión de N-01, N-02 y D-01..D-03 (2026-12-12, noche)

Revisados API `7cfdafa` y front `3803b3d`. Detalle en «Revisión de N-01, N-02 y D-01..D-03» del informe de auditoría.

**Resultado: APROBADO PARA PUSH.** Los cinco hallazgos están cerrados y verificados.

**Seguridad (N-01, N-02):**
- **N-01:** desde Empleados solo se revoca el acceso de cuentas cuyo único rol es `receptionist` o `staff_future`. Propia cuenta, odontólogos, administradores, cuentas de plataforma y roles mixtos reciben 403, sin cambios gracias al rollback. Verificado 29/29.
- **N-02:** Recepción se puede invitar y agregar («+ Recepción») desde la web. Flujo completo de invitación con Mailpit verificado 14/14.

**Migraciones (D-01, D-02):**
- Base nueva → 16/16 con 14 permisos y la matriz 12/7/7/0.
- Una base con la 16 **vieja** (como `odontologia_lab`) queda idéntica, 26/26: **no hace falta reconciliación**.
- La imagen en producción **no arranca** con 15/16.
- `db:migrate` y `db:check` funcionan dentro de la imagen.

**Orquestación (D-03):** el laboratorio se reconstruyó desde `api/deploy/odonto-lab/` con los secretos externos y conservó los datos.

**Pruebas:** Jest 801 OK, 16 omitidas, 0 fallidas; Laravel 236; JS 21/21; `tsc` y Vite OK; regresión y aislamiento 12/12.

**Riesgos no bloqueantes:**
- **R-01:** la 16 importa el seed vivo; congelarla antes de cambiar el catálogo.
- **R-02:** la 16 vuelve a agregar asignaciones estándar quitadas a propósito.
- **R-03:** mensaje genérico al revocar una cuenta protegida (falta en `MOTIVOS_403`).
- **R-04:** «Administrador de clínica» viene preseleccionado al invitar.
- **R-05:** `db:check` no compara la matriz contra la esperada.
- **R-06:** los nombres de rol difieren entre instalaciones.
- **R-07:** `SCHEMA_CHECK_MODE=skip` anula el bloqueo.
- **R-08:** falta la guía del VPS.

**Laboratorio:**
- Cuentas descartables nuevas en `demo-centro`: `odonto3`, `admin3`, `recep2`, `staff2`, `mixto`, `platrecep` y una recepcionista invitada.
- Varias quedaron revocadas a propósito.
- Una invitación de prueba con roles de más se revocó.

**Manual 2.2:**
- Sin los avisos temporales de N-01 y N-02.
- Cómo invitar a una recepcionista (desmarcar «Administrador de clínica»), «+ Recepción», cuándo se puede revocar el acceso y qué hacer con roles protegidos.
- Anexo de migraciones para soporte técnico.
- 2 capturas nuevas y 2 actualizadas; PDF regenerados.

---

## 18. Estado de continuidad entre equipos (corte 2026-12-13)

**Repositorios sincronizados (rama `a1`):**
- API: `https://github.com/nfuegopy/api-odonto` — base `42c52e6`
- Frontend: `https://github.com/nfuegopy/front-odonto` — base `6915735` (más este commit documental)

**Arquitectura vigente:**
- Frontend BFF: Laravel 12 + Inertia + Vue 3 + PrimeVue 4 (`odontoqa.acbldeveloper.com` en QA; `odonto.acbldeveloper.com` en futura Prod).
- API: NestJS 11 + TypeORM + MariaDB 12.3.4 / MySQL 8 (`api-odontoqa.acbldeveloper.com` en QA, Docker `odonto-qa-api`, `mem_limit: 384m`, heap `256m`).
- Dominio correcto: **`acbldeveloper.com`**.

**Migraciones y seeds listos (TLS verificado + UTC + `connectionLimit: 1`, idempotentes sin sobrescribir cambios):**
- Migraciones `01 → 16` aplicadas en QA (`u548533417_odonto_qa`).
- `npm run db:seed-geo` → `src/database/seeds/data/paraguay-geo.json` (Paraguay `py`/`PRY`, **18** entradas territoriales: 17 departamentos + `00 Asunción` `tipo='capital'`, **263/263** distritos oficiales INE CNPV 2022, homónimo único `BELLA VISTA` `0702`/`1302`) + `tipos-documento.json` (5 tipos).
- `npm run db:seed` → `platform_admin`, 4 roles clínicos, 14 permisos, 26 asignaciones (`12/7/7/0`; `staff_future=0`).
- `npm run db:seed-clinical` → 13 hallazgos (`dental_finding_types`) + 12 procedimientos (`procedure_catalog`, precios sugeridos PYG).
- Bootstrap remoto: `account:create-pending` y `bootstrap:platform-admin` con TLS MariaDB y SMTP Hostinger TLS/STARTTLS (para `acbleguizamon@gmail.com`).

**Cambios completados en esta etapa (aprobados por revisión independiente):**
- Guards endurecidos en `/pais`, `/departamento`, `/ciudad`, `/tipos-documento` (`JwtAuthGuard` en lectura; `PlatformAdminGuard` en mutaciones).
- CRUD `platform_admin` de catálogos clínicos (`/platform/catalogs/findings` y `/platform/catalogs/procedures`, sin borrado físico, auditoría transaccional).
- Pantallas `Plataforma/Catalogos/{Hallazgos,Procedimientos}.vue`, `CatalogosClinicosController.php` (corregido a `ApiHelper::createAsUser`/`updateAsUser`), test `CatalogosClinicosTest.php`, búsqueda y paginación.
- Ruta Laravel para quitar rol `receptionist` corregida (`routes/web.php`).
- DER regenerado (42 entidades, 16 migraciones, 40 tablas, 96 relaciones).

**Validaciones verificadas:**
- Jest API: **65/65 suites activas OK** (1 condicionada omitida: `clinica.mysql-temp.spec.ts` con `OD_MYSQL_TEMP=1`).
- Laravel PHPUnit: **236 passed + 3 passed (`CatalogosClinicosTest`)**.
- Frontend JS: **21/21 OK**. Builds `nest build` y `vite build`: **OK**.
- MariaDB 12.3.4 desechable: 16/16 migraciones + doble pasada de los 3 seeds + preservación de ediciones manuales.
- Imagen `odonto-qa-api:42c52e6` (`linux/amd64`) verificada con `docker run --rm`.

**Pendientes obligatorios antes de Producción:**
1. **Investigar el cierre inesperado de sesión después de guardar.**
2. **Investigar latencias y bloqueo de sesiones Laravel.**
3. **Confirmar que QA sirve el build actualizado de Vite.**
4. **Revisar menús de Procedimientos y Hallazgos** (visibilidad y permisos en QA).
5. **Definir procedimientos y precios propios por clínica**, con aislamiento multitenant.
6. **No ejecutar todavía la propuesta de migración 17** (`clinic_personas.ciudad_id`).
7. Ejecutar y confirmar la activación de `acbleguizamon@gmail.com` como `platform_admin` en QA cuando corresponda.
8. Mantener descuentos solo a nivel de `planes_tratamiento` (no crear descuento por ítem aún).

**Archivos locales NO versionados (por seguridad / tamaño):**
- `api/odonto-qa-api-9776262.tar`, `frontend/audit-produccion.json`, `.ai-local/` (artefactos `.tar.gz`, secretos, backups), `.env` reales y `docs/` raíz.

**Levantar en otra notebook:**
```powershell
git clone -b a1 https://github.com/nfuegopy/api-odonto.git sistema-odontologico/api
git clone -b a1 https://github.com/nfuegopy/front-odonto.git sistema-odontologico/frontend
# API: copiar .env.example -> .env, luego:
cd sistema-odontologico/api && npm ci && npm run build
# Frontend: copiar .env.example -> .env, generar APP_KEY, luego:
cd ../frontend && composer install && npm ci && npm run build
```

---

## 19. Cierre de sesión — Procedimientos por clínica y preparación QA (2026-12-13)

**Repositorios sincronizados (rama `a1`):**
- API (`nfuegopy/api-odonto`): **`3bb6c3f`** (`origin/a1`)
- Frontend (`nfuegopy/front-odonto`): **`bae190b`** (más este commit documental en `origin/a1`)

**Implementaciones incorporadas en esta sesión:**
- **Migración 18 (`1800000000018-ClinicProcedures.ts`)**, registrada en `baseline.registry.ts` (`order: 17`; timestamp `1800000000017` reservado para la futura `clinic_personas.ciudad_id`, aún no creada).
  - Crea `clinic_procedures` (`procedure_id NULL` = propio; `NOT NULL` = override de global; `result_finding_type_id` apunta siempre a `dental_finding_types` global).
  - 100 % aditiva y no destructiva (`CREATE TABLE IF NOT EXISTS` + `INSERT ... WHERE NOT EXISTS`); no modifica datos existentes ni `plan_items` históricos.
- **Permisos nuevos:** `clinic.catalog.read` (`clinic_admin`, `dentist`) y `clinic.catalog.write` (`clinic_admin`). `receptionist` y `staff_future` sin acceso. (`clinic_permissions=16`, matriz `14/8/7/0`, `roles.seed.ts` = 50 sentencias).
- **API multitenant:** `GET /clinic/procedures`, `PUT /clinic/procedures/global/:procedureId`, `POST /clinic/procedures`, `PATCH /clinic/procedures/:id`, `POST /clinic/procedures/:id/status` — `clinic_id` siempre del contexto `ClinicContextGuard`, `404` cruzado, `409` si colisiona con código global, auditoría transaccional `clinic_catalog.*`.
- **Frontend:** `ProcedimientosController.php`, `Clinica/Procedimientos/Index.vue`, menú **Clínica → Procedimientos** en `useClinic.js`, rutas en `web.php`, `PersonaPicker.vue` (`AbortController` + debounce `600 ms`).
- **Infraestructura preparada:** `deploy/odonto-prod/` (compose + `.env.example` + README para KVM 2, puerto `19133`, `u548533417_odonto_prod`) y typo corregido en `deploy/odonto-qa/` (`acbldeveloper.com`).
- **DER regenerado:** 43 entidades, 17 archivos de migración (`01–16` + `18`), 0 sentencias sin interpretar.

**Pruebas verificadas:**
- `mariadb:12.3.4` desechable: `run-migrations.js --apply` → `17/17`, `--check` OK (`clinic_permissions=16`, `14/8/7/0`), `run-seeds.js --apply` → `0 insertadas, 50 ya existentes`.
- API: `nest build` OK; `registry.spec.ts`, `production-seeds.spec.ts` (22/22), `clinic-procedures.spec.ts` y `platform-clinical-catalogs.spec.ts` PASS.
- Frontend: `ProcedimientosControllerTest.php` (2/2, 36 assertions) PASS; `npm run test:js` (21/21) PASS; `vite build` OK.

**Artefactos generados y transferidos (NO versionados, en `.deploy-local/qa/`):**
- API: `odonto-qa-api-3bb6c3f.tar.gz` (`88860811` B, SHA-256: `d7379b0b98ef0e2f5942210d36007884117da965cccbd6242719921fb5cd158c`)
- Frontend: `odonto-qa-frontend-bae190b.tar.gz` (`679500` B, SHA-256: `8a82b92aff864f97d69c50df3d57ed015c93076ebc22b3f431a882662eeab8ac`)
- **Nota:** ambos paquetes ya fueron transferidos a los servidores, pero **su instalación y la ejecución de la migración 18 en QA todavía NO están confirmadas**.

**Estado anterior confirmado de QA (antes de aplicar `3bb6c3f` / `bae190b`):**
- VPS ampliado a **KVM 2** (2 vCPU, `7,8 GiB` RAM / `5,4 GiB` available, `87 GiB` libres, `minecraft-vanilla` y `odonto-qa-api` healthy).
- API previa: **`42c52e6`** · Frontend previo: **`8ced483`** · Migraciones aplicadas: **`01–16`**.
- **Atención crítica:** `u548533417_odonto_qa` **ya contiene datos y usuarios creados manualmente** (otra persona también accede). Prohibido borrar, reemplazar, reinicializar, ejecutar `synchronize=true`, `DROP`, `TRUNCATE` o restaurar automáticamente.

**Pendientes:**
1. Ventana sin escrituras + respaldo completo verificable (`mysqldump --single-transaction --routines --triggers`) y conteos PRE de `u548533417_odonto_qa`.
2. Ejecutar migración 18 con la imagen nueva `odonto-qa-api:3bb6c3f` (`dry-run` → `--apply` → `--check`), comparar conteos POST (`migrations` debe ser `+1`, resto idéntico) y levantar API nueva.
3. Desplegar `odonto-qa-frontend-bae190b.tar.gz` respaldando `routes/web.php` y ambos `build/` (`odontomy_qa_app/public/build` y `public_html/odontoqa/build`), verificar `diff -q` de `manifest.json`, limpiar cachés Laravel.
4. Validación multiclínica en navegador QA (aislamiento entre clínicas, overrides de precio, procedimientos propios, permisos de `dentist` vs `clinic_admin` vs `receptionist`).
5. Integración del selector de `Tratamientos.vue` con `GET /clinic/procedures` (precios efectivos).
6. Preparación y lanzamiento de **Producción** (`u548533417_odonto_prod`) recién tras aprobar QA.

**Recuperar en otra notebook:**
```powershell
git clone -b a1 https://github.com/nfuegopy/api-odonto.git sistema-odontologico/api
git clone -b a1 https://github.com/nfuegopy/front-odonto.git sistema-odontologico/frontend
# O actualizar:
git -C sistema-odontologico/api pull --ff-only origin a1
git -C sistema-odontologico/frontend pull --ff-only origin a1
```

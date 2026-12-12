# Sistema de Diseño — OdontoNex (v0.2)

> **Estado:** prototipo visual listo para evaluación con la odontóloga. **OdontoNex** es nombre provisional de exploración; no reemplaza el nombre definitivo del producto ni de los repositorios.
>
> **Fecha:** 2026-12-12 · **Stack:** Laravel 12 + Inertia 2 + Vue 3 + PrimeVue 4 + Tailwind CSS 3 + Vite.
> **Skills aplicadas:** `ui-ux-pro-max`, `frontend-design`, `web-design-guidelines` (en `.agents/skills/`).

## 1. Dirección estética

Interfaz clínica odontológica **luminosa, limpia y profesional**:
- **Sidebar blanco clínico** (`#FFFFFF`, borde `#DFE8EF`, ítem activo menta `#EDF8F7` + indicador lateral verde clínico `#137E81`). En modo oscuro: `#12222F`.
- **Acción primaria:** verde clínico `#137E81` (hover `#0F686B`, contraste `4.95:1` sobre blanco — WCAG AA).
- **Titulares y texto principal:** azul profundo `#17344D` (`12.6:1` sobre blanco — WCAG AAA).
- **Superficies:** fondo `#F3F7FA`, tarjetas `#FFFFFF`, acento menta suave `#EDF8F7` / borde `#C2E5E2`.
- **PrimeVue 4 (`OdontoPreset`):** personalizado en `resources/js/app.js` con `semantic.primary`, `focusRing`, `formField`, `colorScheme.light/dark` y `components` (`button`, `card`, `dialog`, `datatable`, `tag`, `selectbutton`, `message`).

## 2. Consistencia de tema claro / oscuro

- `resources/js/Composables/useTheme.js`: estado singleton compartido entre navegaciones Inertia, sincronizando `.dark` (Tailwind), `.dark-mode` (PrimeVue) y `colorScheme`.
- `resources/views/app.blade.php`: script inline en `<head>` que aplica `theme_mode` antes del primer render.
- `resources/css/app.css`: `color-scheme: only light` / `only dark` para reducir interferencias del modo oscuro automático del navegador.

## 3. Corrección del menú desplegable de usuario (`TopBar.vue` / `Dropdown.vue`)

- Causa raíz: `width="52"` en `TopBar.vue` no existía en el mapa de `Dropdown.vue` (solo definía `48`), `TopBar` tenía `z-10` compitiendo con elementos `z-10` de `<main>`, y `Dropdown.vue` carecía de `pointerdown` fuera, soporte dark mode y roles ARIA.
- Corrección: `TopBar` en `relative z-30` (debajo de drawers `z-40`/`z-50`), `Dropdown` con mapa de anchos `48`–`64`, cierre con `pointerdown` fuera y `Escape`, `aria-haspopup="menu"`, `aria-expanded`, `role="menu"`, `DropdownLink` con `method`/`as` declarados y tema claro/oscuro consistente.

## 4. Pantallas y componentes actualizados en v0.2

- **Tokens y base:** `tailwind.config.js`, `resources/css/app.css`, `resources/js/app.js`, `resources/views/app.blade.php`.
- **Shell global:** `AuthenticatedLayout.vue`, `SideBar.vue`, `TopBar.vue`, `AppLogo.vue`, `Dropdown.vue`, `DropdownLink.vue`, `AppPageHeader.vue`, `AppEmptyState.vue`, `AppErrorState.vue`, `AppHomeButton.vue`.
- **Pantallas:**
  - `Auth/Login.vue` (identidad clínica azul profundo + formulario luminoso PrimeVue 4).
  - `Admin/Dashboard.vue` (hero clínico, botones de jornada real, tarjetas de áreas de trabajo con acentos y descripciones útiles).
  - `Clinica/Pacientes/Index.vue` (tarjeta unificada, búsqueda y tabla tabular OdontoNex).
  - `Clinica/Pacientes/Show.vue` (cabecera tipo historia clínica con franja verde clínico, avatar, badges, accesos clínicos por permiso y próximos turnos con tarjeta de fecha).
  - `Clinica/Profesionales/Index.vue` (tabla unificada OdontoNex).
  - `Clinica/Agenda/Index.vue` (leyenda de estados, vista Día tipo línea de tiempo y vista Semana con día de hoy destacado en `#137E81`).

## 5. Pendientes visuales para fases siguientes

- `Auth/{AceptarInvitacion,ActivarCuenta,OlvideContrasena,RestablecerContrasena}.vue` (retirar `style=` oscuros inline heredados).
- `Clinica/Pacientes/{Ficha,Odontograma,Tratamientos}.vue` (solo marco visual, sin alterar lógica SVG ni persistencia).
- `Plataforma/Clinicas/{Index,Show}.vue` y `Clinica/{Miembros,Seleccionar}.vue`.

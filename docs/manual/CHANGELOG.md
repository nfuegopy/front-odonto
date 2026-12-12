# Registro de cambios del manual

## 2.0 — 12/12/2026

Sistema documentado: API `3b46a01` · web `6bc1ed6` (rama `a1`, entorno de pruebas `odonto-lab`).

**Nuevo**
- **Manual completo reorganizado por tareas**, en 8 partes:
  - primeros pasos;
  - administración de la clínica;
  - pacientes;
  - profesionales;
  - agenda;
  - atención clínica;
  - preguntas frecuentes;
  - solución de problemas.
- **Material de apoyo:** glosario, ayuda rápida y tabla de roles (quién puede hacer qué).
- **Contenido nuevo:**
  - **Empleados:** alta, edición, desactivación y cuenta de acceso opcional.
  - **Reutilizar una persona ya registrada:** búsqueda, «Seleccionar», confirmación «Sí, reutilizar persona», en pacientes, profesionales y empleados.
  - **Vincular mi cuenta** como profesional.
  - **Diferencia entre persona, paciente, profesional, empleado y usuario.**
- **Manual de recepción** (nuevo). Describe la situación actual sin inventar funciones:
  - todavía no hay un rol propio de recepción;
  - el rol «Personal» no habilita módulos.
- **Manuales por rol** (plataforma, administración de clínica, odontólogo, recepción). Son reducidos y enlazan al manual completo.
- **Capturas nuevas** del diseño actual. Usan **datos ficticios** de clínicas de demostración e incluyen anotaciones numeradas discretas.
- **PDF** con portada, índice navegable, marcadores y versión en el pie. Se generan con `construir-pdf.mjs`.

**Avisos agregados (comportamiento actual verificado)**
- Desactivar a un empleado **no** le quita el acceso: hay que revocarlo desde Plataforma.
- Desactivar pacientes, profesionales y empleados se hace con un solo clic, sin confirmación.
- Los empleados registrados antes de esta versión pueden figurar «Sin persona vinculada» y todavía no se pueden vincular desde la edición.
- Para cambiar la contraseña propia se usa «¿Olvidaste tu contraseña?». No hay pantalla de cambio.

**Reemplaza**
- El borrador `docs/MANUAL_USUARIO.md` (v1.x). Ahora es un enlace a este manual.
- Los manuales PDF v1.1 del 10/12/2026, guardados fuera del repositorio en `docs/manuales/`.
- **Contenido v1.1 que se conservó por seguir vigente:** procedimientos de odontograma, tratamientos, presupuesto, invitaciones y roles.

## 1.1 — 10/12/2026

Manuales PDF por rol (plataforma, administración de clínica, odontólogo) con capturas enmascaradas. Fuera del repositorio.

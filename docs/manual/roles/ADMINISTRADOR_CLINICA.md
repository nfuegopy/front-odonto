# Manual del administrador de clínica

| | |
|---|---|
| **Versión del manual** | 2.0 · 12/12/2026 |
| **Versión del sistema** | API `3b46a01` · web `6bc1ed6` |
| **Manual completo** | [MANUAL_USUARIO.md](../MANUAL_USUARIO.md) |

Datos de ejemplo ficticios. El nombre que aparece en pantalla es provisorio.

## 1. Tu rol

Organizás el consultorio: pacientes, profesionales, empleados, horarios y agenda.

Con **solo** este rol **no ves información clínica** (antecedentes, consultas, odontograma ni tratamientos). Si además atendés, necesitás también el rol **Odontólogo/a**: ver la sección 9.

![Inicio de la clínica](../img/inicio-administracion.jpg)

Menú: **Agenda**, **Pacientes**, **Profesionales**, **Empleados** y **Equipo de la clínica**. Todas las horas son de **Paraguay**.

## 2. Antes de registrar a alguien: buscá si ya existe

Pacientes, profesionales y empleados comparten la misma **persona**. Antes de cargar datos nuevos:

1. En el buscador del formulario, escribí el **documento** o **«Nombre Apellido»** → **Buscar**.
2. Si aparece, presioná **Seleccionar** → **Sí, reutilizar persona**.

![Coincidencia encontrada](../img/reutilizar-1-buscar.jpg)
![Confirmación explícita](../img/reutilizar-2-confirmar.jpg)

Más detalle en [2.6 Reutilizar una persona](../MANUAL_USUARIO.md#p2-reutilizar).

## 3. Pacientes

1. **Pacientes** → **Nuevo paciente**.
2. Buscá si ya existe. Si no, **Nombre** y **Apellido** (obligatorios) y los demás datos que tengas.
3. **Responsable legal** para menores (opcional).
4. **Registrar paciente**: recibe el número de ficha siguiente.

- **Editar datos** y **Desactivar** están en el detalle del paciente. Desactivar **no borra**.
- El documento **no se repite** en la clínica: el sistema responde *«Ya existe una persona con ese documento en esta clínica.»*

Detalle: [Parte 3](../MANUAL_USUARIO.md#parte-3).

## 4. Profesionales

1. **Profesionales** → **Nuevo profesional** → persona, **Especialidad** y **Matrícula** → **Registrar profesional**.
2. **Cuenta de acceso:** vinculá la cuenta del odontólogo. Sin ese vínculo, no ve «Mis turnos» ni puede atender.
3. **Vincular mi cuenta:** si vos también atendés, elige tu cuenta con un clic.
4. **Reloj** → **Agregar bloque** → **Guardar horario**: horarios de atención.

![Profesional creado reutilizando una persona](../img/reutilizar-3-vinculada.jpg)

Detalle: [Parte 4](../MANUAL_USUARIO.md#parte-4).

## 5. Empleados

Recepción, asistentes, limpieza o administración.

1. **Empleados** → **Nuevo empleado**.
2. Buscá si la persona ya existe (por ejemplo, es paciente). Si no, cargá sus datos.
3. **Código laboral** (por ejemplo `REC-001`), **Nombre visible** (opcional) y **Cuenta de acceso** (opcional).
4. **Registrar empleado** → aparece *«Empleado registrado.»*

![Empleados](../img/empleados-lista.jpg)

> - Registrar un empleado o vincularle una cuenta **no le da acceso ni permisos**.
> - **Desactivar** un empleado **no le quita el acceso** si tenía cuenta: pedí a la plataforma **Revocar acceso**.
> - El ícono de desactivar actúa **con un solo clic**. Si te equivocaste, volvé a tocarlo.
> - Los empleados registrados antes de esta versión pueden figurar como «Sin persona vinculada». Todavía no se pueden vincular desde la edición.

Detalle: [2.5 Registrar empleados](../MANUAL_USUARIO.md#p2-empleados).

## 6. Agenda

Ves **toda** la agenda de la clínica.

1. **Nuevo turno** → **Paciente**, **Profesional**, **Fecha**, **Hora**, **Duración** y motivo (sin datos clínicos) → **Agendar**.
2. En la vista **Día**: **Confirmar**, **Reprogramar** o **Cancelar** (con motivo; no se deshace). **Asistió** y **Ausente** aparecen a la hora del turno.
3. **Permitir fuera del horario de atención (excepción):** solo para casos especiales.
4. **Engranaje:** duración predeterminada e intervalo de horarios sugeridos.

![Agenda del día](../img/agenda-dia.jpg)

Detalle: [Parte 5](../MANUAL_USUARIO.md#parte-5).

## 7. Equipo de la clínica

Lista las cuentas con acceso y sus roles. Las **invitaciones**, los **cambios de rol** y **revocar el acceso** los hace la **administración de plataforma**.

## 8. Lo que tu rol no ve

Ficha clínica, odontograma y tratamientos muestran **«Sin permiso»**. Es correcto: la información de salud la ven solo los odontólogos.

## 9. Si además sos odontólogo/a

Con los dos roles:

- **Mis turnos** filtra los tuyos y **Ver toda la agenda** vuelve a la vista completa.
- En tus turnos aparece **Atender**.
- Usá también el *Manual del odontólogo*.

## 10. Problemas frecuentes

| Mensaje | Qué hacer |
|---|---|
| «Ya existe una persona con ese documento…» | Reutilizá a esa persona |
| «Esta persona ya tiene una ficha laboral en esta clínica.» | Editá el empleado existente |
| «Ya existe un empleado con ese código…» | Usá otro código |
| «Esa cuenta ya está vinculada a otro profesional / empleado…» | Una cuenta, una ficha de cada tipo |
| «El profesional ya tiene un turno en ese horario.» | Otro horario |
| Un odontólogo no ve «Mis turnos» | Vinculá su cuenta (sección 4) |

Todos los mensajes: [Parte 8](../MANUAL_USUARIO.md#parte-8).

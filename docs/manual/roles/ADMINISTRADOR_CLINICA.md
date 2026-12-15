# Manual del administrador de clínica

| | |
|---|---|
| **Versión del manual** | 2.3 · 15/12/2026 |
| **Versión del sistema** | API `8947f7b` · web `256ff79` |
| **Manual completo** | [MANUAL_USUARIO.md](../MANUAL_USUARIO.md) |

Datos de ejemplo ficticios. El nombre que aparece en pantalla es provisorio.

## 1. Tu rol

Organizás el consultorio: pacientes, profesionales, empleados, horarios y agenda.

Con **solo** este rol **no ves información clínica** (antecedentes, consultas, odontograma ni tratamientos). Si además atendés, necesitás también el rol **Odontólogo/a**: ver la sección 9.

![Inicio de la clínica](../img/inicio-administracion.jpg)

Menú: **Agenda**, **Pacientes**, **Profesionales**, **Empleados** y **Equipo de la clínica**. Todas las horas son de **Paraguay**.

## 2. Antes de registrar a alguien: buscá si ya existe

Pacientes, profesionales y empleados comparten la misma **persona**. Antes de cargar datos nuevos:

1. En el buscador del formulario, escribí el **documento**, **un apellido** o el **nombre completo** (al menos 2 letras) → **Buscar**.
2. Si aparece, presioná **Seleccionar** → **Sí, reutilizar persona**.
3. Si dice *«No se encontraron coincidencias en esta clínica»*, cargá a la persona nueva. Si aparece en rojo *«No se pudo comprobar si la persona ya existe…»*, **no registres**: reintentá.

![Coincidencia encontrada](../img/reutilizar-1-buscar.jpg)
![Confirmación explícita](../img/reutilizar-2-confirmar.jpg)

Más detalle en [2.6 Reutilizar una persona](../MANUAL_USUARIO.md#p2-reutilizar).

## 3. Pacientes

1. **Pacientes** → **Nuevo paciente**.
2. Buscá si ya existe. Si no, **Nombre** y **Apellido** (obligatorios) y los demás datos que tengas.
3. **Responsable legal** para menores (opcional).
4. **Registrar paciente**: recibe el número de ficha siguiente.

- **Editar datos** y **Desactivar** están en el detalle del paciente. Desactivar **pide confirmación** y **no borra**.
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

Registrar un empleado o vincularle una cuenta **no le da acceso ni permisos**: eso lo dan los roles que asigna la plataforma. Para el mostrador, el rol es **Recepción**.

**Empleado antiguo «Sin persona vinculada»:** lápiz → buscá a la persona arriba → **Seleccionar** → **Sí, reutilizar persona** → **Guardar cambios**. Una vez vinculado no se puede cambiar a otra persona.

![Vincular un empleado antiguo](../img/empleado-vincular-antiguo.jpg)

**Desactivar:** el ícono de la fila abre **Desactivar empleado**. Si tiene cuenta, **tenés que elegir**:

- **Revocar también su acceso al sistema:** para bajas definitivas. Pierde el acceso a **esta** clínica enseguida.
- **Mantener su acceso activo:** solo se desactiva la ficha laboral.

![Decisión al desactivar un empleado con cuenta](../img/empleado-desactivar-con-cuenta.jpg)

![Cuenta protegida: el sistema no permite revocarla desde Empleados](../img/empleado-revocar-protegido.jpg)

> - Volver a **activar** la ficha **no devuelve** el acceso revocado: la plataforma tiene que reinvitar a la persona.
> - **«Revocar» solo funciona con cuentas de Recepción o Personal administrativo.** Si la cuenta es tuya, o tiene rol de odontólogo o de administrador, aparece *«Tu rol en esta clínica no permite esta acción.»* y no se cambia nada. En ese caso desactivá eligiendo **Mantener su acceso** y pedí la revocación a la plataforma.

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

Lista las cuentas con acceso y sus roles. Las **invitaciones** y los **cambios de rol** los hace la **administración de plataforma**. Para dar acceso a alguien de recepción, pedí el rol **Recepción**: maneja pacientes y agenda sin ver datos clínicos ni administrar la clínica.

### Procedimientos propios

En **Procedimientos** → **Nuevo procedimiento propio** cargás los que solo ofrece tu clínica. Los odontólogos los encuentran en los planes marcados como **Propio**. Cambiarlos o desactivarlos no modifica los planes ya cargados.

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

# Manual de recepción y personal administrativo

| | |
|---|---|
| **Versión del manual** | 2.0 · 12/12/2026 |
| **Versión del sistema** | API `3b46a01` · web `6bc1ed6` |
| **Manual completo** | [MANUAL_USUARIO.md](../MANUAL_USUARIO.md) |

Datos de ejemplo ficticios. Este manual **no incluye funciones clínicas**: antecedentes, consultas, odontograma y tratamientos son solo para odontólogos.

## 1. Antes de empezar: qué acceso tenés

Lo que ves depende del **rol** que tu clínica le dio a tu cuenta:

| Tu cuenta tiene… | Qué ves | Qué podés hacer |
|---|---|---|
| Rol **Personal** | *«Tu rol en esta clínica todavía no tiene módulos habilitados.»* | Nada todavía. Este rol no habilita pantallas. |
| Rol **Administrador de clínica** | Agenda, Pacientes, Profesionales, Empleados, Equipo | Las tareas de este manual |
| Ninguna cuenta | — | Estar registrado como **empleado** **no** da acceso al sistema |

![Cuenta con rol Personal: sin módulos habilitados](../img/inicio-sin-modulos.jpg)

> **Situación actual:** el sistema todavía **no tiene un rol propio de recepción**. Para dar turnos y registrar pacientes, la clínica tiene que darte el rol **Administrador de clínica**. Ese rol no da acceso a datos clínicos, pero sí permite gestionar profesionales y empleados. Usá **solo** las funciones de este manual, salvo que la clínica te indique otra cosa.

Ingresar, recuperar la contraseña y salir: ver [Parte 1](../MANUAL_USUARIO.md#parte-1).

## 2. Registrar un paciente sin duplicarlo

1. **Pacientes** → **Nuevo paciente**.
2. **Buscá primero** por documento o por «Nombre Apellido» → **Buscar**.
   - Si aparece con la etiqueta **«Ya es paciente»**: **no lo registres de nuevo**. Cerrá el formulario y buscalo en la lista.
   - Si aparece como **Profesional** o **Empleado**: presioná **Seleccionar** → **Sí, reutilizar persona**.
3. Si no existe: **Nombre** y **Apellido** (obligatorios), documento, fecha de nacimiento, teléfono, correo, dirección y ciudad.
4. Para menores: **Responsable legal** (otro paciente de la clínica y la relación).
5. **Registrar paciente**: se asigna el número de ficha.

![El sistema avisa que Ana Benítez ya es paciente](../img/paciente-nuevo-coincidencia.jpg)

**Consejos:**

- El documento se puede escribir con o sin puntos: `4.567.890` y `4567890` son el mismo.
- Si la persona no tiene documento, revisá bien las coincidencias por nombre antes de registrar.
- Ante la duda, **no registres** y consultá a la administración: es más fácil completar un registro que unir dos.

## 3. Buscar y actualizar datos de un paciente

**Pacientes** → buscador (nombre, apellido, documento o ficha) → abrí al paciente → **Editar datos**.

![Datos del paciente y próximos turnos](../img/paciente-datos.jpg)

> Los botones de ficha clínica, odontograma y tratamientos son **solo para odontólogos**. Si los abrís, vas a ver **«Sin permiso»**. Es lo esperado.

## 4. Dar un turno

1. **Agenda** → **Nuevo turno**.
2. **Paciente:** escribí 2 letras o más del nombre, documento o ficha. Si no existe, usá **Registrar paciente**.
3. **Profesional**, **Fecha**, **Hora** y **Duración**. El sistema sugiere **horarios disponibles**.
4. **Motivo de la consulta:** breve y **sin datos de salud**. Por ejemplo, «Control» o «Limpieza».
5. **Agendar**.

![Nuevo turno](../img/turno-nuevo.jpg)

No uses **Permitir fuera del horario de atención (excepción)** sin autorización de la administración.

## 5. Confirmar, reprogramar o cancelar

En la vista **Día** de la agenda:

| Botón | Cuándo |
|---|---|
| **Confirmar** | El paciente confirmó que viene |
| **Reprogramar** | Cambia la fecha, la hora o el profesional |
| **Cancelar** | Pide un motivo. **No se puede deshacer.** |
| **Asistió / Ausente** | Aparecen cuando llega la hora del turno |

![Agenda del día](../img/agenda-dia.jpg)

El botón **Atender** abre la consulta clínica. Lo usa **el odontólogo**, no recepción.

## 6. Problemas frecuentes

| Mensaje o situación | Qué hacer |
|---|---|
| «Tu rol en esta clínica todavía no tiene módulos habilitados.» | Pedí a la administración el acceso que corresponda (sección 1) |
| «Ya existe una persona con ese documento en esta clínica.» | Buscá a esa persona en lugar de registrarla |
| «El profesional ya tiene un turno en ese horario.» / «El paciente ya tiene un turno en ese horario.» | Elegí otro horario |
| «No quedan horarios libres ese día.» | Otra fecha u otro profesional |
| «Sin permiso» en una ficha clínica | Es correcto: es información solo para odontólogos |
| «Tu sesión expiró. Iniciá sesión nuevamente.» | Ingresá de nuevo |

Todos los mensajes: [Parte 8](../MANUAL_USUARIO.md#parte-8).

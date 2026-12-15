# Manual de recepción

| | |
|---|---|
| **Versión del manual** | 2.4 · 15/12/2026 |
| **Versión del sistema** | API `2870a95` · web `f6678e8` |
| **Manual completo** | [MANUAL_USUARIO.md](../MANUAL_USUARIO.md) |

Datos de ejemplo ficticios. Este manual **no incluye funciones clínicas**: antecedentes, consultas, odontograma, diagnósticos y tratamientos son solo para odontólogos.

## 1. Tu rol: Recepción

Con el rol **Recepción** atendés el mostrador: pacientes y turnos de **toda** la clínica.

| Podés | No podés |
|---|---|
| Buscar, registrar y editar pacientes | Ver ficha clínica, odontograma, diagnósticos ni tratamientos |
| Ver profesionales y sus horarios | Registrar o editar profesionales, ni cambiar horarios |
| Dar, confirmar, reprogramar y cancelar turnos de cualquier profesional | Agendar **fuera del horario** de atención |
| Registrar **Asistió** o **Ausente** a la hora del turno | Desactivar pacientes |
| | Ver o gestionar empleados, el equipo ni los roles |

Al entrar ves **Agenda**, **Pacientes** y **Profesionales**:

![Inicio con el rol Recepción](../img/inicio-recepcion.jpg)

> **¿No ves esos menús?** Si aparece *«Tu rol en esta clínica todavía no tiene módulos habilitados»*, tu cuenta no tiene el rol Recepción, sino el rol «Personal administrativo (futuro)», que no habilita pantallas. Pedí a la administración de tu clínica que solicite a la plataforma el rol **Recepción**.

Ingresar, recuperar la contraseña y salir: ver [Parte 1](../MANUAL_USUARIO.md#parte-1).

## 2. Registrar un paciente sin duplicarlo

1. **Pacientes** → **Nuevo paciente**.
2. **Buscá primero** en el recuadro de arriba: documento (con o sin puntos), un apellido o el nombre completo → **Buscar**.
   - Si aparece con **«Ya es paciente»**: **no lo registres de nuevo**. Cerrá el formulario y abrilo desde la lista.
   - Si aparece como **Profesional** o **Empleado**: presioná **Seleccionar** → **Sí, reutilizar persona**.
   - Si dice *«No se encontraron coincidencias en esta clínica»*: seguí con el paso 3.
   - Si aparece en rojo *«No se pudo comprobar si la persona ya existe…»*: **esperá y volvé a buscar** antes de registrar.
3. **Nombre** y **Apellido** (obligatorios). Si los tenés: documento, fecha de nacimiento, teléfono, correo, dirección y ciudad. Para la ciudad, elegí primero el departamento.
4. Para menores: **Responsable legal** (otro paciente de la clínica y la relación).
5. **Registrar paciente**: se asigna el número de ficha.

![El sistema avisa que Ana Benítez ya es paciente](../img/paciente-nuevo-coincidencia.jpg)

*Ejemplo:* llega «Luis Fernández». Buscás `1234567` y aparece como paciente: no lo registrás de nuevo, solo le das el turno.

## 3. Buscar y actualizar datos

**Pacientes** → buscador (nombre, apellido, documento o ficha) → abrí al paciente → **Editar datos**.

![Pacientes con el rol Recepción](../img/pacientes-recepcion.jpg)

Los accesos a ficha clínica, odontograma y tratamientos son para odontólogos. Si los abrís, vas a ver **«Sin permiso»**. Es lo esperado.

![La ficha clínica no está disponible para recepción](../img/sin-permiso-ficha-recepcion.jpg)

## 4. Dar un turno

1. **Agenda** → **Nuevo turno**.
2. **Paciente:** escribí 2 letras o más del nombre, documento o ficha. Si no existe, usá **Registrar paciente**.
3. **Profesional**, **Fecha**, **Hora** y **Duración**. El sistema sugiere **horarios disponibles**.
4. **Motivo de la consulta:** breve y **sin datos de salud**. Por ejemplo, «Control» o «Limpieza».
5. **Agendar**.

![Nuevo turno](../img/turno-nuevo.jpg)

- **No podés agendar fuera del horario** del profesional. Si el paciente necesita un horario especial, pedíselo a la administración de la clínica.
- El sistema no permite dos turnos superpuestos para el mismo profesional ni para el mismo paciente.

## 5. Confirmar, reprogramar o cancelar

En la vista **Día** de la agenda ves todos los profesionales:

![Agenda del día en recepción](../img/agenda-recepcion.jpg)

| Botón | Cuándo |
|---|---|
| **Confirmar** | El paciente confirmó que viene |
| **Reprogramar** | Cambia la fecha, la hora o el profesional |
| **Cancelar** | Pide un motivo. **No se puede deshacer.** |
| **Asistió / Ausente** | Aparecen cuando llega la hora del turno |

## 6. Problemas frecuentes

| Mensaje o situación | Qué hacer |
|---|---|
| «Tu rol en esta clínica todavía no tiene módulos habilitados.» | Pedí el rol **Recepción** (sección 1) |
| «Ya existe una persona con ese documento en esta clínica.» | Buscá a esa persona en lugar de registrarla |
| «El profesional ya tiene un turno en ese horario.» / «El paciente ya tiene un turno en ese horario.» | Elegí otro horario |
| «No quedan horarios libres ese día.» / fuera del horario | Otra fecha u otro profesional. Las excepciones las hace la administración. |
| «La asistencia se registra cuando llega la hora del turno.» | Esperá a la hora del turno |
| «Sin permiso» en una ficha clínica | Es correcto: es información solo para odontólogos |
| «Tu sesión expiró. Iniciá sesión nuevamente.» | Ingresá de nuevo |

Todos los mensajes: [Parte 8](../MANUAL_USUARIO.md#parte-8).

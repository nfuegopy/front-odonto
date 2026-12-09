# Sistema Odontológico — Manual de usuario

**Versión:** 0.9 (borrador) · **Fecha:** 09/12/2026 · **Alcance:** clínicas, personal, pacientes, profesionales y agenda.

> Este manual describe el sistema tal como funciona hoy. Los módulos de historia clínica, odontograma, tratamientos y facturación todavía no están disponibles.

---

## Índice

1. [Conceptos básicos](#1-conceptos-básicos)
2. [Ingresar al sistema](#2-ingresar-al-sistema)
3. [La pantalla principal](#3-la-pantalla-principal)
4. [Roles y permisos](#4-roles-y-permisos)
5. [Pacientes](#5-pacientes)
6. [Profesionales y horarios de atención](#6-profesionales-y-horarios-de-atención)
7. [Agenda](#7-agenda)
8. [Equipo de la clínica](#8-equipo-de-la-clínica)
9. [Administración de plataforma](#9-administración-de-plataforma)
10. [Preguntas frecuentes y mensajes](#10-preguntas-frecuentes-y-mensajes)
11. [Buenas prácticas de seguridad](#11-buenas-prácticas-de-seguridad)

---

## 1. Conceptos básicos

| Término | Qué significa |
|---|---|
| **Clínica** | Consultorio o centro odontológico. Cada clínica tiene sus propios pacientes, profesionales y agenda. Los datos **nunca** se comparten entre clínicas. |
| **Cuenta** | Lo que se usa para ingresar: un correo y una contraseña. Una persona tiene una sola cuenta aunque trabaje en varias clínicas. |
| **Membresía** | El acceso de una cuenta a una clínica, con uno o más **roles**. |
| **Rol** | Define qué puede hacer la cuenta en esa clínica: *Administrador de clínica* u *Odontólogo/a*. Se pueden tener ambos a la vez. |
| **Persona** | Los datos de identidad y contacto de alguien dentro de una clínica. Una misma persona puede ser **paciente** y **profesional** sin cargarse dos veces. |
| **Paciente** | Persona atendida por la clínica. **No necesita cuenta** para usar el sistema. Tiene un **número de ficha** propio de la clínica. |
| **Profesional** | Odontólogo/a que atiende en la clínica, con su especialidad y matrícula. Puede existir **sin cuenta**; si la tiene, se **vincula** para que vea su agenda. |
| **Turno** | Cita de un paciente con un profesional en una fecha y hora. |

Todas las fechas y horas se muestran en **hora de Paraguay**.

---

## 2. Ingresar al sistema

1. Abrí la dirección del sistema e ingresá tu **correo** y **contraseña**.
2. Si tu cuenta tiene acceso a **una sola clínica**, entrás directamente a ella.
3. Si tenés acceso a **varias clínicas**, elegí con cuál trabajar. Podés cambiarla después con **Cambiar clínica** (arriba, junto al nombre de la clínica).

**Primera vez (invitación):** el administrador te envía una invitación por correo. Abrí el enlace, definí tu contraseña (mínimo 8 caracteres) y aceptá. Después ingresá normalmente.

**¿Olvidaste tu contraseña?** En la pantalla de ingreso elegí **¿Olvidaste tu contraseña?**, escribí tu correo y seguí las instrucciones del mensaje (el código vence en 1 hora).

**Cerrar sesión:** menú con tus iniciales (arriba a la derecha) → **Cerrar sesión**.

> Si ves "Tu sesión expiró", volvé a ingresar. Si ves "Tu cuenta no tiene acceso activo a ninguna clínica", pedí una invitación al administrador.

---

## 3. La pantalla principal

- **Barra superior:** la clínica en la que estás trabajando, el botón de **modo claro/oscuro** (luna/sol) y tu nombre con tus roles en esa clínica.
- **Menú lateral:** muestra **solo** las secciones que tu rol puede usar. **Inicio** siempre te devuelve al panel principal; también podés usar el logo o **Volver al inicio** en cada pantalla.
- **Panel de inicio:** accesos directos a los módulos disponibles para vos.

---

## 4. Roles y permisos

| Acción | Administrador de clínica | Odontólogo/a |
|---|:---:|:---:|
| Ver pacientes | ✔ | ✔ |
| Registrar pacientes nuevos | ✔ | — |
| Editar datos de pacientes | ✔ | ✔ |
| Activar / desactivar pacientes | ✔ | — |
| Ver profesionales | ✔ | ✔ |
| Registrar y editar profesionales, horarios | ✔ | — |
| Ver y gestionar **toda** la agenda de la clínica | ✔ | — |
| Ver y gestionar **sus propios** turnos | ✔ (si tiene ficha) | ✔ (con ficha vinculada) |
| Agendar fuera del horario de atención (excepción) | ✔ | — |
| Configurar la agenda (duración, intervalo) | ✔ | — |
| Ver el equipo de la clínica | ✔ | — |

- Quien tiene **los dos roles** suma ambos permisos: administra la clínica y además trabaja como odontólogo/a (con el botón **Mis turnos** en la agenda).
- La especialidad de un profesional **no** da permisos: los permisos los da el rol de su cuenta.
- El sistema verifica los permisos **en cada operación**. Si te quitan un rol, el cambio rige desde tu próxima acción.

---

## 5. Pacientes

Menú **Pacientes**.

### 5.1 Buscar
Escribí en el buscador un **nombre**, **apellido**, **número de documento** o **número de ficha**. No hace falta escribir tildes. Con el filtro de estado podés ver solo activos o inactivos.

### 5.2 Registrar un paciente (Administrador de clínica)
1. **Nuevo paciente**.
2. Completá **Nombre** y **Apellido** (obligatorios) y, si los tenés: tipo y número de documento, fecha de nacimiento, teléfono, correo, dirección y ciudad. El documento se puede cargar con o sin puntos.
3. Mientras escribís, el sistema busca **posibles coincidencias en la clínica**:
   - Si la persona **ya existe** (por ejemplo, es profesional de la clínica), elegí **Usar esta persona**: no se duplican sus datos.
   - Si figura **Ya es paciente**, no la registres de nuevo: buscala en la lista.
4. Opcional: **Responsable legal** (para menores u otros casos): buscá a otro paciente de la clínica e indicá la relación (madre, padre, tutor legal, cónyuge, otro).
5. **Registrar paciente**. Se asigna el **número de ficha** siguiente de la clínica.

> Un mismo documento no puede repetirse dentro de la clínica. Si aparece "Ya existe una persona con ese documento en esta clínica", buscá a esa persona.

### 5.3 Ficha del paciente
Hacé clic en el nombre para ver: datos personales, edad (se calcula sola), responsable legal y **próximos turnos** (6 semanas).

### 5.4 Editar
Botón del lápiz (en la lista o en la ficha) → modificá los datos → **Guardar cambios**. Los datos que no cambies se conservan.

### 5.5 Activar / desactivar (Administrador de clínica)
Botón de **desactivar** (círculo tachado) o **Activar**. Un paciente inactivo no se borra, conserva su historia y no puede recibir turnos nuevos.

---

## 6. Profesionales y horarios de atención

Menú **Profesionales**.

### 6.1 Registrar un profesional (Administrador de clínica)
1. **Nuevo profesional**.
2. Nombre y apellido (o **Usar esta persona** si ya está registrada, por ejemplo como paciente).
3. **Especialidad** y **matrícula** (la matrícula no puede repetirse en la clínica).
4. **Cuenta de acceso** (opcional): elegí la cuenta del odontólogo/a si ya es miembro de la clínica. Así podrá ver **su agenda**. Sin cuenta, el profesional igual puede tener turnos.
5. **Registrar profesional**.

### 6.2 Vincular una cuenta después
Lápiz → **Cuenta de acceso** → elegí la cuenta → **Guardar cambios**. La columna **Cuenta** muestra el correo vinculado.

### 6.3 Horario de atención
1. Botón del **reloj** del profesional.
2. **Agregar bloque**: día, hora de inicio y fin. Se pueden cargar varios bloques por día (mañana y tarde). Atajo: **Lunes a viernes 08–12 y 14–18**.
3. **Guardar horario**.

Con horario cargado, la agenda **solo acepta turnos dentro de esos bloques** y sugiere los horarios libres. Sin horario, no hay restricción.

### 6.4 Activar / desactivar
Un profesional inactivo no recibe turnos nuevos y conserva sus turnos e historial.

---

## 7. Agenda

Menú **Agenda**. Todas las horas están en **hora de Paraguay**.

### 7.1 Qué agenda ves
- **Administrador de clínica:** toda la agenda; podés filtrar por profesional. Si además sos profesional, el botón **Mis turnos** muestra solo los tuyos y **Ver toda la agenda** vuelve a la vista completa.
- **Odontólogo/a:** el aviso **Mi agenda** indica que ves y gestionás **solo tus turnos**. Si ves "Tu cuenta no está vinculada a una ficha profesional", pedí al administrador que vincule tu cuenta (punto 6.2).

### 7.2 Moverse por la agenda
- **Día** / **Semana** (la semana empieza el lunes).
- Flechas para día/semana anterior o siguiente, **Hoy**, o elegí una fecha en el calendario.
- En la vista semanal, hacé clic en el nombre del día para verlo en detalle.

### 7.3 Agendar un turno
1. **Nuevo turno** (o **+ Agendar** en un día).
2. **Paciente:** escribí al menos 2 letras del nombre, documento o ficha. ¿No está? **Registrar paciente**.
3. **Profesional** (si sos odontólogo/a, ya aparece tu ficha).
4. **Fecha**, **hora** y **duración** (la duración sugerida es la configurada por la clínica).
5. Si el profesional tiene horario, aparecen los **horarios disponibles**: hacé clic en uno.
6. **Motivo** (opcional, sin datos clínicos sensibles).
7. **Agendar**.

El sistema **no permite** que un profesional o un paciente tengan dos turnos superpuestos. Si pasa, verás el aviso correspondiente y podrás elegir otro horario.

### 7.4 Estados del turno

| Estado | Significado |
|---|---|
| **Agendado** | Turno creado, pendiente de confirmar. |
| **Confirmado** | El paciente confirmó la asistencia. |
| **Asistió** / **Ausente** | Se registra cuando llega la hora del turno. |
| **Cancelado** | El horario queda libre. No se puede deshacer. |

### 7.5 Acciones
- **Confirmar**.
- **Reprogramar:** nueva fecha, hora, duración o profesional. El turno vuelve a **Agendado** hasta que se confirme de nuevo.
- **Cancelar:** con motivo opcional.
- **Asistió / Ausente:** disponibles desde la hora del turno.

### 7.6 Excepciones y configuración (Administrador de clínica)
- **Permitir fuera del horario de atención:** casilla en el formulario para casos especiales.
- **Configuración de agenda** (engranaje): duración predeterminada de la consulta e intervalo entre horarios sugeridos.

---

## 8. Equipo de la clínica

Menú **Equipo de la clínica** (Administrador de clínica): lista de las cuentas con acceso a la clínica, sus roles y su estado. Las invitaciones y los cambios de roles los gestiona el administrador de plataforma (punto 9).

---

## 9. Administración de plataforma

Solo para el **administrador de plataforma** (menú **Plataforma → Clínicas**). Este rol administra clínicas y accesos; **no** da acceso a los datos clínicos de ninguna clínica.

### 9.1 Clínicas
- **Nueva clínica:** nombre, código opcional y estado.
- Buscar por nombre o código y filtrar por estado. Abrir una clínica para ver su detalle.

### 9.2 Invitar personal
1. Detalle de la clínica → **Invitar**.
2. Correo, nombre opcional y rol(es): **Administrador de clínica** y/o **Odontólogo/a**.
3. La invitación vence a las **48 horas**; se puede **reenviar** (hasta 5 veces) o **revocar** mientras esté pendiente.

### 9.3 Agregar o quitar un rol a un miembro
En **Personal** de la clínica:
- **+ Administrador de clínica** / **+ Odontólogo/a**: agrega el rol a la **misma cuenta**, sin crear otra. Sus permisos pasan a ser la suma de sus roles.
- **×** junto a un rol: lo quita y conserva los demás. No se puede quitar el último rol: para eso está **Revocar acceso**.
- Todos los cambios quedan registrados en la auditoría.

### 9.4 Revocar acceso
**Revocar acceso** quita la membresía completa de la clínica. La persona deja de poder operar desde su próxima acción; no se borra su historial.

---

## 10. Preguntas frecuentes y mensajes

| Mensaje | Qué hacer |
|---|---|
| "Credenciales inválidas" | Revisá correo y contraseña, o usá **¿Olvidaste tu contraseña?** |
| "Tu cuenta no tiene acceso activo a ninguna clínica" | Pedí una invitación al administrador. |
| "Tu acceso a la clínica seleccionada cambió" | Te quitaron o cambiaron el acceso: elegí otra clínica o consultá al administrador. |
| "Ya existe una persona con ese documento en esta clínica" | Buscá a esa persona en lugar de cargarla de nuevo. |
| "El profesional / el paciente ya tiene un turno en ese horario" | Elegí otro horario (los sugeridos ya están libres). |
| "El horario está fuera de la atención configurada para el profesional" | Elegí un horario dentro de su atención, o pedí una excepción al administrador. |
| "Solo podés gestionar tus propios turnos" | Como odontólogo/a solo gestionás tu agenda. |
| "Módulo en preparación" | Ese módulo todavía no está habilitado en el servidor. |
| "Sin permiso" | Tu rol no permite esa acción. |

**¿Por qué no veo un botón que otro usuario sí ve?** Porque el menú y los botones dependen de tus roles en la clínica.

**¿Puedo trabajar en dos clínicas?** Sí, con la misma cuenta. Elegí la clínica al ingresar o con **Cambiar clínica**; cada clínica muestra solo sus propios datos.

---

## 11. Buenas prácticas de seguridad

- No compartas tu contraseña ni la anotes en lugares visibles. Cerrá sesión en computadoras compartidas.
- Cargá solo los datos necesarios. El campo **Motivo** del turno no es para datos clínicos sensibles.
- Si una persona deja la clínica, pedí que se **revoque su acceso**.
- Si sospechás un acceso indebido, cambiá tu contraseña y avisá al administrador.

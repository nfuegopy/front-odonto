# Manual de usuario del sistema odontológico

| | |
|---|---|
| **Versión del manual** | 2.0 |
| **Fecha de actualización** | 12/12/2026 |
| **Versión del sistema documentada** | API `3b46a01` · web `6bc1ed6` (rama `a1`, entorno de pruebas) |
| **Para quién** | Personal de clínicas odontológicas: administración, odontólogos, recepción y administración de plataforma |

> **Sobre el nombre.** En pantalla aparece el nombre provisorio del producto. El nombre comercial definitivo todavía no está decidido; en este manual decimos simplemente **«el sistema»**.
>
> **Sobre los ejemplos.** Todas las personas, documentos, correos y clínicas de este manual son **ficticios** (por ejemplo, «Clínica Demo Centro» o la paciente «Ana Benítez»). Nunca uses datos reales de pacientes para practicar.

Hay versiones reducidas de este manual para cada rol: ver [Manuales por rol](#manuales-por-rol).

---

## Índice

- [Parte 1 — Primeros pasos](#parte-1)
  - [1.1 Ingresar al sistema](#p1-ingresar) · [1.2 Activar tu cuenta](#p1-activar) · [1.3 Recuperar la contraseña](#p1-recuperar) · [1.4 Elegir una clínica](#p1-clinica) · [1.5 El menú principal](#p1-menu) · [1.6 Cerrar sesión](#p1-salir)
- [Parte 2 — Administrar una clínica](#parte-2)
  - [2.1 Roles: quién puede hacer qué](#p2-roles) · [2.2 Usuario, profesional y empleado](#p2-diferencias) · [2.3 Invitar colaboradores](#p2-invitar) · [2.4 Equipo de la clínica](#p2-equipo) · [2.5 Registrar empleados](#p2-empleados) · [2.6 Reutilizar una persona ya registrada](#p2-reutilizar) · [2.7 Configuración de la agenda](#p2-config)
- [Parte 3 — Pacientes](#parte-3)
- [Parte 4 — Profesionales](#parte-4)
- [Parte 5 — Agenda](#parte-5)
- [Parte 6 — Atención clínica](#parte-6)
- [Parte 7 — Preguntas frecuentes](#parte-7)
- [Parte 8 — Solución de problemas](#parte-8)
- [Glosario](#glosario) · [Ayuda rápida](#ayuda-rapida) · [Manuales por rol](#manuales-por-rol)

---

<a id="parte-1"></a>

## Parte 1 — Primeros pasos

<a id="p1-ingresar"></a>

### 1.1 Ingresar al sistema

**Quién:** todas las personas con cuenta.

1. Abrí la dirección del sistema en el navegador (Chrome, Edge o Firefox).
2. Escribí tu **Correo electrónico** (1) y tu **Contraseña** (2).
3. Presioná **Ingresar al sistema** (3).

**Resultado:** entrás al **Inicio** de tu clínica. Si trabajás en más de una, primero elegís cuál (ver [1.4](#p1-clinica)).

![Pantalla de ingreso: correo (1), contraseña (2), botón Ingresar al sistema (3) y enlace para recuperar la contraseña (4)](img/ingreso.jpg)

> **Si no podés entrar:** revisá que el correo esté bien escrito y que no tengas activadas las mayúsculas. Después de varios intentos fallidos el sistema pide esperar un minuto antes de volver a probar.

<a id="p1-activar"></a>

### 1.2 Activar tu cuenta (primera vez)

**Quién:** personas invitadas por la administración.

En el sistema **nadie se registra solo**: la cuenta se crea cuando la administración te **invita** a una clínica.

1. Abrí el correo de invitación y tocá el enlace.
2. Si todavía **no tenés cuenta**: escribí una **Contraseña** (mínimo 8 caracteres), repetila en **Repetir contraseña** y presioná **Activar cuenta y aceptar**.
3. Si **ya tenés cuenta** (por ejemplo, trabajás en otra clínica): iniciá sesión y presioná **Aceptar invitación**. La clínica nueva se suma a tu cuenta; no se crea otra.

**Resultado:** podés ingresar con tu correo y tu contraseña.

> La invitación **vence a las 48 horas**. Si venció, pedí que te la reenvíen.

<a id="p1-recuperar"></a>

### 1.3 Recuperar la contraseña

**Quién:** todas las personas con cuenta.

1. En la pantalla de ingreso, presioná **¿Olvidaste tu contraseña?**.
2. Escribí el correo de tu cuenta y presioná **Enviar código**.
3. Revisá tu correo: llega un **código** que vence en **1 hora** y sirve **una sola vez**.
4. Presioná **Ya tengo un código**, ingresalo, escribí tu contraseña nueva (mínimo 8 caracteres) y presioná **Guardar contraseña**.

![Recuperar la contraseña](img/recuperar-contrasena.jpg)

> Por seguridad, el sistema responde lo mismo exista o no la cuenta. Si no llega el correo, revisá **spam** y que el correo esté bien escrito. Si el código venció, usá **Pedir un código nuevo**.
>
> Este mismo procedimiento sirve para **cambiar** tu contraseña: todavía no hay una pantalla de «cambiar mi contraseña» dentro del sistema.

<a id="p1-clinica"></a>

### 1.4 Elegir una clínica

**Quién:** quienes trabajan en más de una clínica.

1. Al ingresar aparece **Elegí una clínica**, con tus roles en cada una.
2. Tocá la clínica con la que vas a trabajar.

![Elegir clínica: cada tarjeta muestra tus roles en esa clínica](img/elegir-clinica.jpg)

- Trabajás en **una clínica a la vez**. Lo que ves (pacientes, agenda, empleados) es solo de esa clínica.
- Para pasar a otra, usá **Cambiar clínica**, junto al nombre de la clínica arriba a la izquierda.

<a id="p1-menu"></a>

### 1.5 El menú principal

![Inicio de la clínica para un administrador que también atiende](img/inicio-administracion.jpg)

- **Barra superior:** la clínica activa, **Cambiar clínica**, el modo **Oscuro/Claro** y tu nombre con tus roles.
- **Menú lateral:** muestra **solo** lo que tu rol permite. Puede incluir **Agenda**, **Pacientes**, **Profesionales**, **Empleados** y **Equipo de la clínica**.
- **Tus áreas de trabajo:** accesos directos a esos mismos módulos.
- **Próximas incorporaciones:** funciones planificadas que **todavía no están disponibles** (sedes, recetas, caja y facturación, recordatorios por WhatsApp).
- En celulares, el menú se abre con el botón de tres líneas.

> Si ves **«Tu rol en esta clínica todavía no tiene módulos habilitados»**, tu cuenta existe pero tu rol no tiene tareas asignadas. Consultá a la administración (ver [Parte 7](#parte-7)).

<a id="p1-salir"></a>

### 1.6 Cerrar sesión

1. Tocá tu nombre (arriba a la derecha).
2. Elegí **Cerrar sesión**.

Hacelo siempre en computadoras compartidas. Si dejás el sistema sin usar un tiempo, la sesión vence sola y vas a ver **«Tu sesión expiró. Iniciá sesión nuevamente.»**

---

<a id="parte-2"></a>

## Parte 2 — Administrar una clínica

<a id="p2-roles"></a>

### 2.1 Roles: quién puede hacer qué

Los permisos dependen del **rol** de tu cuenta en **cada** clínica. Una cuenta puede tener varios roles a la vez; en ese caso, sus permisos se suman.

| Tarea | Administrador de plataforma | Administrador de clínica | Odontólogo/a | Personal |
|---|:---:|:---:|:---:|:---:|
| Crear clínicas, invitar personas, dar o quitar roles | ✔ | — | — | — |
| Pacientes: registrar, editar, desactivar | — | ✔ | Editar | — |
| Profesionales y sus horarios | — | ✔ | Ver | — |
| Empleados | — | ✔ | — | — |
| Agenda | — | Toda la clínica | Solo sus turnos | — |
| Equipo de la clínica (ver) | — | ✔ | — | — |
| Ficha clínica, odontograma, diagnósticos, tratamientos | — | — | ✔ | — |

- **Datos clínicos:** solo los ven los **odontólogos**. Quien es **solo** administrador de clínica no ve antecedentes, consultas, odontograma ni tratamientos.
- **Administración de plataforma:** **no** ve datos de las clínicas.
- **Rol «Personal»:** hoy **no tiene módulos habilitados** (ver [Parte 7](#parte-7)).

<a id="p2-diferencias"></a>

### 2.2 Diferencia entre usuario, profesional y empleado

Son tres cosas distintas que pueden referirse a la **misma persona**:

| Concepto | Qué es | Ejemplo |
|---|---|---|
| **Persona** | Los datos civiles de alguien dentro de la clínica: nombre, documento, contacto. Se registra **una sola vez** por clínica. | Luis Fernández, CI 1.234.567 |
| **Paciente** | Una persona que se atiende en la clínica. Tiene número de ficha. | Luis tiene la ficha N.º 2 |
| **Profesional** | Una persona que atiende: especialidad, matrícula y agenda. | Diego Ayala, endodoncia |
| **Empleado** | Una persona que trabaja en la clínica: recepción, asistencia, limpieza. Tiene un código laboral. | Lucía Duarte, REC-001 |
| **Usuario (cuenta)** | El acceso al sistema con correo y contraseña. Se crea **solo por invitación**. | El correo con el que Lucía ingresa |

Ideas clave:

- **Una misma persona puede tener varios roles.** Por ejemplo, una asistente que también se atiende es **paciente y empleada**, con una sola ficha de persona.
- **Registrar a alguien como profesional o empleado no le da acceso al sistema.** Para eso necesita una cuenta (invitación) y un rol.
- **Vincular una cuenta a un profesional o a un empleado tampoco da permisos.** Los permisos los dan **solo los roles** de la cuenta.

<a id="p2-invitar"></a>

### 2.3 Invitar colaboradores

**Quién:** administrador de plataforma. La administración de la clínica lo **pide** a la plataforma.

1. En **Clínicas**, abrí la clínica y presioná **Invitar**.
2. Escribí el **Correo**. Agregá **Nombre** y **Apellido** si la persona todavía no tiene cuenta.
3. Marcá uno o los dos **Roles**: **Administrador de clínica** y/o **Odontólogo**.
4. Presioná **Enviar invitación**.

![Invitar a la clínica](img/plataforma-invitar.jpg)

**Resultado:** la persona recibe un correo para activar su cuenta (ver [1.2](#p1-activar)). Ver el detalle en el *Manual del administrador de plataforma*.

<a id="p2-equipo"></a>

### 2.4 Equipo de la clínica

Menú **Equipo de la clínica**: lista las **cuentas** con acceso, sus roles y su estado.

![Equipo de la clínica (datos ficticios)](img/equipo-clinica.jpg)

Agregar o quitar roles, o **revocar el acceso** de alguien, lo hace la **administración de plataforma**.

<a id="p2-empleados"></a>

### 2.5 Registrar empleados

**Quién:** administrador de clínica.

Menú **Empleados**. Sirve para registrar al personal **no profesional**: recepción, asistentes, limpieza o administración.

![Empleados: botón Nuevo empleado (1) y columna Acceso al sistema (2)](img/empleados-lista.jpg)

**Registrar un empleado:**

1. Presioná **Nuevo empleado**.
2. Si la persona **ya está registrada** en la clínica (por ejemplo, es paciente), buscala arriba y reutilizala (ver [2.6](#p2-reutilizar)). Si no, completá **Nombre** y **Apellido** y, si los tenés, el documento, el teléfono y el correo.
3. Escribí un **Código laboral**, por ejemplo `REC-001`. Se aceptan letras, números, punto, guion y guion bajo, sin espacios. El sistema lo guarda en mayúsculas.
4. **Nombre visible** es opcional: si lo dejás vacío, se usa el nombre de la persona.
5. **Cuenta de acceso (opcional):** elegí la cuenta del empleado solo si **ya** es miembro de la clínica. **Vincular mi cuenta** elige la tuya.
6. Presioná **Registrar empleado**.

![Nuevo empleado](img/empleado-nuevo.jpg)

**Resultado:** aparece el aviso **«Empleado registrado.»** y la persona figura en la lista.

> **Importante:** registrar un empleado o vincularle una cuenta **no** crea usuarios **ni** otorga permisos. Si el empleado necesita usar el sistema, la plataforma lo tiene que **invitar** con un rol.

**Editar:** el lápiz de la fila abre el formulario. Podés cambiar el código, el nombre visible, la cuenta y los datos de la persona. Presioná **Guardar cambios**.

**Desactivar o activar:** el ícono al final de la fila. Un empleado inactivo **no se borra**: conserva su historia y sus otros roles (por ejemplo, si también es paciente).

> **Desactivar a un empleado no le quita el acceso al sistema.** Si la persona dejó la clínica y tenía cuenta, pedí además a la plataforma que **revoque su acceso** en «Equipo de la clínica».
>
> **El ícono de desactivar actúa con un solo clic**, sin pedir confirmación. Si te equivocaste, tocá el mismo ícono para **activarlo** de nuevo.

Si falta un dato obligatorio, el formulario lo marca en rojo y **no se envía**:

![Validación: faltan nombre y apellido](img/empleado-validacion.jpg)

<a id="p2-reutilizar"></a>

### 2.6 Reutilizar una persona ya registrada

**Quién:** administrador de clínica. Aparece al registrar **pacientes**, **profesionales** y **empleados**.

Para no duplicar personas, antes de cargar datos nuevos buscá si la persona ya existe en la clínica.

1. En el buscador del formulario, escribí el **documento** (con o sin puntos) o **«Nombre Apellido»** y presioná **Buscar**.
2. Revisá las coincidencias. Cada una muestra su documento y sus roles actuales: **Paciente**, **Profesional** o **Empleado**.
3. Presioná **Seleccionar** (1) en la persona correcta.

![Paso 1: coincidencia encontrada, ya es Paciente](img/reutilizar-1-buscar.jpg)

4. El sistema pide **confirmación explícita**. Revisá el documento y presioná **Sí, reutilizar persona** (1). Si no es la persona, presioná **Cancelar**.

![Paso 2: confirmación antes de vincular](img/reutilizar-2-confirmar.jpg)

5. Aparece **«Reutilizando persona: …»**. Completá el resto del formulario: especialidad, código laboral, etc. Con **Cambiar** volvés a elegir.

![Paso 3: persona vinculada, sin duplicar sus datos](img/reutilizar-3-vinculada.jpg)

Mientras escribís nombre, apellido o documento, el formulario también **sugiere coincidencias solo**:

![Al escribir Ana Benítez, el sistema avisa que ya es paciente](img/paciente-nuevo-coincidencia.jpg)

Tené en cuenta:

- Si la persona **ya tiene el rol** que estás registrando, aparece **«Ya es paciente»**, **«Ya es profesional»** o **«Ya es empleado»** y no se puede elegir otra vez.
- La búsqueda es **solo dentro de tu clínica**. Las otras clínicas nunca se ven.
- Para buscar por nombre escribí **nombre y apellido**; con una sola palabra no busca. Si la persona tiene nombres compuestos, buscala mejor por **documento**.
- **Reutilizar una persona no le da acceso al sistema** ni permisos.
- Hoy la reutilización se hace **al registrar**. Un empleado registrado antes de esta versión que figura **«Sin persona vinculada»** todavía no se puede vincular desde la edición.

<a id="p2-config"></a>

### 2.7 Configuración de la agenda

**Quién:** administrador de clínica.

En **Agenda**, el **engranaje** abre **Configuración de agenda**:

- **Duración predeterminada de la consulta**, por ejemplo 30 minutos.
- **Intervalo entre horarios sugeridos**, por ejemplo cada 15 minutos.

Los horarios de cada profesional se configuran en **Profesionales** (ver [4.3](#p4-horario)).

---

<a id="parte-3"></a>

## Parte 3 — Pacientes

**Quién:** administrador de clínica (registrar, editar, desactivar) y odontólogo/a (ver y editar datos).

![Lista de pacientes](img/pacientes-lista.jpg)

### 3.1 Buscar un paciente

Menú **Pacientes**. Escribí en el buscador un nombre, apellido, documento o número de ficha. No hace falta escribir tildes. Con el filtro de estado ves los activos o los inactivos.

### 3.2 Registrar un paciente

1. Presioná **Nuevo paciente**.
2. **Primero buscá** si la persona ya existe (ver [2.6](#p2-reutilizar)). Por ejemplo, alguien que ya es empleado o profesional de la clínica.
3. Si no existe, completá **Nombre** y **Apellido** (obligatorios). Si los tenés: tipo y número de documento, fecha de nacimiento, teléfono, correo, dirección y ciudad.
4. **Responsable legal (opcional):** para menores, elegí a otro paciente de la clínica y la relación: madre, padre, tutor legal, cónyuge u otro.
5. Presioná **Registrar paciente**.

**Resultado:** el paciente recibe el **número de ficha** siguiente de la clínica.

Reglas que conviene saber:

| Regla | Ejemplo |
|---|---|
| El documento no se repite en la clínica. Da igual cómo lo escribas: con puntos, sin puntos o con espacios. | `4.567.890` y `4567890` son el mismo documento |
| El mismo número con **otro tipo** de documento se considera otro documento | CI 4567890 y pasaporte 4567890 |
| Dos personas con el mismo nombre **sin documento** se pueden registrar. El sistema **avisa** de la coincidencia. | Dos «Juan Martínez» |
| La fecha de nacimiento no puede ser futura | Se toma la fecha de hoy en Paraguay |
| Nombres y apellidos aceptan tildes, ñ, espacios, apóstrofo y guion, pero no números | «María José», «O'Higgins», «Ruiz-Díaz» |

### 3.3 Ver y editar los datos

Al abrir un paciente ves sus datos personales, la edad calculada, el responsable legal y los **próximos turnos**.

![Datos del paciente](img/paciente-datos.jpg)

- **Editar datos:** corrige la información personal.
- **Desactivar:** el paciente no se borra. Conserva su historia y deja de recibir turnos nuevos. Con **Activar** vuelve.
- Los botones **Ficha clínica y consultas**, **Odontograma FDI** y **Tratamientos y presupuestos** llevan a la información clínica. **Solo los odontólogos** la pueden abrir.

![Paciente menor con responsable legal](img/paciente-responsable.jpg)

### 3.4 Historial

El historial clínico (consultas, odontograma, diagnósticos y tratamientos) está en la **Ficha clínica** (ver [Parte 6](#parte-6)). En los datos del paciente solo figuran sus próximos turnos.

---

<a id="parte-4"></a>

## Parte 4 — Profesionales

**Quién:** administrador de clínica (registrar y editar) · odontólogo/a (ver).

![Profesionales de la clínica](img/profesionales-lista.jpg)

### 4.1 Registrar un odontólogo

1. Menú **Profesionales** → **Nuevo profesional**.
2. Buscá si la persona ya existe (ver [2.6](#p2-reutilizar)). Por ejemplo, un paciente que además atiende.
3. Si no existe, completá sus datos personales.
4. Elegí la **Especialidad** y, si corresponde, la **Matrícula profesional**. La matrícula no se repite en la clínica.
5. **Cuenta de acceso (opcional):** la cuenta con la que este profesional ingresa al sistema (ver [4.2](#p4-cuenta)).
6. Presioná **Registrar profesional**.

Un profesional puede existir **sin cuenta**, por ejemplo un odontólogo externo que no usa el sistema. Igual se le pueden dar turnos.

<a id="p4-cuenta"></a>

### 4.2 Vincular la cuenta (o «Vincular mi cuenta»)

La vinculación une la **cuenta** de una persona con su **ficha profesional**. Sin ella, el odontólogo:

- no ve **«Mis turnos»**;
- no puede registrar consultas ni tratamientos.

En esos casos aparece el aviso *«Tu cuenta no está vinculada a una ficha profesional»*.

1. En el formulario del profesional, abrí **Cuenta de acceso** y elegí la cuenta. Solo aparecen cuentas que **ya** son miembros de la clínica.
2. Si sos administrador **y también atendés**, usá **Vincular mi cuenta** para elegir la tuya con un clic.
3. Presioná **Registrar profesional** o **Guardar cambios**.

> Cada cuenta se puede vincular a **un solo** profesional de la clínica. La especialidad **no** da permisos: los permisos los dan los roles de la cuenta.

<a id="p4-horario"></a>

### 4.3 Horarios de atención

1. En la fila del profesional, tocá el **reloj**.
2. Presioná **Agregar bloque** y elegí **día**, **hora de inicio** y **hora de fin**. Podés cargar mañana y tarde; **Quitar bloque** elimina uno.
3. Presioná **Guardar horario**.

Con horario cargado, la agenda solo acepta turnos dentro de esos bloques y **sugiere** horarios libres. Sin horario no hay restricción.

### 4.4 Desactivar un profesional

El ícono al final de la fila lo desactiva: **no recibe turnos nuevos** y conserva su historia. Actúa con un solo clic; si te equivocaste, volvé a tocarlo para activarlo.

### 4.5 Profesional, cuenta y agenda: cómo se relacionan

```
Cuenta (correo + contraseña, con rol Odontólogo/a)
   └── vinculada a ──► Profesional (especialidad, matrícula, horario)
                          └── recibe ──► Turnos ──► Consultas, odontograma, tratamientos
```

- Los **turnos** se dan al **profesional**, tenga o no cuenta.
- Para **atender** en el sistema (consultas, odontograma, tratamientos), el profesional necesita una **cuenta con rol Odontólogo/a vinculada**.

---

<a id="parte-5"></a>

## Parte 5 — Agenda

**Quién:** administrador de clínica (toda la agenda) · odontólogo/a (solo sus turnos).

Todas las fechas y horas se muestran en **hora de Paraguay**.

![Agenda semanal de la clínica](img/agenda-semana.jpg)

### 5.1 Moverse en la agenda

- **Día** / **Semana:** cambia la vista.
- **Hoy**, las **flechas** y el **calendario:** van a otra fecha.
- **Todos los profesionales:** filtra por profesional.
- **Mis turnos / Ver toda la agenda:** para quien es administrador y odontólogo a la vez.
- Los colores indican el estado: **Agendado**, **Confirmado**, **Asistió**, **Ausente** y **Cancelado**.

### 5.2 Crear un turno

1. Presioná **Nuevo turno** (o **+ Agendar turno** en un día).
2. **Paciente:** escribí al menos 2 letras del nombre, documento o ficha. Si no está, usá **Registrar paciente**.
3. **Profesional**, **Fecha**, **Hora** y **Duración**.
4. **Motivo de la consulta** (opcional). **No escribas datos clínicos sensibles.**
5. Presioná **Agendar**.

![Nuevo turno](img/turno-nuevo.jpg)

### 5.3 Consultar disponibilidad

Al elegir profesional y fecha, el sistema muestra los **Horarios disponibles** según el horario del profesional y los turnos ya tomados. Si aparece *«No quedan horarios libres ese día»*, probá otra fecha u otro profesional.

> **Excepción:** la casilla **Permitir fuera del horario de atención (excepción)** permite agendar fuera del horario. Solo la usa la administración, para casos especiales.

### 5.4 Confirmar, reprogramar o cancelar

En la vista **Día**, cada turno tiene sus botones:

![Agenda del día con los botones de cada turno](img/agenda-dia.jpg)

| Botón | Qué hace |
|---|---|
| **Confirmar** | Marca que el paciente confirmó |
| **Reprogramar** | Cambia la fecha, hora, duración o profesional |
| **Cancelar** | Pide un motivo y libera el horario. **No se puede deshacer.** |

El sistema **no permite turnos superpuestos** para el mismo profesional ni para el mismo paciente.

### 5.5 Registrar la asistencia

Cuando llega la hora del turno aparecen **Asistió** y **Ausente**. Antes de esa hora el sistema responde *«La asistencia se registra cuando llega la hora del turno»*.

### 5.6 Abrir una consulta desde el turno

**Quién:** el odontólogo del turno.

- **Atender:** abre la ficha clínica del paciente con una consulta nueva asociada a ese turno.
- **Ver consulta:** aparece si el turno **ya tiene** una consulta. Abre esa consulta y no crea otra.

![Agenda del odontólogo: ve solo sus turnos](img/agenda-odontologo.jpg)

---

<a id="parte-6"></a>

## Parte 6 — Atención clínica

**Quién:** solo **odontólogo/a**, con la cuenta vinculada a su ficha profesional (ver [4.2](#p4-cuenta)).

Desde un paciente, los enlaces superiores llevan a **Ficha clínica**, **Odontograma** y **Diagnósticos y tratamientos**.

### 6.1 Historia clínica: antecedentes

![Ficha clínica: aviso de Atención, antecedentes y consultas](img/ficha-clinica.jpg)

1. En **Antecedentes**, tocá el lápiz (**Editar antecedentes**).
2. Marcá las **Condiciones relevantes**: diabetes, anticoagulantes, embarazo, alergias, etc. Completá **Alergias**, **Medicación actual** y **Otros antecedentes**.
3. Presioná **Guardar antecedentes**.

Las condiciones de riesgo aparecen arriba de la ficha como **Atención**, visibles antes de atender.

### 6.2 Consultas

1. **Atender** desde la agenda o **Nueva consulta** desde la ficha.
2. Escribí el **Motivo de consulta** (obligatorio), la **Evolución** y las **Observaciones**.
3. Presioná **Registrar consulta**. Queda **En curso**.

Después:

- **Editar:** corrige mientras está en curso.
- **Completar:** exige la evolución. Una consulta completada **no se puede modificar**.
- **Anular:** pide un motivo. La consulta queda en el historial, tachada.
- Solo quien registró la consulta puede editarla, completarla o anularla.
- Los enlaces **Odontograma** y **Tratamientos** de una consulta en curso dejan los registros **vinculados a esa consulta**.

### 6.3 Odontograma

![Odontograma: caries en 11 y 36, resina en 26, pieza 46 ausente](img/odontograma.jpg)

**Cómo se lee:**

- Numeración **FDI**: permanentes 11 a 48, temporales 51 a 85.
- Vista **frente al paciente**: su derecha queda a la izquierda de la pantalla. Arriba está la arcada superior.
- **Superficie coloreada:** hallazgo en esa cara. **Borde y punto:** hallazgo de la pieza completa. **X:** pieza ausente.
- **Dentición:** **Permanente (32)**, **Temporal (20)** o **Mixta**.

### 6.4 Hallazgos

1. Tocá una **superficie** (hallazgo de una cara) o el **número** de la pieza (pieza completa).
2. En el panel, elegí el **Hallazgo**. La lista muestra solo los que corresponden a esa zona.
3. **Nota (opcional)** → **Registrar hallazgo**.

**Nunca se borra nada:**

- El panel muestra el **Historial de la pieza**.
- Si un registro fue un error, usá **Corregir** e indicá el motivo. Solo el autor puede corregirlo.
- **Historial completo** → **Mostrar** lista todo.

### 6.5 Diagnósticos

- **Desde el odontograma:** hallazgo → **Diagnosticar** → texto → **Registrar diagnóstico**.
- **Desde Diagnósticos y tratamientos:** el **+** de Diagnósticos.
- **Estados:** **Activo**, **Resuelto** (también se resuelve solo al realizar el procedimiento que lo trata) y **Anulado** (con motivo).

### 6.6 Tratamientos

![Plan de tratamiento con presupuesto](img/tratamientos.jpg)

1. Presioná **Nuevo plan** → **Título** → **Crear plan**. Queda en **Borrador** y vos sos el responsable.
2. Presioná **Procedimiento**, elegilo del catálogo y completá la pieza o superficie si las pide. Podés vincular el **diagnóstico que trata**, la **etapa** y el **orden**.
3. Presioná **Proponer** para presentarlo al paciente. Después registrá **Aceptado** o **Rechazado**.
4. Con el plan aceptado, cada procedimiento se puede **Programar** (con un turno), **Iniciar**, **Marcar realizado** o **Cancelar** (con motivo).

Al marcar un procedimiento como **realizado**:

- el odontograma se actualiza;
- el hallazgo tratado queda **reemplazado**, nunca borrado;
- el diagnóstico pasa a **Resuelto**;
- la barra **Progreso** avanza.

### 6.7 Presupuestos

- **Precio unitario** × **cantidad** = **subtotal**, en guaraníes, sin decimales. El precio inicial es el **sugerido** del catálogo: ajustalo a la tarifa de la clínica.
- **Descuento:** tocá el lápiz. No puede superar el subtotal y **exige un motivo**.
- **Total (PYG) = subtotal − descuento.**
- Es un **presupuesto clínico, no una factura**: el sistema no emite comprobantes ni registra pagos.

*Ejemplo ficticio:* resina ₲ 250.000 + profilaxis 2 × ₲ 180.000 + implante ₲ 5.000.000 = ₲ 5.610.000. Con un descuento de ₲ 110.000 («Paciente frecuente»), el **total es ₲ 5.500.000**.

---

<a id="parte-7"></a>

## Parte 7 — Preguntas frecuentes

**¿Por qué una persona puede ser paciente y empleada a la vez?**
Porque la clínica registra a la **persona** una sola vez y le asigna **roles**. Una asistente que se atiende en la clínica tiene una única ficha de persona, con el rol de paciente y el de empleada. Así no se duplican sus datos.

**¿Qué pasa si alguien ya está registrado?**
El formulario te avisa mientras escribís y te ofrece **Seleccionar** a esa persona (ver [2.6](#p2-reutilizar)). Si el documento ya existe, el sistema **no deja** registrarla de nuevo y muestra *«Ya existe una persona con ese documento en esta clínica»*.

**¿Cómo vinculo mi propia cuenta como odontólogo?**
Si sos administrador de clínica: en **Profesionales**, al registrar o editar tu ficha, presioná **Vincular mi cuenta** y guardá. Si no sos administrador, pedíselo a quien lo sea. Además, tu cuenta necesita el rol **Odontólogo/a**, que lo da la plataforma.

**¿Por qué un empleado no puede entrar al sistema?**
Ser empleado no da acceso. Para entrar necesita:

- una **invitación** (que crea su cuenta);
- un **rol** con módulos habilitados.

El rol **«Personal»** hoy **no tiene módulos habilitados**: quien solo tiene ese rol ve *«Tu rol en esta clínica todavía no tiene módulos habilitados»*.

![Cuenta con rol Personal: sin módulos habilitados](img/inicio-sin-modulos.jpg)

**¿Qué rol necesita recepción para dar turnos?**
Todavía **no existe un rol propio de recepción**. Hoy, para registrar pacientes y manejar la agenda, la cuenta necesita el rol **Administrador de clínica**. Ese rol también permite gestionar profesionales y empleados, pero **no** da acceso a datos clínicos. Cada clínica decide si se lo otorga. Ver el *Manual de recepción*.

**¿Por qué un profesional no puede ver determinada ficha?**

- La información clínica solo la ven cuentas con rol **Odontólogo/a**, y solo de **esa** clínica.
- Para registrar consultas y tratamientos, la cuenta tiene que estar **vinculada** a una ficha profesional activa.
- Algunas acciones las puede hacer **solo el autor**: completar una consulta, corregir un hallazgo o modificar un plan.

**¿Cómo recupero mi contraseña?**
Con **¿Olvidaste tu contraseña?** en la pantalla de ingreso (ver [1.3](#p1-recuperar)).

**¿Qué hago si registré un dato incorrecto?**

| Dato | Cómo se corrige |
|---|---|
| Datos personales de un paciente, profesional o empleado | **Editar** y guardar |
| Un turno | **Reprogramar**, o **Cancelar** con motivo |
| Una consulta en curso | **Editar**. Si ya está completada, no se modifica. |
| Un hallazgo del odontograma | **Corregir**, con motivo. Queda tachado en el historial. |
| Un diagnóstico | **Anular**, con motivo |
| Un procedimiento | **Cancelar procedimiento**, con motivo |
| Una persona registrada dos veces | Desactivá el registro sobrante y avisá a la administración. El sistema no fusiona personas. |

**¿Desactivar es lo mismo que borrar?**
No. Nada se borra: lo desactivado conserva su historia y se puede volver a activar.

---

<a id="parte-8"></a>

## Parte 8 — Solución de problemas

| Mensaje o situación | Qué significa | Qué hacer |
|---|---|---|
| **«Ya existe una persona con ese documento en esta clínica.»** | El documento ya está registrado | Buscá a esa persona y reutilizala ([2.6](#p2-reutilizar)) |
| **«Esta persona ya es paciente / profesional de la clínica.»** · **«Esta persona ya tiene una ficha laboral en esta clínica.»** | Ya tiene ese rol | Abrí su registro existente en lugar de crear otro |
| **«Ya existe un empleado con ese código en esta clínica.»** | El código laboral está en uso | Elegí otro código |
| **«Esa cuenta ya está vinculada a otro empleado / profesional de la clínica.»** | Una cuenta solo se vincula a una ficha de cada tipo | Revisá a quién está vinculada |
| **«Sin permiso»** · **«Tu rol en esta clínica no permite esta acción.»** | Tu rol no incluye esa tarea | Es correcto. Si la necesitás, pedí el rol a la plataforma ([2.1](#p2-roles)). |
| **«Tu rol en esta clínica todavía no tiene módulos habilitados.»** | La cuenta solo tiene el rol «Personal» | Ver [Parte 7](#parte-7) |
| **«Tu cuenta no está vinculada a una ficha profesional»** | El odontólogo no está vinculado | La administración vincula la cuenta ([4.2](#p4-cuenta)) |
| **«El profesional / El paciente ya tiene un turno en ese horario.»** | Superposición | Elegí otro horario |
| **«No quedan horarios libres ese día.»** · fuera del horario | Profesional no disponible | Otra fecha u otro profesional; excepción solo por la administración |
| **«La asistencia se registra cuando llega la hora del turno.»** | Todavía no es la hora | Esperá a la hora del turno |
| **«Revisá los datos ingresados.»** | Algún dato tiene un formato inválido | Corregí los campos marcados en rojo |
| **«El registro ya no existe en esta clínica.»** | Lo desactivaron, lo cambiaron o es de otra clínica | Volvé a la lista y buscalo de nuevo |
| **«El servicio no está disponible. Intentá nuevamente en unos minutos.»** | Error al guardar o problema del servidor | Esperá y reintentá. Si sigue, avisá a soporte con la hora y la pantalla. |
| **«Este módulo todavía no está habilitado en el servidor.»** | Falta una actualización del servidor | Avisá a soporte |
| **«Tu sesión expiró. Iniciá sesión nuevamente.»** · **«Tu sesión se renovó o expiró.»** | Pasó mucho tiempo sin actividad | Ingresá otra vez. Volvé a cargar lo que no se haya guardado. |
| **«Tu acceso a la clínica seleccionada cambió.»** | Te quitaron un rol o el acceso | Elegí otra clínica o consultá a la plataforma |
| **No llega el correo de invitación o de recuperación** | Correo mal escrito, spam o demora | Revisá spam. La invitación se puede reenviar hasta 5 veces. El código de recuperación vence en 1 hora: pedí uno nuevo. |
| **El buscador de personas no muestra coincidencias, pero sabés que la persona existe** | Búsqueda incompleta (una sola palabra, nombre compuesto) o falla momentánea | Buscá por **documento**. Si sigue sin aparecer, no la registres de nuevo: avisá a la administración. |

---

<a id="glosario"></a>

## Glosario

| Término | Significado |
|---|---|
| **Clínica** | Espacio de trabajo independiente. Sus datos nunca se mezclan con los de otra. |
| **Cuenta / usuario** | Correo y contraseña para ingresar. Se crea por invitación. |
| **Rol** | Lo que una cuenta puede hacer en una clínica: Administrador de clínica, Odontólogo/a, Personal. |
| **Persona** | Datos civiles de alguien dentro de la clínica. Se registra una vez. |
| **Paciente / Profesional / Empleado** | Roles de una persona en la clínica: se atiende, atiende o trabaja. |
| **Vincular** | Asociar una cuenta a una ficha profesional o laboral, o reutilizar una persona existente. No da permisos. |
| **Ficha (número)** | Número correlativo de paciente en la clínica |
| **Ficha clínica** | Antecedentes y consultas de un paciente. Solo para odontólogos. |
| **FDI** | Numeración internacional de piezas dentales (11–48 permanentes, 51–85 temporales) |
| **Hallazgo** | Lo que se observa en una pieza o una cara: caries, restauración, ausencia… |
| **Plan de tratamiento** | Procedimientos previstos para un paciente, con su presupuesto |
| **PYG / ₲** | Guaraníes, sin decimales |
| **Desactivar** | Dejar inactivo sin borrar. Se puede volver a activar. |
| **Revocar acceso** | Quitar a una cuenta el acceso a una clínica. Lo hace la plataforma. |

---

<a id="ayuda-rapida"></a>

## Ayuda rápida

| Quiero… | Dónde |
|---|---|
| Registrar un paciente | **Pacientes** → **Nuevo paciente** (buscá antes si ya existe) |
| Dar un turno | **Agenda** → **Nuevo turno** → **Agendar** |
| Ver los turnos de hoy | **Inicio** → **Abrir agenda de hoy** |
| Registrar un odontólogo | **Profesionales** → **Nuevo profesional** |
| Registrar a alguien de recepción o limpieza | **Empleados** → **Nuevo empleado** |
| Reutilizar a alguien que ya está registrado | En el formulario: buscar → **Seleccionar** → **Sí, reutilizar persona** |
| Vincularme como odontólogo | **Profesionales** → mi ficha → **Vincular mi cuenta** |
| Atender a un paciente | **Agenda** → **Atender** en el turno |
| Cambiar de clínica | **Cambiar clínica** (arriba) |
| Recuperar o cambiar la contraseña | Pantalla de ingreso → **¿Olvidaste tu contraseña?** |
| Salir | Tu nombre (arriba a la derecha) → **Cerrar sesión** |

---

<a id="manuales-por-rol"></a>

## Manuales por rol

Versiones reducidas, con solo las tareas de cada rol:

- [Administrador de plataforma](roles/ADMINISTRADOR_PLATAFORMA.md)
- [Administrador de clínica](roles/ADMINISTRADOR_CLINICA.md)
- [Odontólogo/a](roles/ODONTOLOGO.md)
- [Recepción y personal administrativo](roles/RECEPCION.md)

Cambios de este manual: [CHANGELOG.md](CHANGELOG.md).

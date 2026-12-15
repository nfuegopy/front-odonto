# Tesaia | Manual de usuario

| | |
|---|---|
| **Versión del manual** | 2.7 |
| **Fecha de actualización** | 15/12/2026 |
| **Versión del sistema documentada** | API `807d542` · web `f25adc4` (rama `a1`, verificada en un entorno local aislado) |
| **Para quién** | Personal de clínicas y centros de salud: administración, profesionales, recepción y administración de plataforma |

> **Tesaia** es un sistema de gestión clínica para distintas áreas de salud. Pacientes, agenda, profesionales, empleados y ficha clínica son comunes a todas. El odontograma, el periodontograma y los tratamientos son del **módulo de odontología** y aparecen solo en las clínicas que tienen esa área.
>
> **Sobre los ejemplos.** Todas las personas, documentos, correos y clínicas de este manual son **ficticios** (por ejemplo, «Clínica Demo Centro» o la paciente «Ana Benítez»). Nunca uses datos reales de pacientes para practicar.

Hay versiones reducidas de este manual para cada rol: ver [Manuales por rol](#manuales-por-rol).

---

## Índice

- [Parte 1 — Primeros pasos](#parte-1)
  - [1.1 Ingresar al sistema](#p1-ingresar) · [1.2 Activar tu cuenta](#p1-activar) · [1.3 Recuperar la contraseña](#p1-recuperar) · [1.4 Elegir una clínica](#p1-clinica) · [1.5 El menú principal](#p1-menu) · [1.6 Cerrar sesión](#p1-salir)
- [Parte 2 — Administrar una clínica](#parte-2)
  - [2.1 Roles: quién puede hacer qué](#p2-roles) · [2.2 Usuario, profesional y empleado](#p2-diferencias) · [2.3 Invitar colaboradores](#p2-invitar) · [2.4 Equipo de la clínica](#p2-equipo) · [2.5 Registrar empleados](#p2-empleados) · [2.6 Reutilizar una persona ya registrada](#p2-reutilizar) · [2.7 Configuración de la agenda](#p2-config) · [2.8 Persona general](#p2-persona-general) · [2.9 Crear y modificar roles](#p2-roles-editar)
- [Parte 3 — Pacientes](#parte-3)
- [Parte 4 — Profesionales](#parte-4)
- [Parte 5 — Agenda](#parte-5)
- [Parte 6 — Atención clínica](#parte-6)
- [Parte 7 — Preguntas frecuentes](#parte-7)
- [Parte 8 — Solución de problemas](#parte-8)
- [Glosario](#glosario) · [Ayuda rápida](#ayuda-rapida) · [Anexo para soporte técnico](#anexo-soporte) · [Manuales por rol](#manuales-por-rol)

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

- **Barra superior:** **Clínica:** seguido del nombre de la clínica en la que estás trabajando, **Cambiar clínica** (si tenés más de una; en pantallas chicas dice **Cambiar**), el modo **Oscuro/Claro** y tu nombre con tus roles.
- **Revisá siempre el nombre de la clínica antes de cargar datos.** Aparece en todas las pantallas clínicas. En las pantallas de plataforma dice **Administración general de Tesaia**, porque no pertenecen a ninguna clínica.
- **Menú lateral:** muestra **solo** lo que tu rol permite. Puede incluir **Agenda**, **Pacientes**, **Profesionales**, **Empleados** y **Equipo de la clínica**. En clínicas con odontología, el grupo **Odontología** suma **Odontograma** y **Periodontograma**, cada uno con su propio permiso.
- **Tus áreas de trabajo:** accesos directos a esos mismos módulos.
- En celulares, el menú se abre con el botón de tres líneas.

> Si ves **«Tu rol en esta clínica todavía no tiene módulos habilitados»**, tu cuenta existe pero solo tiene el rol **«Personal administrativo (futuro)»**, que no habilita pantallas. Si trabajás en recepción, pedí el rol **Recepción** (ver [Parte 7](#parte-7)).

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

La tabla muestra los roles **de base**, como vienen al instalar. El administrador de plataforma puede modificarlos y crear otros, por ejemplo «Médico/a clínico/a» (ver [2.9](#p2-roles-editar)). Si algo no coincide con lo que ves, consultá qué permisos tiene hoy tu rol.

| Tarea | Administrador de plataforma | Administrador de clínica | Odontólogo/a | Recepción | Personal administrativo (futuro) |
|---|:---:|:---:|:---:|:---:|:---:|
| Crear clínicas, invitar personas, dar o quitar roles | ✔ | — | — | — | — |
| Crear roles y cambiar sus permisos | ✔ | — | — | — | — |
| Persona general (registro del sistema, sin clínica) | ✔ | — | — | — | — |
| Pacientes: buscar, registrar y editar datos | — | ✔ | Ver y editar | ✔ | — |
| Pacientes: desactivar | — | ✔ | — | — | — |
| Profesionales: ver | — | ✔ | ✔ | ✔ | — |
| Profesionales: registrar, editar, horarios | — | ✔ | — | — | — |
| Empleados | — | ✔ | — | — | — |
| Agenda: dar, confirmar, reprogramar y cancelar turnos | — | Toda la clínica | Solo sus turnos | Toda la clínica | — |
| Agenda: turnos fuera de horario y configuración | — | ✔ | — | — | — |
| Equipo de la clínica (ver) | — | ✔ | — | — | — |
| Ficha clínica, odontograma, diagnósticos, tratamientos | — | — | ✔ | — | — |
| Periodontograma | — | — | ✔ | — | — |

- **Datos clínicos:** solo los ven los roles con permiso de **Historia clínica** o de **Periodontograma**. De los roles de base, únicamente **Odontólogo/a**. Ni la administración de clínica ni la recepción ven antecedentes, consultas, odontograma ni tratamientos.
- **Administración de plataforma:** **no** ve datos de las clínicas.
- **Recepción:** rol pensado para el personal que atiende el mostrador. Maneja pacientes y agenda, sin datos clínicos ni administración.
- **Personal administrativo (futuro):** rol reservado que **no habilita pantallas**.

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

*Ejemplo:* Marta Insfrán se atiende en la clínica (es **paciente**) y además trabaja como asistente (es **empleada**, código ASI-001). Su documento está registrado una sola vez. Como no tiene cuenta, no entra al sistema. Si mañana empieza a atender el mostrador, la plataforma la **invita** con el rol **Recepción** y la clínica vincula esa cuenta a su ficha de empleada.

<a id="p2-invitar"></a>

### 2.3 Invitar colaboradores

**Quién:** administrador de plataforma. La administración de la clínica lo **pide** a la plataforma.

1. En **Clínicas**, abrí la clínica y presioná **Invitar**.
2. Escribí el **Correo**. Agregá **Nombre** y **Apellido** si la persona todavía no tiene cuenta.
3. Marcá uno o más **Roles**. La lista incluye los de base y los que haya creado la plataforma.
4. Presioná **Enviar invitación**.

![Invitar a una recepcionista: solo Recepción marcada (1)](img/plataforma-invitar.jpg)

**Resultado:** la persona recibe un correo para activar su cuenta (ver [1.2](#p1-activar)). Ver el detalle en el *Manual del administrador de plataforma*.

> **Al invitar a una recepcionista:** marcá solo **Recepción**. Ningún rol viene marcado de antemano.
>
> **A alguien que ya es miembro** se le suma un rol con **Agregar rol** en su fila de **Personal** (lo hace la plataforma):

![Agregar un rol a un miembro existente](img/plataforma-agregar-recepcion.jpg)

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

Si falta un dato obligatorio, el formulario lo marca en rojo y **no se envía**:

![Validación: faltan nombre y apellido](img/empleado-validacion.jpg)

**Editar:** el lápiz de la fila abre el formulario. Podés cambiar el código, el nombre visible, la cuenta y los datos de la persona. Presioná **Guardar cambios**.

<a id="p2-antiguo"></a>

#### Vincular un empleado antiguo con su persona

Los empleados registrados antes de esta versión pueden figurar como **«Sin persona vinculada»**. Para unirlos con sus datos personales, sin duplicarlos:

1. Tocá el **lápiz** del empleado. Aparece el aviso *«Este empleado aún no tiene persona vinculada»* (1).
2. En el buscador de arriba escribí su documento o su nombre → **Buscar**.
3. Presioná **Seleccionar** → **Sí, reutilizar persona**.
4. Presioná **Guardar cambios**.

![Empleado antiguo sin persona vinculada](img/empleado-vincular-antiguo.jpg)

![Confirmación antes de vincular](img/empleado-vincular-antiguo-confirmar.jpg)

Tené en cuenta:

- Si la persona no está registrada en la clínica, registrala primero (por ejemplo, como paciente) o creá un empleado nuevo.
- Una vez vinculado, un empleado **no se puede cambiar a otra persona**. El sistema responde *«Este empleado ya está vinculado a una persona y no puede reasignarse.»*
- Si la persona elegida **ya es empleada** en la clínica, el sistema no lo permite: una persona tiene una sola ficha laboral por clínica.

<a id="p2-desactivar"></a>

#### Desactivar un empleado (y decidir qué pasa con su acceso)

Desactivar **no borra** al empleado: conserva su historia y sus otros roles (por ejemplo, si también es paciente).

1. Tocá el ícono de **desactivar** al final de la fila. Se abre **«Desactivar empleado»**.
2. **Si el empleado no tiene cuenta:** presioná **Confirmar desactivación**.

   ![Empleado sin cuenta: solo confirmar](img/empleado-desactivar-sin-cuenta.jpg)

3. **Si el empleado tiene una cuenta de acceso**, el sistema exige elegir una opción antes de confirmar (el recuadro recuerda qué cuentas se pueden revocar desde acá):
   - **Revocar también su acceso al sistema** (1): recomendado para **bajas definitivas**. La persona deja de poder entrar a **esta** clínica enseguida, aunque tenga la sesión abierta.
   - **Mantener su acceso activo en esta clínica** (2): solo se desactiva la ficha laboral. Por ejemplo, alguien que cambia de tareas pero sigue usando el sistema.
4. Presioná **Confirmar desactivación**.

![Desactivar un empleado con cuenta: decisión obligatoria](img/empleado-desactivar-con-cuenta.jpg)

**Resultado:** aparece *«Empleado desactivado.»* o *«Empleado desactivado y acceso a la clínica revocado.»*

Importante:

- La revocación afecta **solo a esta clínica**. Si la persona trabaja en otra clínica, allí no cambia nada.
- **Volver a activar** al empleado (mismo ícono) **no le devuelve el acceso**. Para eso, la plataforma tiene que volver a invitarlo.
- **«Revocar» solo funciona para personal administrativo:** cuentas cuyo único rol en la clínica es **Recepción** o **Personal administrativo (futuro)**. El sistema **no lo permite** cuando la cuenta vinculada:
  - es la **tuya**;
  - tiene rol de **Odontólogo/a** o de **Administrador de clínica** (aunque además tenga Recepción);
  - pertenece a la **administración de plataforma**.

  En esos casos aparece *«Tu rol en esta clínica no permite esta acción.»* y **no se cambia nada**: ni la ficha ni el acceso.

![Intento de revocar una cuenta protegida: no se cambia nada](img/empleado-revocar-protegido.jpg)

<a id="p2-protegidos"></a>

**Si la cuenta tiene roles protegidos** (odontólogo, administrador o la tuya):

1. Desactivá la ficha laboral eligiendo **Mantener su acceso activo en esta clínica**.
2. Si además hay que quitarle el acceso, pedíselo a la **administración de plataforma**: **Revocar acceso** en la sección Personal de la clínica.

<a id="p2-reutilizar"></a>

### 2.6 Reutilizar una persona ya registrada

**Quién:** administrador de clínica. Aparece al registrar **pacientes**, **profesionales** y **empleados**.

Para no duplicar personas, antes de cargar datos nuevos buscá si la persona ya existe en la clínica.

1. En el buscador del formulario, escribí al menos 2 letras y presioná **Buscar** (o **Enter**). Podés buscar por:
   - **documento**, con o sin puntos: `4.567.890` o `4567890`;
   - **un apellido** o **un nombre**: `Insfrán`;
   - **nombre completo**, incluso compuesto: `María José González`.

   No hace falta escribir tildes ni respetar mayúsculas.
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

![Búsqueda por un solo apellido: Marta ya es paciente y empleada](img/buscar-una-palabra.jpg)

- Si no hay nadie con esos datos, aparece *«No se encontraron coincidencias en esta clínica.»* Recién ahí completá los datos de la persona nueva.

![Sin coincidencias](img/buscar-sin-resultados.jpg)

- Si aparece en rojo *«No se pudo comprobar si la persona ya existe en la clínica. Intentá nuevamente antes de crear un duplicado.»*, **no registres** todavía: volvé a buscar en unos segundos. Si persiste, avisá a soporte.
- La búsqueda es **solo dentro de tu clínica** y muestra como máximo 10 resultados. Si hay muchos parecidos, buscá por documento.
- **Reutilizar una persona no le da acceso al sistema** ni permisos.
- Para unir un empleado antiguo con su persona, ver [Vincular un empleado antiguo](#p2-antiguo).

<a id="p2-config"></a>

### 2.7 Configuración de la agenda

**Quién:** administrador de clínica.

En **Agenda**, el **engranaje** abre **Configuración de agenda**:

- **Duración predeterminada de la consulta**, por ejemplo 30 minutos.
- **Intervalo entre horarios sugeridos**, por ejemplo cada 15 minutos.

Los horarios de cada profesional se configuran en **Profesionales** (ver [4.3](#p4-horario)).

<a id="p2-persona-general"></a>

### 2.8 Persona general

**Quién:** el **administrador de plataforma**. Está disponible en todas las instalaciones y no requiere ningún rol clínico. Con otros roles aparece *«Esta sección es solo para el administrador del sistema.»*

#### En qué se diferencia de una persona de la clínica

| | Persona general | Persona de la clínica |
|---|---|---|
| **Dónde se carga** | **Plataforma** → **Personas** | Al registrar un paciente, profesional o empleado |
| **A quién pertenece** | Al sistema, sin clínica | Solo a la clínica donde se registró |
| **Número de ficha** | No tiene | Sí, cuando es paciente |
| **Documento** | Obligatorio al registrar | Opcional |

Son registros **separados**: crear una Persona general no crea un paciente. Para atender a alguien, registralo en **Pacientes** (ver [Parte 3](#parte-3)).

#### Abrir Persona general

1. Ingresá con la cuenta de administrador de plataforma.
2. En el menú lateral, abrí **Plataforma** → **Personas**.

![Personas: lista y botón Nueva Persona (datos ficticios)](img/persona-general-lista.jpg)

> En instalaciones antiguas con el menú heredado puede aparecer como **Administración** → **Persona**. Es la misma pantalla.
>
> La lista muestra hasta 100 personas.

#### Registrar una persona

1. Presioná **Nueva Persona**.
2. Completá **Nombre** y **Apellido** (obligatorios). **Teléfono** (hasta 20 caracteres) y **Dirección** son opcionales.
3. Si conocés la ubicación, elegí **departamento** y **ciudad** (ver [abajo](#p2-ciudad)). También podés dejarla vacía.
4. En **Documentos de identidad**, elegí el **Tipo** y escribí el **Número**. Los dos son necesarios.
5. Presioná **Crear Persona**. La ventana se cierra y la persona aparece en la lista.

![Nueva Persona con departamento y ciudad elegidos (datos ficticios)](img/persona-general-nueva.jpg)

Si falta un dato o no es válido, la persona no se guarda y cada campo indica qué corregir:

![Nueva Persona: cada campo indica qué falta](img/persona-alta-errores.jpg)

Los documentos se cargan al crear la persona. No se modifican desde **Editar Persona**.

<a id="p2-ciudad"></a>

#### Elegir departamento y ciudad

Funciona igual en Persona general y en Pacientes.

1. **País:** viene elegido **Paraguay**.
2. **Departamento:** abrí la lista y escribí parte del nombre, por ejemplo `cent` para **Central**.
3. **Ciudad:** se habilita después de elegir el departamento. Escribí parte del nombre, por ejemplo `luq`, y elegí **LUQUE**.

Tené en cuenta:

- La lista muestra **solo** las ciudades del departamento elegido. Si dice *«No se encontraron resultados»*, revisá el departamento.
- Si elegís un departamento, también tenés que elegir una ciudad.
- Al cambiar el departamento, la ciudad se vacía y hay que elegirla de nuevo.
- La **X** del departamento quita la ubicación completa.

#### Modificar una persona o su ciudad

1. Tocá el **lápiz** de la fila. Se abre **Editar Persona** con la ciudad guardada.
2. Cambiá lo que necesites. Para otra ciudad, elegí primero el departamento si es distinto.
3. Presioná **Guardar cambios**.

![Editar Persona: muestra el departamento y la ciudad guardados (datos ficticios)](img/persona-general-editar.jpg)

Si cambiás solo el teléfono u otro dato, la ciudad se conserva.

> **Si aparece «No se pudo cargar el catálogo de ciudades»**, podés guardar los demás datos: la ciudad registrada no cambia. Para elegir otra ciudad, presioná **Reintentar**.

#### ¿Se puede eliminar una persona?

**No.** Las personas no se eliminan del sistema. Si un dato está mal, corregilo con el **lápiz**.

<a id="p2-roles-editar"></a>

### 2.9 Crear y modificar roles

**Quién:** administrador de plataforma. Menú **Plataforma** → **Roles y permisos**.

![Roles y permisos: Nuevo rol (1) y Editar (2)](img/plataforma-roles.jpg)

**Crear un rol:**

1. Presioná **Nuevo rol**.
2. Escribí el **Nombre**, por ejemplo «Médico/a clínico/a», y una **Descripción** opcional.
3. Marcá los **Permisos**. Si uno necesita otro, se marca solo: «Registrar antecedentes y consultas» suma «Ver la ficha clínica» y «Ver pacientes».
4. Presioná **Crear rol**.

**Resultado:** aparece **«Rol creado. Ya podés asignarlo desde cada clínica.»** El rol todavía no lo tiene nadie: asignalo con **Agregar rol** o al **Invitar** (ver [2.3](#p2-invitar)).

**Modificar un rol:** presioná **Editar**, cambiá el nombre, la descripción o los permisos y presioná **Guardar cambios**.

![Editar un rol: nombre, descripción y permisos por tema](img/plataforma-rol-editar.jpg)

Antes de guardar, tené en cuenta:

- **Vale para todas las clínicas.** No hay roles distintos por clínica.
- **Rige enseguida.** Cada persona con ese rol gana o pierde el permiso en su próxima acción, sin volver a ingresar. El menú puede tardar hasta un minuto en actualizarse.
- **Historia clínica y Periodontograma:** si marcás esos permisos, el rol ve información médica. Son independientes: se puede dar uno sin el otro. La pantalla lo avisa. Asignalo solo a quienes atienden.
- **Los roles no se eliminan.** Para que alguien deje de tenerlo, quitáselo desde la clínica.
- **La administración de plataforma no es un rol de esta lista:** ningún rol de clínica puede otorgarla.

Cada creación o cambio queda registrado en la auditoría del sistema.

---

<a id="parte-3"></a>

## Parte 3 — Pacientes

**Quién:** administrador de clínica (registrar, editar, desactivar) · recepción (registrar y editar) · odontólogo/a (ver y editar datos).

![Lista de pacientes](img/pacientes-lista.jpg)

### 3.1 Buscar un paciente

Menú **Pacientes**. Escribí en el buscador un nombre, apellido, documento o número de ficha. No hace falta escribir tildes. Con el filtro de estado ves los activos o los inactivos.

### 3.2 Registrar un paciente

1. Presioná **Nuevo paciente**.
2. **Primero buscá** si la persona ya existe (ver [2.6](#p2-reutilizar)). Por ejemplo, alguien que ya es empleado o profesional de la clínica.
3. Si no existe, completá **Nombre** y **Apellido** (obligatorios). Si los tenés: tipo y número de documento, fecha de nacimiento, teléfono, correo, dirección y ciudad. Para la ubicación, elegí primero el departamento y después la ciudad; podés escribir parte del nombre para filtrar (ver [Elegir departamento y ciudad](#p2-ciudad)). En edición, la ubicación histórica se muestra por separado. Confirmá la ciudad correcta antes de cambiarla.
4. **Responsable legal (opcional):** para menores, elegí a otro paciente de la clínica y la relación: madre, padre, tutor legal, cónyuge u otro.
5. Presioná **Registrar paciente**.

**Resultado:** el paciente recibe el **número de ficha** siguiente de la clínica.

![Nuevo paciente con departamento y ciudad elegidos (datos ficticios)](img/paciente-nuevo-ciudad.jpg)

Si hay datos inválidos, el formulario los marca en rojo y el paciente no se registra:

![Validación: nombre con números, fecha futura y teléfono incompleto](img/paciente-validacion.jpg)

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
  - La ventana muestra la ciudad guardada.
  - Para cambiarla, elegí el departamento (si es otro) y la ciudad nueva. La ficha muestra la ciudad actualizada en **Información personal**.
  - Si cambiás solo otro dato, la ciudad se conserva, incluso cuando la lista de ciudades no está disponible.
  - **Ubicación histórica** es el texto cargado antes de que existiera la lista. Se conserva aunque elijas una ciudad.
- **Desactivar** (solo administración de clínica): el sistema pide confirmación. El paciente no se borra: conserva su historia y deja de recibir turnos nuevos. Con **Activar** vuelve.

![Confirmación antes de desactivar un paciente](img/paciente-confirmar-desactivar.jpg)
- Los botones **Ficha clínica y consultas**, **Odontograma FDI** y **Tratamientos y presupuestos** llevan a la información clínica. **Solo los odontólogos** la pueden abrir.

![Paciente menor con responsable legal](img/paciente-responsable.jpg)

### 3.4 Historial

El historial clínico (consultas, odontograma, diagnósticos y tratamientos) está en la **Ficha clínica** (ver [Parte 6](#parte-6)). En los datos del paciente solo figuran sus próximos turnos.

---

<a id="parte-4"></a>

## Parte 4 — Profesionales

**Quién:** administrador de clínica (registrar y editar) · odontólogo/a y recepción (ver).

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

El ícono al final de la fila lo desactiva después de pedir confirmación: **no recibe turnos nuevos** y conserva su historia de turnos y consultas. Con el mismo ícono se vuelve a activar.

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

**Quién:** administrador de clínica y recepción (toda la agenda) · odontólogo/a (solo sus turnos).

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

> **Excepción:** la casilla **Permitir fuera del horario de atención (excepción)** permite agendar fuera del horario. Solo funciona para la **administración de clínica**. Si la marca otro rol, el sistema igual rechaza el turno por estar fuera de horario.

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

Se abre desde el paciente, desde una consulta o desde el menú **Odontograma**, eligiendo al paciente.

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
2. Presioná **Procedimiento**, elegilo del catálogo y completá la pieza o superficie si las pide. La lista indica si es **Global** o **Propio** de la clínica. Podés vincular el **diagnóstico que trata**, la **etapa** y el **orden**.
3. Presioná **Proponer** para presentarlo al paciente. Después registrá **Aceptado** o **Rechazado**.
4. Con el plan aceptado, cada procedimiento se puede **Programar** (con un turno), **Iniciar**, **Marcar realizado** o **Cancelar** (con motivo).

Al marcar un procedimiento como **realizado**:

- el odontograma se actualiza;
- el hallazgo tratado queda **reemplazado**, nunca borrado;
- el diagnóstico pasa a **Resuelto**;
- la barra **Progreso** avanza.

### 6.7 Presupuestos

Desde **Tratamientos y presupuestos**, elegí **Imprimir / PDF** dentro de un plan. Verificá paciente, profesional, versión e importes. Para generar el archivo seleccioná **Guardar como PDF**, papel A4 y desactivá encabezados y pies del navegador. El documento contiene datos privados. Guardalo en una ubicación autorizada. Incluye los ítems vigentes y su programación disponible. Los cancelados quedan fuera.

El catálogo global admite un precio sugerido por clínica. Podés cambiarlo para el ítem. Modificar el catálogo después de guardar el plan conserva sus importes.

**Procedimientos exclusivos de la clínica.** También se pueden usar en los planes:

1. La administración de la clínica abre **Procedimientos** → **Nuevo procedimiento propio** y completa código, nombre, qué requiere y precio.
2. El odontólogo lo encuentra en la lista del plan, marcado como **Propio**. Las demás clínicas no lo ven.

![Elegir un procedimiento propio en un plan (datos ficticios)](img/plan-procedimiento-propio.jpg)

- Cambiar el nombre o el precio en el catálogo, o desactivar el procedimiento, **no modifica los planes ya cargados** ni su impresión.
- Desactivado, deja de ofrecerse para planes nuevos.

**Cambiar el precio de un ítem.** Con el plan en **Borrador**, tocá el lápiz junto al precio (**Modificar precio**) y presioná **Guardar precio**. Cambia solo ese plan, no el catálogo. Después de **Proponer**, el precio ya no se edita.

- **Precio unitario** × **cantidad** = **subtotal**, en guaraníes, sin decimales. El precio inicial es el **sugerido** del catálogo: ajustalo a la tarifa de la clínica.
- **Descuento:** tocá el lápiz. No puede superar el subtotal y **exige un motivo**.
- **Total (PYG) = subtotal − descuento.**
- Es un **presupuesto clínico, no una factura**: el sistema no emite comprobantes ni registra pagos.

*Ejemplo ficticio:* resina ₲ 250.000 + profilaxis 2 × ₲ 180.000 + implante ₲ 5.000.000 = ₲ 5.610.000. Con un descuento de ₲ 110.000 («Paciente frecuente»), el **total es ₲ 5.500.000**.

<a id="p6-perio"></a>

### 6.8 Periodontograma

Registra el estado de las encías y del soporte de cada pieza. **Es independiente del odontograma:** lo que cargás en uno no cambia el otro.

| | Odontograma | Periodontograma |
|---|---|---|
| **Qué registra** | Estado de cada pieza y sus caras: caries, restauraciones, ausencias | Encías y soporte: sondaje, recesión, sangrado, placa, supuración, movilidad y furcación |
| **Cómo se guarda** | Un registro que se actualiza con cada hallazgo | Una evaluación completa por fecha, que se finaliza |
| **Dentición** | Permanente, temporal y mixta | Permanente |
| **Permiso** | Historia clínica | Periodontograma |

Si una pieza figura ausente en el odontograma, hay que marcarla también en el periodontograma.

**Quién:** profesionales con permiso de **Periodontograma** y cuenta vinculada a su ficha profesional. **Dónde:** menú **Periodontograma** → elegí al paciente. También desde el paciente, la ficha clínica o una consulta en curso.

![Evaluaciones de un paciente (datos ficticios)](img/periodontograma-historial.jpg)

**Registrar una evaluación:**

1. Presioná **Nueva evaluación**, revisá fecha y hora y presioná **Crear borrador**. Empieza vacía.
2. Tocá una pieza en el gráfico. Abajo aparecen sus **seis sitios**: tres por vestibular y tres por palatino o lingual. Si tocás un sitio, el cursor va directo a su casilla.
3. Escribí **Sondaje** y **Recesión** en milímetros. Con **Enter** pasás al sitio siguiente. El dibujo se actualiza mientras escribís. El **NIC** (nivel de inserción clínica) se calcula solo.
4. En **Sangrado**, **Placa** y **Supuración**, cada toque cambia entre **—**, **Sí** y **No**. **El resto: No** completa los sitios sin registrar de esa pieza.
5. Si corresponde, indicá **Movilidad**, **Furcación**, una nota, o marcá la pieza como **Ausente** o **Implante**.
6. Pasá a otra pieza con las flechas o desde el mapa.
7. Presioná **Guardar borrador**. Podés cerrar y seguir después con **Continuar borrador**.
8. Al terminar, presioná **Finalizar**.

![Registro de la pieza 16 (datos ficticios)](img/periodontograma-pieza.jpg)

Tené en cuenta:

- **Vacío o «—» significa no registrado.** **0** y **No** son datos. El sistema no completa nada por su cuenta.
- **Recesión negativa:** el margen está por encima del límite amelocementario.
- **Pieza ausente:** no lleva mediciones. **Implante:** no lleva movilidad, furcación ni NIC.
- **Finalizada no se modifica.** Si tiene un error, usá **Anular** con un motivo y creá otra. Nada se borra.
- **Solo quien la creó** puede modificarla, finalizarla o anularla. Los demás profesionales con permiso la ven.
- Hay **un borrador por paciente** para cada profesional.

**Cómo se lee el gráfico:**

![Gráfico de una evaluación finalizada (datos ficticios)](img/periodontograma-mapa.jpg)

Vista frente al paciente. Las coronas miran al número de la pieza y la cara vestibular queda hacia afuera. La escala está en milímetros desde el **LAC** (límite amelocementario).

| En el gráfico | Significa |
|---|---|
| Barra azul rayada | Sondaje: va del margen de la encía al fondo |
| Barra punteada, sin relleno | Hay sondaje, pero **no se registró la recesión**. Se dibuja desde el LAC solo como referencia |
| Línea rosada con puntos | Margen de la encía, según la recesión registrada |
| Círculo rojo · cuadrado azul · rombo naranja | Sangrado · placa · supuración |
| Los mismos símbolos, chicos y vacíos | Se evaluó y la respuesta fue **No** |
| Punto «·» | No registrado |
| Triángulo con número | Furcación y su grado |
| **Mov.** bajo el número | Movilidad y su grado |
| Diente punteado y tachado | Pieza ausente |
| Tornillo con corona punteada | Implante |
| Flecha en el borde | La medida supera los 15 mm del dibujo. El número es el valor exacto |

Los dientes son **esquemáticos**: no representan la anatomía del paciente. Los colores identifican el tipo de dato. **El sistema no indica si un valor es normal ni sugiere un diagnóstico**: eso lo decide el profesional.

En tabletas y celulares, deslizá cada arcada hacia los costados.

**Comparar dos evaluaciones:** en la lista, marcá dos y presioná **Comparar**. Se ven los dos gráficos, de la más antigua a la más nueva, y una tabla sitio por sitio. La diferencia aparece solo si ambas tienen el dato. El sistema no interpreta si hubo mejoría.

![Comparación de dos evaluaciones (datos ficticios)](img/periodontograma-comparar.jpg)

**Imprimir o guardar en PDF:** **Imprimir / PDF** abre un documento A4. La primera hoja tiene los datos del paciente y el gráfico de ambas arcadas. Siguen las mediciones en detalle, las notas, las observaciones y el espacio para la firma. Solo se detallan los cuadrantes con datos. Los símbolos tienen formas distintas para que se lea también en blanco y negro. Un borrador o una evaluación anulada lo indican en el documento.

![Primera hoja del documento (datos ficticios)](img/periodontograma-impresion.jpg)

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

El rol **«Personal administrativo (futuro)»** **no tiene módulos habilitados**: quien solo tiene ese rol ve *«Tu rol en esta clínica todavía no tiene módulos habilitados»*. Para recepción, el rol correcto es **Recepción**.

![Cuenta con el rol Personal administrativo (futuro): sin módulos habilitados](img/inicio-sin-modulos.jpg)

**¿Qué rol necesita recepción para dar turnos?**
El rol **Recepción**. Con él se puede:

- buscar, registrar y editar pacientes;
- ver profesionales y sus horarios;
- dar, confirmar, reprogramar y cancelar turnos de **cualquier** profesional.

No da acceso a la ficha clínica, al odontograma, a diagnósticos ni a tratamientos. Tampoco permite desactivar pacientes, gestionar profesionales, empleados ni roles, ni agendar fuera de horario. Ver el *Manual de recepción*. Lo asigna la plataforma al invitar o con **«+ Recepción»** (ver [2.3](#p2-invitar)).

**Desactivé a un empleado, ¿por qué sigue entrando?**
Porque al desactivarlo elegiste **Mantener su acceso activo**, o porque su cuenta tiene un rol protegido (odontólogo o administrador) y no se puede revocar desde Empleados. Para quitárselo, pedí a la plataforma **Revocar acceso**. Volver a activar y desactivar no sirve: ver [Desactivar un empleado](#p2-desactivar).

**¿Cómo vinculo un empleado antiguo con sus datos personales?**
Editalo, buscá a la persona arriba y confirmala con **Sí, reutilizar persona** (ver [Vincular un empleado antiguo](#p2-antiguo)).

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
| **«Este empleado ya está vinculado a una persona y no puede reasignarse.»** | El empleado ya tiene su persona | Si te equivocaste de persona, avisá a soporte; no se cambia desde la pantalla |
| **«Tu rol en esta clínica no permite esta acción.»** al desactivar un empleado eligiendo «Revocar» | La cuenta vinculada es tuya o tiene un rol protegido | Desactivá eligiendo «Mantener su acceso» y pedí la revocación a la plataforma ([ver cómo](#p2-protegidos)) |
| **«No se encontraron coincidencias en esta clínica.»** | Nadie registrado con esos datos | Probá por documento; si sigue sin aparecer, registrala como nueva |
| **«No se pudo comprobar si la persona ya existe en la clínica…»** (en rojo) | La búsqueda falló | **No registres todavía.** Reintentá en unos segundos; si persiste, avisá a soporte |
| **«Sin permiso»** · **«Tu rol en esta clínica no permite esta acción.»** | Tu rol no incluye esa tarea | Es correcto. Si la necesitás, pedí el rol a la plataforma ([2.1](#p2-roles)). |
| **«Tu rol en esta clínica todavía no tiene módulos habilitados.»** | La cuenta solo tiene el rol «Personal administrativo (futuro)» | Ver [Parte 7](#parte-7) |
| **«Tu cuenta no está vinculada a una ficha profesional»** | El odontólogo no está vinculado | La administración vincula la cuenta ([4.2](#p4-cuenta)) |
| **«El profesional / El paciente ya tiene un turno en ese horario.»** | Superposición | Elegí otro horario |
| **«No quedan horarios libres ese día.»** · fuera del horario | Profesional no disponible | Otra fecha u otro profesional; excepción solo por la administración |
| **«La asistencia se registra cuando llega la hora del turno.»** | Todavía no es la hora | Esperá a la hora del turno |
| **«Seleccione una ciudad del departamento indicado.»** · **«Completá la ciudad.»** | Elegiste un departamento, pero no la ciudad | Elegí la ciudad, o quitá el departamento con la **X** ([ver cómo](#p2-ciudad)) |
| **«No se pudo cargar el catálogo de ciudades.»** | La lista de ciudades no está disponible | Podés guardar los demás datos; la ciudad registrada no cambia. Para elegir otra, presioná **Reintentar**. Si sigue, avisá a soporte |
| **«El documento con número … ya está registrado.»** | Otra Persona general ya tiene ese número | Buscala en la lista en lugar de crear otra |
| **«Esta sección es solo para el administrador del sistema.»** | Tu cuenta no puede usar Persona general | Es correcto. Para pacientes, usá **Pacientes** |
| **«Ya existe un rol con ese nombre.»** | Hay otro rol igual, aunque cambien mayúsculas o tildes | Elegí otro nombre o editá el existente |
| **«El teléfono no puede tener más de 20 caracteres.»** | El teléfono de Persona general es demasiado largo | Dejá un solo número |
| **«Revisá los datos ingresados.»** | Algún dato tiene un formato inválido | Corregí los campos marcados en rojo |
| **«El registro ya no existe en esta clínica.»** | Lo desactivaron, lo cambiaron o es de otra clínica | Volvé a la lista y buscalo de nuevo |
| **«El servicio no está disponible. Intentá nuevamente en unos minutos.»** | Error al guardar o problema del servidor | Esperá y reintentá. Si sigue, avisá a soporte con la hora y la pantalla. |
| **No aparece «Nueva evaluación» en el periodontograma** | Tu cuenta no está vinculada a una ficha profesional | En **Profesionales**, creá tu ficha con **Vincular mi cuenta**, o pedíselo a la administración ([4.2](#p4-cuenta)) |
| **«Ya tenés una evaluación en borrador para este paciente…»** | Quedó un periodontograma sin terminar | Abrila con **Continuar borrador**, o anulala |
| **«La evaluación se modificó en otra pantalla…»** | La guardaste desde otra pestaña o equipo | Lo que escribiste sigue en pantalla, pero no se guardó. Anotalo, recargá la página y volvé a cargarlo |
| **«La sesión se renovó y la operación no se guardó…»** | Pasó tiempo sin actividad mientras completabas un formulario | Tus datos siguen en el formulario: volvé a guardar |
| **«Este módulo todavía no está habilitado en el servidor.»** | Falta una actualización del servidor | Avisá a soporte |
| **«Tu sesión expiró. Iniciá sesión nuevamente.»** · **«Tu sesión se renovó o expiró.»** | Pasó mucho tiempo sin actividad | Ingresá otra vez. Volvé a cargar lo que no se haya guardado. |
| **«Tu acceso a la clínica seleccionada cambió.»** | Te quitaron un rol o el acceso | Elegí otra clínica o consultá a la plataforma |
| **No llega el correo de invitación o de recuperación** | Correo mal escrito, spam o demora | Revisá spam. La invitación se puede reenviar hasta 5 veces. El código de recuperación vence en 1 hora: pedí uno nuevo. |
| **El buscador de personas no muestra a alguien que sabés que existe** | Escribiste menos de 2 letras, un error de tipeo, o hay más de 10 parecidos | Buscá por **documento**. Si sigue sin aparecer, no la registres de nuevo: avisá a la administración. |

---

<a id="glosario"></a>

## Glosario

| Término | Significado |
|---|---|
| **Clínica** | Espacio de trabajo independiente. Sus datos nunca se mezclan con los de otra. |
| **Cuenta / usuario** | Correo y contraseña para ingresar. Se crea por invitación. |
| **Rol** | Conjunto de permisos que una cuenta tiene en una clínica. De base: Administrador de clínica, Odontólogo/a y Recepción. La plataforma puede crear otros. |
| **Permiso** | Una acción concreta que un rol habilita, por ejemplo «Registrar pacientes». |
| **Recepción** | Rol para el mostrador: pacientes y agenda, sin datos clínicos ni administración. |
| **Persona** | Datos civiles de alguien dentro de la clínica. Se registra una vez. |
| **Paciente / Profesional / Empleado** | Roles de una persona en la clínica: se atiende, atiende o trabaja. |
| **Vincular** | Asociar una cuenta a una ficha profesional o laboral, o reutilizar una persona existente. No da permisos. |
| **Ficha (número)** | Número correlativo de paciente en la clínica |
| **Ficha clínica** | Antecedentes y consultas de un paciente. Solo para roles con permiso de historia clínica. |
| **FDI** | Numeración internacional de piezas dentales (11–48 permanentes, 51–85 temporales) |
| **Hallazgo** | Lo que se observa en una pieza o una cara: caries, restauración, ausencia… |
| **Sondaje** | Profundidad medida entre el margen de la encía y el fondo del surco o la bolsa, en mm |
| **LAC** | Límite amelocementario: donde termina la corona y empieza la raíz. Es el 0 de la escala del periodontograma |
| **NIC** | Nivel de inserción clínica: sondaje más recesión |
| **Plan de tratamiento** | Procedimientos previstos para un paciente, con su presupuesto |
| **PYG / ₲** | Guaraníes, sin decimales |
| **Desactivar** | Dejar inactivo sin borrar. Se puede volver a activar. |
| **Revocar acceso** | Quitar a una cuenta el acceso a una clínica. Lo hace la plataforma, o la administración de la clínica al desactivar a un empleado de recepción eligiendo «Revocar». Volver a activar al empleado no lo devuelve. |
| **Rol protegido** | Cualquiera que no sea Recepción o Personal administrativo, incluidos los roles creados por la plataforma: su acceso solo lo revoca la plataforma. |

---

<a id="ayuda-rapida"></a>

## Ayuda rápida

| Quiero… | Dónde |
|---|---|
| Registrar un paciente | **Pacientes** → **Nuevo paciente** (buscá antes si ya existe) |
| Dar un turno | **Agenda** → **Nuevo turno** → **Agendar** |
| Ver los turnos de hoy | **Inicio** → **Abrir agenda de hoy** |
| Registrar un profesional | **Profesionales** → **Nuevo profesional** |
| Registrar a alguien de recepción o limpieza | **Empleados** → **Nuevo empleado** |
| Reutilizar a alguien que ya está registrado | En el formulario: buscar (documento, apellido o nombre) → **Seleccionar** → **Sí, reutilizar persona** |
| Vincular un empleado antiguo con su persona | **Empleados** → lápiz → buscar → **Seleccionar** → **Sí, reutilizar persona** → **Guardar cambios** |
| Dar de baja a un empleado que se va | **Empleados** → desactivar → **Revocar también su acceso al sistema** → **Confirmar desactivación** |
| Crear o modificar un rol | **Plataforma** → **Roles y permisos** (solo administración de plataforma) |
| Vincularme como profesional | **Profesionales** → mi ficha → **Vincular mi cuenta** |
| Atender a un paciente | **Agenda** → **Atender** en el turno |
| Registrar un periodontograma | **Periodontograma** → paciente → **Nueva evaluación** |
| Cambiar de clínica | **Cambiar clínica** (arriba) |
| Recuperar o cambiar la contraseña | Pantalla de ingreso → **¿Olvidaste tu contraseña?** |
| Salir | Tu nombre (arriba a la derecha) → **Cerrar sesión** |

---

<a id="anexo-soporte"></a>

## Anexo — Para soporte técnico: actualizar el sistema

Esta sección es para quien instala o actualiza el servidor, no para el personal de la clínica.

Cada versión nueva puede traer **migraciones**: cambios en la estructura de la base de datos. Se aplican **siempre antes** de poner en marcha la versión nueva y siguiendo este orden:

1. **Respaldo** verificable de la base de datos.
2. **Ver qué falta** (no cambia nada): `npm run db:migrate -- --database=<base> --confirm=<base>`.
3. **Aplicar**: `npm run db:migrate -- --apply --database=<base> --confirm=<base>`. El nombre de la base se escribe dos veces a propósito: si no coincide, no se ejecuta.
4. **Comprobar** (solo lectura): `npm run db:check`. Tiene que indicar **21/21** migraciones, **18** permisos y roles con **14** (administración), **10** (odontólogo), **7** (recepción) y **0** (personal administrativo) permisos. Si la plataforma modificó o creó roles desde **Roles y permisos**, esas cantidades cambian y es correcto.
5. **Arrancar** la aplicación.

Si alguien intenta arrancar la versión nueva sin aplicar las migraciones, el servidor **se niega a iniciar** en producción y registra qué migraciones faltan. Así se evita que la clínica trabaje con una base incompatible.

**Próximas incorporaciones.** El Inicio puede mostrar una lista informativa de funciones planificadas. Está **oculta** de forma predeterminada y debe seguir así en QA y Producción. La controla la web, en su archivo `.env`:

```
MOSTRAR_PROXIMAS_INCORPORACIONES=false
```

Con `true` se muestran solo los textos: esas funciones no existen todavía y sus direcciones responden «no encontrado». Después de cambiar el valor, ejecutá `php artisan config:clear` en la web.

En una instalación nueva, las migraciones crean también los roles y permisos: no hace falta ningún script adicional. Volver a ejecutar los seeds no repone los permisos que la plataforma haya quitado a un rol.

El procedimiento completo con Docker está en el repositorio de la API: `deploy/odonto-lab/README.md`.

---

<a id="manuales-por-rol"></a>

## Manuales por rol

Versiones reducidas, con solo las tareas de cada rol:

- [Administrador de plataforma](roles/ADMINISTRADOR_PLATAFORMA.md)
- [Administrador de clínica](roles/ADMINISTRADOR_CLINICA.md)
- [Odontólogo/a](roles/ODONTOLOGO.md)
- [Recepción y personal administrativo](roles/RECEPCION.md)

Cambios de este manual: [CHANGELOG.md](CHANGELOG.md).

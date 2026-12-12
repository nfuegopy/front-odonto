# Manual del administrador de plataforma

| | |
|---|---|
| **Versión del manual** | 2.0 · 12/12/2026 |
| **Versión del sistema** | API `3b46a01` · web `6bc1ed6` |
| **Manual completo** | [MANUAL_USUARIO.md](../MANUAL_USUARIO.md) |

Datos de ejemplo ficticios. El nombre que aparece en pantalla es provisorio.

## 1. Tu rol

Das de alta las clínicas y decidís **quién** entra a cada una y **con qué rol**.

| Podés | No podés |
|---|---|
| Crear y consultar clínicas | Ver pacientes, agenda, fichas clínicas ni empleados |
| Invitar personas a una clínica | Registrar consultas, hallazgos o tratamientos |
| Agregar o quitar roles a un miembro | Entrar a una clínica como si fueras miembro |
| Revocar el acceso de un miembro | Ver contraseñas (nadie puede) |

![Inicio del administrador de plataforma](../img/plataforma-inicio.jpg)

## 2. Ingresar, recuperar la contraseña y salir

Ver el manual completo: [1.1 Ingresar](../MANUAL_USUARIO.md#p1-ingresar), [1.3 Recuperar la contraseña](../MANUAL_USUARIO.md#p1-recuperar) y [1.6 Cerrar sesión](../MANUAL_USUARIO.md#p1-salir).

## 3. Clínicas

Menú **Clínicas**.

![Listado de clínicas: Nueva clínica (1)](../img/plataforma-clinicas.jpg)

1. **Buscar:** por nombre o código. El filtro de estado muestra activas o inactivas.
2. **Nueva clínica:** nombre (obligatorio), código opcional y estado.
3. **Abrir una clínica:** muestra sus datos, su **Personal** y sus **Invitaciones**.

![Detalle de la clínica: Personal e Invitaciones](../img/plataforma-clinica-detalle.jpg)

Cada clínica es **independiente**: sus pacientes, profesionales, agenda y datos clínicos nunca se mezclan con los de otra.

## 4. Invitar

**Nadie se registra solo**: se entra únicamente por invitación.

1. En la clínica, presioná **Invitar**.
2. Escribí el **Correo**. Completá **Nombre** y **Apellido** si la persona todavía no tiene cuenta.
3. Marcá los **Roles**: **Administrador de clínica** y/o **Odontólogo**.
4. Presioná **Enviar invitación**.

![Invitar a la clínica](../img/plataforma-invitar.jpg)

| Estado | Significa | Acciones |
|---|---|---|
| Pendiente | Enviada, todavía no aceptada | Reenviar (hasta 5 veces), Revocar |
| Aceptada | Ya es miembro | — |
| Vencida | Pasaron 48 horas | Reenviar le da una nueva vigencia |
| Revocada | Anulada | — |

Si la persona **ya tiene cuenta** (trabaja en otra clínica), acepta con la misma cuenta: no se crea otra.

> **Recepción:** el formulario solo ofrece dos roles. Todavía no existe un rol de recepción con módulos propios. El rol **«Personal administrativo (futuro)»** que puede figurar en un miembro **no habilita ninguna pantalla**. Para que alguien de recepción dé turnos y registre pacientes, hoy necesita **Administrador de clínica**. Ese rol no da acceso a datos clínicos, pero sí permite gestionar profesionales y empleados. Decidilo con la clínica.

## 5. Personal: roles y acceso

En la sección **Personal** de la clínica:

- **Agregar un rol:** **+ Administrador de clínica** o **+ Odontólogo/a** → confirmar. Los permisos pasan a ser la **suma** de los roles.
- **Quitar un rol:** la **×** junto al rol → confirmar. Los demás roles se conservan.
- **Revocar acceso:** la persona pierde el acceso a esa clínica. Su sesión deja de funcionar y ve *«Tu acceso a la clínica seleccionada cambió»*.

Una misma cuenta puede tener **los dos roles**. Por ejemplo, la dueña del consultorio que también atiende: es **una sola** cuenta con dos roles.

> **Cuando alguien deja la clínica:** si la clínica desactiva a esa persona como **empleado** o **profesional**, eso **no** le quita el acceso. Para quitárselo, usá **Revocar acceso** acá.

## 6. Problemas frecuentes

| Situación | Qué hacer |
|---|---|
| «No tenés acceso activo a ninguna clínica» al abrir pantallas de una clínica | Es correcto: tu rol no ve datos de clínicas |
| La invitación venció | **Reenviar** |
| La persona no recibe el correo | Revisá que el correo esté bien escrito y que mire en spam. Reenviá. |
| Alguien con rol «Personal» no ve nada | Ese rol no tiene módulos. Ver la nota de la sección 4. |

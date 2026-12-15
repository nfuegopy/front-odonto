# Manual del administrador de plataforma

| | |
|---|---|
| **Versión del manual** | 2.7 · 15/12/2026 |
| **Versión del sistema** | API `807d542` · web `f25adc4` |
| **Manual completo** | [MANUAL_USUARIO.md](../MANUAL_USUARIO.md) |

Datos de ejemplo ficticios. El nombre que aparece en pantalla es provisorio.

## 1. Tu rol

Das de alta las clínicas y decidís **quién** entra a cada una, **con qué rol** y **qué puede hacer cada rol**.

| Podés | No podés |
|---|---|
| Crear y consultar clínicas | Ver pacientes, agenda, fichas clínicas ni empleados |
| Invitar personas a una clínica | Registrar consultas, hallazgos o tratamientos |
| Crear roles y cambiar sus permisos | Eliminar personas ni roles |
| Agregar o quitar roles a un miembro | Entrar a una clínica como si fueras miembro |
| Revocar el acceso de un miembro | Ver contraseñas (nadie puede) |

![Inicio del administrador de plataforma](../img/plataforma-inicio.jpg)

## 2. Ingresar, recuperar la contraseña y salir

Ver el manual completo: [1.1 Ingresar](../MANUAL_USUARIO.md#p1-ingresar), [1.3 Recuperar la contraseña](../MANUAL_USUARIO.md#p1-recuperar) y [1.6 Cerrar sesión](../MANUAL_USUARIO.md#p1-salir).

## 3. Clínicas

Menú **Clínicas**.

![Listado de clínicas: Nueva clínica (1)](../img/plataforma-clinicas.jpg)

1. **Buscar:** por nombre o código. El filtro de estado muestra activas o inactivas.
2. **Nueva clínica:** nombre (obligatorio), código opcional y estado. Marcá una o varias áreas. Odontología aparece seleccionada por defecto. Medicina general y evaluación craneal quedan como áreas habilitables para próximos módulos. El rol de plataforma permite administrar clínicas sin membresía. El acceso clínico requiere membresía activa.
3. **Abrir una clínica:** muestra sus datos, su **Personal** y sus **Invitaciones**.

![Detalle de la clínica: Personal e Invitaciones](../img/plataforma-clinica-detalle.jpg)

Cada clínica es **independiente**: sus pacientes, profesionales, agenda y datos clínicos nunca se mezclan con los de otra.

## 4. Invitar

**Nadie se registra solo**: se entra únicamente por invitación.

1. En la clínica, presioná **Invitar**.
2. Escribí el **Correo**. Completá **Nombre** y **Apellido** si la persona todavía no tiene cuenta.
3. Marcá uno o más **Roles**. Ninguno viene marcado de antemano.
4. Presioná **Enviar invitación**.

![Invitar a la clínica](../img/plataforma-invitar.jpg)

| Estado | Significa | Acciones |
|---|---|---|
| Pendiente | Enviada, todavía no aceptada | Reenviar (hasta 5 veces), Revocar |
| Aceptada | Ya es miembro | — |
| Vencida | Pasaron 48 horas | Reenviar le da una nueva vigencia |
| Revocada | Anulada | — |

Si la persona **ya tiene cuenta** (trabaja en otra clínica), acepta con la misma cuenta: no se crea otra.

**Qué rol elegir:**

| Persona | Rol |
|---|---|
| Dueño o encargado de la clínica | Administrador de clínica |
| Odontólogo que atiende | Odontólogo (más Administrador si también administra) |
| Otro profesional de salud | Un rol propio: ver [Roles y permisos](#roles-y-permisos) |
| Personal de mostrador | **Recepción**: pacientes y agenda, sin datos clínicos ni administración |

> El rol **«Personal administrativo (futuro)»** que puede figurar en un miembro no habilita pantallas, y la **×** para quitarlo responde con un error. Dejalo como está.

## 5. Personal: roles y acceso

En la sección **Personal** de la clínica:

- **Agregar un rol:** **Agregar rol** → elegilo de la lista → confirmar. Los permisos pasan a ser la **suma** de los roles.

![Agregar un rol a un miembro existente](../img/plataforma-agregar-recepcion.jpg)

- **Quitar un rol:** la **×** junto al rol → confirmar. Los demás roles se conservan.
- **Revocar acceso:** la persona pierde el acceso a esa clínica. Su sesión deja de funcionar y ve *«Tu acceso a la clínica seleccionada cambió»*.

Una misma cuenta puede tener **varios roles**. Por ejemplo, la dueña de la clínica que también atiende: es **una sola** cuenta con dos roles.

> **Cuando alguien deja la clínica:** la administración de la clínica puede revocar desde Empleados **solo** el acceso de personal de **Recepción** o **Personal administrativo**. El acceso de **odontólogos**, **administradores de clínica**, **roles creados por vos**, cuentas de **plataforma** y la propia cuenta de quien desactiva solo se revoca **acá**, con **Revocar acceso**.
>
> Las revocaciones hechas desde Empleados figuran en la lista como **Revocado**. Para devolver el acceso, reinvitá a la persona.

<a id="roles-y-permisos"></a>

### Roles y permisos

En **Plataforma** → **Roles y permisos** creás roles (**Nuevo rol**) y cambiás los existentes (**Editar**), incluidos los de base.

![Roles y permisos: Nuevo rol (1) y Editar (2)](../img/plataforma-roles.jpg)

- Un rol vale para **todas las clínicas** y sus cambios rigen desde la **próxima acción** de cada persona que lo tiene.
- Si un permiso necesita otro, se marca solo.
- Los permisos de **Historia clínica** y de **Periodontograma** dan acceso a información médica: asignalos solo a quienes atienden.

Paso a paso: [sección 2.9](../MANUAL_USUARIO.md#p2-roles-editar).

### Personas (registro general)

En **Plataforma** → **Personas** registrás y editás personas del sistema. **No se eliminan.** **No son pacientes** y no te da acceso a datos clínicos. Detalle: [sección 2.8](../MANUAL_USUARIO.md#p2-persona-general).

## 6. Actualizaciones del sistema (soporte técnico)

Antes de poner en marcha una versión nueva, quien administra el servidor:

1. hace un **respaldo**;
2. aplica las **migraciones** con `npm run db:migrate -- --apply --database=<base> --confirm=<base>`;
3. comprueba con `npm run db:check`, que debe indicar 21/21, 18 permisos y roles con 14/10/7/0 permisos. Esas cantidades cambian si modificaste o creaste roles.

Si se arranca sin migrar, el servidor **no inicia** y muestra qué falta. Detalle: [Anexo para soporte técnico](../MANUAL_USUARIO.md#anexo-soporte).

## 7. Problemas frecuentes

| Situación | Qué hacer |
|---|---|
| «No tenés acceso activo a ninguna clínica» al abrir pantallas de una clínica | Es correcto: tu rol no ve datos de clínicas |
| La invitación venció | **Reenviar** |
| La persona no recibe el correo | Revisá que el correo esté bien escrito y que mire en spam. Reenviá. |
| Alguien con rol «Personal administrativo (futuro)» no ve nada | Ese rol no tiene módulos: si atiende el mostrador, necesita **Recepción** (ver la sección 4) |

# Registro de cambios del manual

## 2.8 — 15/12/2026

Sistema documentado: API `91a38d9` · web `f1d0e7b`.

**Cambiado**
- El rol sin pantallas se llama **Personal (reservado)**, igual que en la base. Antes figuraba como «Personal administrativo (futuro)».

## 2.7 — 15/12/2026

Sistema documentado: API `807d542` · web `f25adc4`.

**Cambiado**
- **Próximas incorporaciones** ya no aparece en el Inicio. Se quitó de la sección 1.5 y el anexo técnico explica cómo se configura.

**Capturas actualizadas (5):** Inicio de administración, odontología, recepción, plataforma y cuenta sin módulos.

## 2.6 — 15/12/2026

Sistema documentado: API `c3e666a` · web `e6533b6`.

**Nuevo**
- **6.8 Periodontograma:** gráfico de ambas arcadas, cómo leerlo, diferencias con el odontograma y documento A4 ilustrado.
- **1.5 El menú principal:** la barra superior muestra **Clínica: nombre** en todas las pantallas clínicas.
- Qué hacer si no aparece **Nueva evaluación**.

**Capturas**
- **Nueva (1):** primera hoja del documento. **Actualizadas (5):** periodontograma (4) e inicio del odontólogo.
- **Pendientes:** las demás conservan la barra o la marca anterior.

## 2.5 — 15/12/2026

Sistema documentado: API `c3e666a` · web `ae4b917`.

**Nuevo**
- **6.8 Periodontograma:** registro, historial, comparación e impresión, con su resumen en el manual del odontólogo.
- Menús **Odontograma** y **Periodontograma** en el grupo **Odontología**.
- Permisos de **Periodontograma**, independientes de los de historia clínica.

**Cambiado**
- Anexo: 21/21 migraciones y 18 permisos (14/10/7/0 por rol).

**Corregido**
- Después de guardar un paciente o una persona, el sistema podía mostrar el ingreso aunque la sesión seguía abierta y los datos **sí** se habían guardado. Conviene buscar registros duplicados.

**Capturas**
- **Nuevas (4):** historial, pieza, mapa y comparación. Muestran el menú nuevo; el resto conserva el menú anterior.

## 2.4 — 15/12/2026

Sistema documentado: API `2870a95` · web `f6678e8`.

**Nuevo**
- **2.9 Crear y modificar roles** (administrador de plataforma), con su resumen en el manual del rol.

**Cambiado**
- El manual pasa a ser de **gestión clínica general**. El odontograma y los tratamientos se presentan como módulo de odontología.
- **Agregar rol** reemplaza a los botones «+ Recepción», «+ Odontólogo/a» y «+ Administrador de clínica».
- Las personas **no se eliminan**: se quitó la opción del sistema y sus instrucciones.

**Corregido**
- Al invitar, ningún rol viene marcado de antemano. El manual decía que «Administrador de clínica» venía marcado.

**Capturas**
- **Nuevas (2):** lista de roles y edición de un rol.
- **Actualizadas con el logo nuevo (10):** ingreso, los cuatro inicios, clínicas, detalle de clínica, invitar, agregar rol y lista de personas. El resto conserva el logo anterior.

## 2.3 — 15/12/2026

Sistema documentado: API `8947f7b` · web `256ff79`.

**Nuevo**
- **2.8 Persona general:** disponible para el administrador de plataforma en todas las instalaciones. Alta, edición y eliminación.
- **Elegir departamento y ciudad**, común a Persona general y Pacientes, y qué es la ubicación histórica.
- **6.7:** procedimientos exclusivos de la clínica dentro de los planes y cambio de precio en borrador.
- Manuales por rol: Personas (plataforma), Procedimientos propios (clínica), origen y precio (odontólogo).

**Eliminado**
- Los avisos sobre cambios que no se guardaban con el catálogo de ciudades caído y sobre formularios sin mensaje de error. Corregido y comprobado.
- La nota de que los procedimientos exclusivos no podían usarse en planes.

**Corregido**
- Anexo: la comprobación de base indica 20/20 migraciones y 16 permisos (14/8/7/0 por rol).

**Capturas**
- **Nuevas (7):** Persona general (4), paciente con ciudad, validación de paciente y procedimiento propio en un plan. Muestran el logo anterior: conviene repetirlas cuando termine el rediseño.

## 2.2 — 12/12/2026

Sistema documentado: API `7cfdafa` · web `3803b3d`, con las correcciones N-01, N-02 y D-01..D-03, verificadas en la revisión independiente.

**Nuevo**
- **Invitar a una recepcionista:** desmarcar «Administrador de clínica», que viene marcada, y dejar solo Recepción. **«+ Recepción»** para miembros existentes. Con capturas nuevas.
- **Cuándo se puede revocar el acceso desde Empleados:**
  - solo cuentas cuyo único rol es Recepción o Personal administrativo;
  - nunca la propia, la de odontólogos, administradores ni plataforma.
- **Qué hacer si la cuenta tiene roles protegidos:** mantener el acceso y pedir la revocación a la plataforma. Con captura y una fila nueva en solución de problemas.
- **Anexo para soporte técnico:** cómo se aplican las migraciones antes del despliegue (`db:migrate`, `db:check`) y el bloqueo de arranque.
- **Manual del administrador de plataforma:** sección «Actualizaciones del sistema».
- **Glosario:** «Rol protegido».

**Eliminado**
- Los avisos temporales de la 2.1 sobre N-01 (revocar cuentas ajenas o la propia) y N-02 (Recepción no asignable desde la web), porque ambas correcciones se confirmaron.

**Capturas**
- **Nuevas (2):** agregar Recepción a un miembro; intento de revocar una cuenta protegida.
- **Actualizadas (2):** invitación con solo Recepción; diálogo de desactivar con el texto nuevo.


## 2.1 — 12/12/2026

Sistema documentado: API `5e024e2` · web `02639c7`, con la remediación H-01 a H-12 de la auditoría de identidad y empleados.

**Nuevo**
- **Rol Recepción:** qué puede y qué no puede hacer, con una tabla de permisos.
  - El **Manual de recepción** se reescribió para este rol, con capturas reales.
  - Ya no indica usar «Administrador de clínica».
- **Desactivar un empleado** con la decisión obligatoria **Revocar también su acceso** / **Mantener su acceso activo**.
  - Volver a activarlo no devuelve el acceso.
- **Vincular un empleado antiguo** («Sin persona vinculada») con su persona desde la edición.
- **Búsqueda de personas:** por un apellido, por nombre compuesto o sin tildes.
  - Mensajes «No se encontraron coincidencias» y «No se pudo comprobar…».
- **Confirmación** al desactivar pacientes y profesionales.
- **Ejemplo concreto** de una misma persona como paciente y empleada (sección 2.2).
- **Tabla de roles** con Recepción y «Personal administrativo (futuro)».
- **Nuevas filas** en preguntas frecuentes, solución de problemas, glosario y ayuda rápida.

**Avisos de esta versión (comportamiento real verificado, pendiente de corrección)**
- **Recepción por la interfaz:** la invitación con el rol Recepción no se envía desde la pantalla de la plataforma, y no aparece «+ Recepción» para miembros existentes. Por ahora se asigna por soporte.
- **«Revocar» desde Empleados:** también quita el acceso si la cuenta vinculada es de un odontólogo, de otro administrador o la propia. El manual indica usarlo solo con personal administrativo.
- **Rol «Personal administrativo (futuro)»:** la **×** para quitarlo responde con un error.

**Eliminado**
- Los avisos de la 2.0 que dejaron de ser ciertos:
  - «desactivar no quita el acceso»;
  - «desactivar con un solo clic»;
  - «empleados antiguos no se pueden vincular»;
  - «no existe rol de recepción»;
  - «la búsqueda necesita nombre y apellido».

**Capturas**
- **Nuevas (11):** recepción (inicio, pacientes, agenda, ficha sin permiso), búsqueda (una palabra, sin resultados), empleado antiguo (aviso y confirmación), desactivar empleado (con y sin cuenta) y confirmación de desactivar paciente.
- **Actualizadas (12):** pantallas cuyo texto o contenido cambió, como el buscador de personas, los roles y la invitación con Recepción. Se quitó `sin-permiso.jpg`, que mostraba el rol anterior.
- Todas con datos ficticios de «Clínica Demo Centro».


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

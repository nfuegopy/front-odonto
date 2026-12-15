# Manual del odontólogo

| | |
|---|---|
| **Versión del manual** | 2.8 · 15/12/2026 |
| **Versión del sistema** | API `91a38d9` · web `f1d0e7b` |
| **Manual completo** | [MANUAL_USUARIO.md](../MANUAL_USUARIO.md) |

Datos de ejemplo ficticios: paciente «Ana Benítez». Nunca practiques con datos reales.

## 1. Requisitos

- Una cuenta con el rol **Odontólogo/a** en la clínica.
- La cuenta **vinculada a tu ficha profesional**. Si ves *«Tu cuenta no está vinculada a una ficha profesional»*, pedíselo a la administración de la clínica.

De los roles de base, es el único que accede a la información clínica. Recepción y la administración de clínica **no** la ven.

![Inicio del odontólogo](../img/inicio-odontologo.jpg)

## 2. Tu agenda

Menú **Agenda**: ves **tus** turnos (*«Mi agenda: ves y gestionás solo los turnos de …»*).

![Mi agenda](../img/agenda-odontologo.jpg)

- **Atender:** abre la ficha clínica con una consulta nueva asociada al turno.
- **Ver consulta:** aparece si el turno ya tiene una consulta.
- **Confirmar**, **Reprogramar**, **Cancelar**, **Asistió** y **Ausente** funcionan como en la agenda general. Asistió y Ausente aparecen a la hora del turno.

## 3. Pacientes

**Pacientes:** buscás y editás datos administrativos. No podés registrar pacientes nuevos: lo hace recepción o la administración. Desde un paciente llegás a **Ficha clínica**, **Odontograma** y **Diagnósticos y tratamientos**.

## 4. Ficha clínica

![Ficha clínica](../img/ficha-clinica.jpg)

- **Antecedentes:** lápiz → condiciones, alergias, medicación → **Guardar antecedentes**. Los riesgos aparecen arriba como **Atención**.
- **Consulta:** **Atender** o **Nueva consulta** → **Motivo de consulta** → **Registrar consulta** (queda **En curso**).
- **Editar** mientras está en curso.
- **Completar** exige la evolución y después ya no se modifica.
- **Anular** pide un motivo.
- Solo quien registró la consulta puede cambiarla.

## 5. Odontograma

![Odontograma](../img/odontograma.jpg)

1. Tocá una **superficie** o el **número** de la pieza.
2. Elegí el **Hallazgo** → **Registrar hallazgo**.
3. **Corregir** (con motivo) si te equivocaste: queda tachado en el historial, nunca se borra.
4. **Diagnosticar** desde el hallazgo.

Numeración **FDI**, vista frente al paciente. Dentición **Permanente**, **Temporal** o **Mixta**.

## 6. Diagnósticos, tratamientos y presupuesto

![Plan y presupuesto](../img/tratamientos.jpg)

1. **Nuevo plan** → **Crear plan** (Borrador).
2. **Procedimiento** → del catálogo (**Global** o **Propio** de la clínica), con pieza y superficie si las pide. En borrador, el lápiz junto al precio lo modifica solo en ese plan. Después, **Proponer**.
3. Registrá **Aceptado** o **Rechazado**.
4. Para cada procedimiento: **Programar**, **Iniciar**, **Marcar realizado** o **Cancelar**.
5. **Descuento** con motivo. **Total (PYG)** en guaraníes. Es un **presupuesto clínico, no una factura**.

Al marcar un procedimiento como realizado:

- el odontograma se actualiza;
- el diagnóstico pasa a **Resuelto**.

Detalle: [Parte 6](../MANUAL_USUARIO.md#parte-6).

## 7. Periodontograma

![Registro de una pieza](../img/periodontograma-pieza.jpg)

1. Menú **Periodontograma** → paciente → **Nueva evaluación** → **Crear borrador**.
2. Tocá una pieza o un sitio en el gráfico y completá: sondaje, recesión, sangrado, placa y supuración. **Enter** pasa al sitio siguiente.
3. **Guardar borrador** todas las veces que necesites. **Finalizar** al terminar: después no se modifica.
4. Para comparar, marcá dos evaluaciones en la lista → **Comparar**.
5. **Imprimir / PDF** genera el documento A4 con el gráfico.

![Gráfico de ambas arcadas](../img/periodontograma-mapa.jpg)

Vacío es **no registrado**; 0 y **No** son datos. Es independiente del odontograma. Detalle: [sección 6.8](../MANUAL_USUARIO.md#p6-perio).

## 8. Privacidad

- Solo los odontólogos de **esa** clínica ven la información clínica.
- Cada lectura y cada cambio clínico queda **registrado** (quién y cuándo, sin el contenido).
- Cerrá sesión en equipos compartidos.

## 9. Problemas frecuentes

| Mensaje | Qué hacer |
|---|---|
| «Tu cuenta no está vinculada a una ficha profesional» | Pedí la vinculación a la administración |
| «Solo el profesional que registró el hallazgo puede corregirlo» | Pedí la corrección a su autor |
| «Solo el profesional responsable del plan puede modificarlo» | El plan es de otro profesional |
| «La asistencia se registra cuando llega la hora del turno.» | Esperá a la hora del turno |
| «Ya tenés una evaluación en borrador para este paciente…» | Usá **Continuar borrador** |
| «La evaluación se modificó en otra pantalla…» | No se guardó. Anotá lo escrito, recargá y volvé a cargarlo |
| No aparece **Nueva evaluación** | Vinculá tu cuenta a tu ficha en **Profesionales** |
| No aparece **Atender** | El turno es de otro profesional o ya tiene consulta (**Ver consulta**) |

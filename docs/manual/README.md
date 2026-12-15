# Manual de usuario: archivos y mantenimiento

| Archivo | Contenido |
|---|---|
| `MANUAL_USUARIO.md` | Manual completo (fuente principal) |
| `roles/*.md` | Versiones reducidas por rol: plataforma, administración de clínica, odontólogo, recepción |
| `img/` | Capturas con **datos ficticios** del entorno `odonto-lab` |
| `CHANGELOG.md` | Cambios por versión |
| `construir-pdf.mjs` | Genera los PDF en `pdf/` (excluida de Git) |

## Generar los PDF

Desde `sistema-odontologico/frontend`:

```bash
node docs/manual/construir-pdf.mjs            # → docs/manual/pdf/
node docs/manual/construir-pdf.mjs <carpeta>  # → otra carpeta
```

- Requiere Google Chrome. Para otra ruta, usar la variable `CHROME`. No instala dependencias.
- `CONSERVAR_HTML=1` deja el HTML intermedio, que sirve para revisar el diseño.

## Al cambiar el sistema

1. **Texto:** actualizar el texto de `MANUAL_USUARIO.md` y, si corresponde, el de los manuales por rol. Usar los nombres **exactos** de botones y menús.
2. **Encabezados:** actualizar la versión y la fecha en el encabezado de cada archivo y en `construir-pdf.mjs` (`VERSION`, `FECHA`, `SISTEMA`).
3. **Registro de cambios:** anotar el cambio en `CHANGELOG.md`.
4. **PDF:** regenerarlos.

## Capturas

- **Origen:** se tomaron del laboratorio Docker `odonto-lab` (`http://127.0.0.1:18100`) con la clínica sintética **«Clínica Demo Centro»** y cuentas `@odonto-lab.invalid`.
- **Datos:** **nunca** capturar datos reales. Tampoco correos o documentos de personas reales, ni pantallas con contraseñas.
- **Herramienta:** la captura automática (Chrome headless, con anotaciones numeradas) está en `.ai-local/scripts/auditoria-capturas.mjs`, fuera de Git porque usa credenciales de prueba locales.
- **Sin el script:**
  1. Ventana de 1366 × 820, modo claro.
  2. Guardar en JPG.
  3. Marcar con un contorno naranja y un número solo el elemento que se explica, sin tapar información.
- **Pendientes:**
  - celular (360 px);
  - modo oscuro;
  - activación de la cuenta desde el correo;
  - revocar el acceso en Plataforma;
  - las que todavía muestran el logo anterior (todas salvo ingreso, inicios, Plataforma y lista de Personas).

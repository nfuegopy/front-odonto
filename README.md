# Frontend Odontológico — entrega aceptada OD-007

Repositorio independiente: https://github.com/nfuegopy/front-odonto; rama a1.

Primer commit limitado al controlador de login y AuthenticationTest aceptados en OD-007-R2, configuración/dependencias de referencia y evidencia de aceptación. No es una aplicación Laravel completa instalable desde este commit: el resto del scaffolding local aún no aceptado para publicación queda sin rastrear. No interpretar archivos de dependencia como certificación de módulos no incluidos.

OD-007 fue validado en la copia local completa: 15 pruebas/313 aserciones sin fallos ni warnings con SQLite en memoria y API simulada. Ese resultado histórico no implica que una copia del commit parcial pueda ejecutar la suite sin el scaffolding pendiente. Evidencia y hashes en docs/VALIDACION_OD_007_R2.md.

La restricción Administrador corresponde al contrato aceptado de OD-007; registro verificado y membresías multirrol se adaptarán por tickets posteriores OD-006, sin simular que ya existen. No datos de pacientes ni correo real, migraciones nuevas o despliegues. Sin env, credenciales, dumps, handoffs, vendor/node_modules o logs versionados.

Los informes conservan límites y restricciones históricas de su validación; el propietario posteriormente autorizó commits/push de lotes aceptados, sin despliegues. El repositorio IVA original nunca es remoto de este proyecto.

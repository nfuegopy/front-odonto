/**
 * Quita ciudad y departamento del envío cuando la persona no cambió su ubicación: la API
 * conserva la ciudad guardada. Así se pueden editar otros datos aunque el catálogo de
 * ciudades no haya cargado. Cambiar, quitar o dejar incompleta la ubicación sí se envía.
 */
export function sinUbicacionIntacta(datos, ciudadGuardada = null) {
    const id = (v) => (v === "" || v == null ? null : Number(v));
    const { ciudad_id, departamento_id, ...resto } = datos;
    const ciudad = id(ciudad_id);
    const departamento = id(departamento_id);
    const intacta = ciudad === id(ciudadGuardada) && (ciudad !== null || departamento === null);
    return intacta ? resto : { ...resto, ciudad_id: ciudad, departamento_id: departamento };
}

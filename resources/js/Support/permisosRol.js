// Selección de permisos de un rol respetando sus dependencias (`requires`, informado por
// la API). Es una ayuda de pantalla: la API vuelve a validar al guardar.

const GRUPOS = [
    { titulo: "Pacientes", prefijos: ["clinic.patients."] },
    { titulo: "Historia clínica", prefijos: ["clinic.records."] },
    { titulo: "Periodontograma", prefijos: ["clinic.periodontogram."] },
    { titulo: "Agenda", prefijos: ["clinic.appointments.", "clinic.settings."] },
    { titulo: "Profesionales", prefijos: ["clinic.professionals."] },
    { titulo: "Procedimientos", prefijos: ["clinic.catalog."] },
    { titulo: "Equipo", prefijos: ["clinic.members."] },
];

/** Agrupa los permisos para mostrarlos; los que no encajan van a "Otros". */
export function agruparPermisos(permisos) {
    const usados = new Set();
    const grupos = GRUPOS.map((g) => {
        const items = permisos.filter((p) => g.prefijos.some((x) => p.code.startsWith(x)));
        items.forEach((p) => usados.add(p.code));
        return { titulo: g.titulo, permisos: items };
    });
    grupos.push({ titulo: "Otros", permisos: permisos.filter((p) => !usados.has(p.code)) });
    return grupos.filter((g) => g.permisos.length);
}

/** Marcar suma lo que el permiso necesita; desmarcar quita lo que dependía de él. */
export function alternarPermiso(seleccion, code, permisos) {
    const requiere = new Map(permisos.map((p) => [p.code, p.requires ?? []]));
    const actual = new Set(seleccion);
    const sumar = (c) => {
        if (actual.has(c)) return;
        actual.add(c);
        (requiere.get(c) ?? []).forEach(sumar);
    };
    const quitar = (c) => {
        if (!actual.delete(c)) return;
        for (const [otro, deps] of requiere) if (deps.includes(c)) quitar(otro);
    };
    if (actual.has(code)) quitar(code);
    else sumar(code);
    return permisos.map((p) => p.code).filter((c) => actual.has(c));
}

export const daAccesoClinico = (codes) => codes.some((c) => /^clinic\.(records|periodontogram)\./.test(c));

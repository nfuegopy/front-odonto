// V5/V6 — Lógica pura del odontograma y del presupuesto (sin Vue: se prueba con node --test).

/** Cuadrantes FDI en orden de visualización (vista del profesional, frente al paciente). */
const PERM = {
    upper: [[18, 17, 16, 15, 14, 13, 12, 11], [21, 22, 23, 24, 25, 26, 27, 28]],
    lower: [[48, 47, 46, 45, 44, 43, 42, 41], [31, 32, 33, 34, 35, 36, 37, 38]],
};
const PRIM = {
    upper: [[55, 54, 53, 52, 51], [61, 62, 63, 64, 65]],
    lower: [[85, 84, 83, 82, 81], [71, 72, 73, 74, 75]],
};

export const SUPERFICIES = [
    { value: "O", label: "Oclusal / incisal" },
    { value: "M", label: "Mesial" },
    { value: "D", label: "Distal" },
    { value: "V", label: "Vestibular" },
    { value: "L", label: "Lingual / palatino" },
];
export const superficieLabel = (s) => SUPERFICIES.find((x) => x.value === s)?.label ?? s ?? "";

export const DENTICIONES = [
    { value: "permanente", label: "Permanente (32)" },
    { value: "temporal", label: "Temporal (20)" },
    { value: "mixta", label: "Mixta" },
];

export const ESTADO_REGISTRO = {
    active: { label: "Vigente", severity: "success" },
    superseded: { label: "Reemplazado", severity: "secondary" },
    corrected: { label: "Corregido", severity: "warn" },
};

export const isPermanent = (p) => {
    const q = Math.floor(p / 10);
    const n = p % 10;
    return q >= 1 && q <= 4 && n >= 1 && n <= 8;
};
export const isPrimary = (p) => {
    const q = Math.floor(p / 10);
    const n = p % 10;
    return q >= 5 && q <= 8 && n >= 1 && n <= 5;
};
export const toothInDentition = (p, d) => (d === "permanente" ? isPermanent(p) : d === "temporal" ? isPrimary(p) : isPermanent(p) || isPrimary(p));

/**
 * Filas a dibujar según la dentición. Cada fila: { arch: 'upper'|'lower', primary, left, right }.
 * Mixta: temporales entre las dos arcadas permanentes (como en la boca).
 */
export function rowsFor(denticion) {
    const row = (arch, src, primary) => ({ arch, primary, left: src[arch][0], right: src[arch][1] });
    if (denticion === "temporal") return [row("upper", PRIM, true), row("lower", PRIM, true)];
    if (denticion === "mixta")
        return [row("upper", PERM, false), row("upper", PRIM, true), row("lower", PRIM, true), row("lower", PERM, false)];
    return [row("upper", PERM, false), row("lower", PERM, false)];
}

/**
 * Posición de cada superficie en el dibujo de 5 zonas.
 * Arcada superior: vestibular arriba; inferior: vestibular abajo. Mesial hacia la línea
 * media: cuadrantes derechos del paciente (1, 4, 5, 8) se ven a la izquierda → mesial a
 * la derecha; los izquierdos (2, 3, 6, 7) → mesial a la izquierda.
 */
export function surfaceLayout(pieza) {
    const q = Math.floor(pieza / 10);
    const upper = [1, 2, 5, 6].includes(q);
    const patientRight = [1, 4, 5, 8].includes(q);
    return {
        top: upper ? "V" : "L",
        bottom: upper ? "L" : "V",
        left: patientRight ? "D" : "M",
        right: patientRight ? "M" : "D",
        center: "O",
    };
}

/** Estado actual por pieza a partir de los registros vigentes. */
export function toothState(registros, pieza) {
    const act = registros.filter((r) => r.pieza === pieza && r.estado === "active" && r.finding);
    const surfaces = {};
    // El registro más reciente de cada superficie define su color (vienen del más nuevo al más viejo).
    for (const r of act) if (r.superficie && !surfaces[r.superficie]) surfaces[r.superficie] = r.finding;
    const whole = act.filter((r) => !r.superficie).map((r) => r.finding);
    return { surfaces, whole, absent: whole.some((f) => f.is_absence), count: act.length };
}

/** Texto accesible de una pieza: "Pieza 36: Caries (oclusal / incisal); Corona". */
export function toothSummary(registros, pieza) {
    const act = registros.filter((r) => r.pieza === pieza && r.estado === "active" && r.finding);
    if (!act.length) return `Pieza ${pieza}: sin hallazgos`;
    return `Pieza ${pieza}: ` + act.map((r) => (r.superficie ? `${r.finding.name} (${superficieLabel(r.superficie).toLowerCase()})` : r.finding.name)).join("; ");
}

/** Hallazgos aplicables a la selección (pieza completa o una superficie). */
export function findingsFor(catalogo, superficie) {
    return catalogo.filter((t) => (superficie ? t.applies_to !== "tooth" : t.applies_to !== "surface"));
}

/** Historial de una pieza, más reciente primero. */
export const toothHistory = (registros, pieza) => registros.filter((r) => r.pieza === pieza);

// ------------------------------------------------------------------ tratamientos (V6)
export const PLAN_STATUS = {
    draft: { label: "Borrador", severity: "secondary" },
    proposed: { label: "Propuesto", severity: "info" },
    accepted: { label: "Aceptado", severity: "success" },
    rejected: { label: "Rechazado", severity: "danger" },
    in_progress: { label: "En curso", severity: "warn" },
    completed: { label: "Completado", severity: "success" },
    cancelled: { label: "Cancelado", severity: "secondary" },
};
export const ITEM_STATUS = {
    pending: { label: "Pendiente", severity: "secondary" },
    scheduled: { label: "Programado", severity: "info" },
    in_progress: { label: "En curso", severity: "warn" },
    done: { label: "Realizado", severity: "success" },
    cancelled: { label: "Cancelado", severity: "secondary" },
};
export const DIAG_STATUS = {
    active: { label: "Activo", severity: "warn" },
    resolved: { label: "Resuelto", severity: "success" },
    voided: { label: "Anulado", severity: "secondary" },
};
export const VERSION_EVENTO = {
    proposed: "Propuesto",
    accepted: "Aceptado",
    rejected: "Rechazado",
    modified: "Modificado",
    cancelled: "Cancelado",
    completed: "Completado",
};
export const REQUIERE = { none: "General", tooth: "Por pieza", surface: "Por superficie" };

/** Guaraníes sin decimales: "₲ 1.250.000". */
export function guaranies(n) {
    const v = Math.round(Number(n) || 0);
    return "₲ " + v.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

/** Un plan aceptado o en curso solo cambia con motivo (lo exige la API; la UI lo pide). */
export const requiereMotivo = (plan) => plan?.status === "accepted" || plan?.status === "in_progress";
export const editable = (plan) => ["draft", "proposed", "accepted", "in_progress"].includes(plan?.status);

/** Vista previa del subtotal de un procedimiento nuevo (la API recalcula y manda). */
export const subtotalItem = (precio, cantidad) => Math.max(0, Math.round(Number(precio) || 0)) * Math.max(1, Math.round(Number(cantidad) || 1));

/** Lugar del procedimiento en la boca: "36 · Oclusal / incisal", "Pieza 48" o "General". */
export function ubicacion(item) {
    if (!item?.pieza) return "General";
    return item.superficie ? `${item.pieza} · ${superficieLabel(item.superficie)}` : `Pieza ${item.pieza}`;
}

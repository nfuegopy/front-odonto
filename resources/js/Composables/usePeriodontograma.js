// Periodontograma — lógica de pantalla sin dependencias (probada en tests/js).
// null = no registrado. 0 y "No" son datos: nunca se reemplazan entre sí.
// La API repite todas las reglas y es la autoridad.

export const ARCADAS = [
    { titulo: "Arcada superior", lingual: "Palatino", piezas: [18, 17, 16, 15, 14, 13, 12, 11, 21, 22, 23, 24, 25, 26, 27, 28] },
    { titulo: "Arcada inferior", lingual: "Lingual", piezas: [48, 47, 46, 45, 44, 43, 42, 41, 31, 32, 33, 34, 35, 36, 37, 38] },
];
export const PIEZAS = ARCADAS.flatMap((a) => a.piezas);
export const ESTADOS_PIEZA = [
    { value: "presente", label: "Presente" },
    { value: "ausente", label: "Ausente" },
    { value: "implante", label: "Implante" },
];
export const ESTADO_EVALUACION = {
    draft: { label: "Borrador", severity: "warn" },
    final: { label: "Finalizada", severity: "success" },
    voided: { label: "Anulada", severity: "secondary" },
};
export const HALLAZGOS = [
    { campo: "sangrado", label: "Sangrado" },
    { campo: "placa", label: "Placa" },
    { campo: "supuracion", label: "Supuración" },
];
export const FURCAS = { furca_v: "Vestibular", furca_l: "Lingual", furca_m: "Mesial", furca_d: "Distal" };
const SITIOS = ["MV", "V", "DV", "ML", "L", "DL"];

export const esSuperior = (pieza) => pieza < 30;
/** Piezas a la izquierda de la pantalla (derecha del paciente): lo distal queda a la izquierda. */
const distalPrimero = (pieza) => [1, 4].includes(Math.floor(pieza / 10));
export const sitiosDe = (pieza, cara) => {
    const s = cara === "V" ? ["MV", "V", "DV"] : ["ML", "L", "DL"];
    return distalPrimero(pieza) ? s.reverse() : s;
};
export const sitioLabel = (sitio, pieza) => {
    const cara = sitio.endsWith("V") ? "vestibular" : esSuperior(pieza) ? "palatino" : "lingual";
    const prefijo = sitio.length > 1 ? { M: "Mesio", D: "Disto" }[sitio[0]] : "";
    return prefijo ? prefijo + cara : cara[0].toUpperCase() + cara.slice(1);
};

export const furcasDe = (pieza) => {
    const n = pieza % 10;
    if (n >= 6) return esSuperior(pieza) ? ["furca_v", "furca_m", "furca_d"] : ["furca_v", "furca_l"];
    return n === 4 && esSuperior(pieza) ? ["furca_m", "furca_d"] : [];
};

/** Entero escrito por el usuario o null. "" no es 0. */
export const entero = (v) => {
    if (v === null || v === undefined || String(v).trim() === "") return null;
    const n = Number(v);
    return Number.isInteger(n) ? n : NaN;
};
export const nic = (estado, sondaje, recesion) => {
    const [s, r] = [entero(sondaje), entero(recesion)];
    return estado !== "presente" || s === null || r === null || Number.isNaN(s + r) ? null : s + r;
};
export const siguienteTri = (v) => (v === null || v === undefined ? true : v ? false : null);
export const triLabel = (v) => (v === null || v === undefined ? "—" : v ? "Sí" : "No");

const sitioVacio = () => ({ sondaje: null, recesion: null, sangrado: null, placa: null, supuracion: null });
const piezaVacia = () => ({
    estado: "presente", movilidad: null, furca_v: null, furca_l: null, furca_m: null, furca_d: null, nota: "",
    sitios: Object.fromEntries(SITIOS.map((s) => [s, sitioVacio()])),
});

/** Respuesta de la API → objeto editable con las 32 piezas. */
export const aFormulario = (piezas = []) => {
    const form = Object.fromEntries(PIEZAS.map((p) => [p, piezaVacia()]));
    for (const { pieza, sitios, nota, estado, movilidad, furca_v, furca_l, furca_m, furca_d } of piezas) {
        Object.assign(form[pieza], { estado, movilidad, furca_v, furca_l, furca_m, furca_d, nota: nota ?? "" });
        for (const { sitio, sondaje, recesion, sangrado, placa, supuracion } of sitios) form[pieza].sitios[sitio] = { sondaje, recesion, sangrado, placa, supuracion };
    }
    return form;
};

const conDato = (s) => Object.values(s).some((v) => v !== null && v !== "" && v !== undefined);
export const tieneMediciones = (p) => p.movilidad !== null || Object.keys(FURCAS).some((f) => p[f] !== null) || Object.values(p.sitios).some(conDato);

/** Solo viaja lo registrado: una pieza sin datos no se envía. */
export const aPiezas = (form) =>
    PIEZAS.flatMap((n) => {
        const p = form[n];
        const nota = p.nota?.trim() || null;
        if (p.estado === "presente" && !nota && !tieneMediciones(p)) return [];
        const { estado, movilidad, furca_v, furca_l, furca_m, furca_d } = p;
        const sitios = SITIOS.filter((s) => conDato(p.sitios[s])).map((sitio) => {
            const s = p.sitios[sitio];
            return { ...s, sitio, sondaje: entero(s.sondaje), recesion: entero(s.recesion) };
        });
        return [{ pieza: n, estado, movilidad, furca_v, furca_l, furca_m, furca_d, nota, sitios }];
    });

/** Cambiar a ausente o implante descarta lo que esa condición no admite. */
export const cambiarEstado = (p, estado) => {
    const base = piezaVacia();
    p.estado = estado;
    if (estado !== "presente") for (const k of ["movilidad", ...Object.keys(FURCAS)]) p[k] = null;
    if (estado === "ausente") p.sitios = base.sitios;
};
export const pierdeDatos = (p, estado) =>
    estado === "ausente" ? tieneMediciones(p) : estado === "implante" && (p.movilidad !== null || Object.keys(FURCAS).some((f) => p[f] !== null));

/** Primer problema por pieza, en español; null si se puede guardar. */
export const errorDePieza = (n, p) => {
    for (const sitio of SITIOS) {
        const s = p.sitios[sitio];
        const [prof, rec] = [entero(s.sondaje), entero(s.recesion)];
        const donde = `Pieza ${n}, ${sitioLabel(sitio, n).toLowerCase()}`;
        if (prof !== null && !(prof >= 0 && prof <= 20)) return `${donde}: el sondaje debe ser un número entero de 0 a 20 mm.`;
        if (rec !== null && !(rec >= -10 && rec <= 20)) return `${donde}: la recesión debe ser un número entero de -10 a 20 mm.`;
        if (nic(p.estado, prof, rec) < 0) return `${donde}: la recesión negativa no puede superar la profundidad de sondaje.`;
    }
    return null;
};
export const primerError = (form) => {
    for (const n of PIEZAS) {
        const mensaje = errorDePieza(n, form[n]);
        if (mensaje) return { pieza: n, mensaje };
    }
    return null;
};

const diferencia = (a, b) => (a === null || b === null ? null : b - a);

/**
 * Sitio por sitio entre dos evaluaciones. La diferencia existe solo si ambas tienen el
 * dato; no se interpreta como mejoría ni como empeoramiento.
 */
export const comparar = (anterior, posterior) => {
    const [a, b] = [aFormulario(anterior), aFormulario(posterior)];
    // Una pieza que no figura en la evaluación es "no registrada", no "presente".
    const estado = (piezas, n) => piezas.find((p) => p.pieza === n)?.estado ?? null;
    return PIEZAS.flatMap((n) => {
        const sitios = [...sitiosDe(n, "V"), ...sitiosDe(n, "L")].flatMap((sitio) => {
            const [x, y] = [a[n].sitios[sitio], b[n].sitios[sitio]];
            if (!conDato(x) && !conDato(y)) return [];
            const [nx, ny] = [nic(a[n].estado, x.sondaje, x.recesion), nic(b[n].estado, y.sondaje, y.recesion)];
            return [{ sitio, a: { ...x, nic: nx }, b: { ...y, nic: ny }, dSondaje: diferencia(x.sondaje, y.sondaje), dNic: diferencia(nx, ny) }];
        });
        const pieza = ["estado", "movilidad", ...furcasDe(n)].map((k) => (k === "estado" ? { campo: k, a: estado(anterior, n), b: estado(posterior, n) } : { campo: k, a: a[n][k], b: b[n][k] }))
            .filter((c) => (c.campo === "estado" ? (c.a ?? "presente") !== (c.b ?? "presente") : c.a !== null || c.b !== null));
        return sitios.length || pieza.length ? [{ pieza: n, cambios: pieza, sitios }] : [];
    });
};

/** "3 de 12 (25%)" sobre sitios registrados; sin registros no hay porcentaje. */
export const proporcion = (r) => (r?.registrados ? `${r.con} de ${r.registrados} (${Math.round((r.con * 100) / r.registrados)}%)` : "No registrado");
export const fechaHora = (f) => (f ? `${f.fecha.split("-").reverse().join("/")} ${f.hora}` : "");

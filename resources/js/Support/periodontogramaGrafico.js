// Geometría del gráfico periodontal. Sin dependencias: probada en tests/js.
// Distancias desde el límite amelocementario (LAC): positivo hacia apical, negativo hacia la corona.
import { entero, esSuperior, sitiosDe } from "../Composables/usePeriodontograma.js";

export const MM = 4; // unidades del dibujo por milímetro
export const ANCHO = 48; // por pieza: tres sitios de 16
export const CARA = 142; // alto de una cara
export const CENTRO = 34; // franja del número de pieza
export const ALTO = CARA * 2 + CENTRO;
export const ETIQUETAS = 62;
export const MAX_MM = 15;
export const MIN_MM = -7;
/** Distancia de cada fila al borde exterior de la cara. */
export const FILA = { sondaje: 7, recesion: 20, sangrado: 31, placa: 39, supuracion: 47, lac: 114 };

/** La cara vestibular va hacia afuera: arriba en la arcada superior y abajo en la inferior. */
export const carasDe = (pieza) => (esSuperior(pieza) ? ["V", "L"] : ["L", "V"]);
/** Desplazamiento desde el borde exterior → coordenada vertical. Las coronas miran al centro. */
export const y = (arriba, desplazamiento) => (arriba ? desplazamiento : ALTO - desplazamiento);
const limitar = (mm) => Math.min(MAX_MM, Math.max(MIN_MM, mm));
export const yMm = (arriba, mm) => y(arriba, FILA.lac - limitar(mm) * MM);

const medida = (v) => {
    const n = entero(v);
    return Number.isNaN(n) ? null : n;
};

/**
 * Qué se puede dibujar de un sitio. Sin recesión no se conoce la posición del margen: el
 * sondaje se representa desde el LAC solo como referencia (`estimado`) y se dibuja distinto.
 * Nunca se supone una recesión de 0.
 */
export const marcas = (sitio) => {
    const [sondaje, recesion] = [medida(sitio.sondaje), medida(sitio.recesion)];
    const fondo = sondaje === null ? null : (recesion ?? 0) + sondaje;
    return { sondaje, recesion, fondo, estimado: sondaje !== null && recesion === null, excede: fondo !== null && fondo > MAX_MM };
};

/** Tramos del margen gingival: solo une sitios contiguos que tienen el dato. */
export const tramosMargen = (pieza, datos, cara) => {
    const tramos = [[]];
    sitiosDe(pieza, cara).forEach((s, i) => {
        const { recesion } = marcas(datos.sitios[s]);
        if (recesion === null) tramos.push([]);
        else tramos.at(-1).push({ i, mm: recesion });
    });
    return tramos.filter((t) => t.length);
};

const tipo = (pieza) => ["incisivo", "incisivo", "canino", "premolar", "premolar", "molar", "molar", "molar"][(pieza % 10) - 1];
const MITAD = { molar: 21, premolar: 17, canino: 16, incisivo: 15 };
const RAIZ = { molar: 48, premolar: 50, canino: 57, incisivo: 48 };
const TRONCO = 15;

/**
 * Silueta esquemática (no es la anatomía del paciente). Origen en el centro del LAC;
 * y positiva hacia apical. `atras` son raíces que se ven por detrás.
 */
export const silueta = (pieza, cara) => {
    const t = tipo(pieza);
    const w = pieza === 11 || pieza === 21 ? 18 : MITAD[t];
    const [k, r, b] = [w * 0.82, RAIZ[t], w * 0.92];
    const borde = {
        incisivo: `Q0,-24 ${b},-22`,
        canino: `L0,-27 L${b},-19`,
        premolar: `Q${-w * 0.5},-24 0,-26 Q${w * 0.5},-24 ${b},-21`,
        molar: `Q${-w * 0.45},-27 0,-21 Q${w * 0.45},-27 ${b},-21`,
    }[t];
    const alto = { incisivo: 22, canino: 19, premolar: 21, molar: 21 }[t];
    const corona = `M${-k},0 C${-w},-6 ${-w},-13 ${-b},${-alto} ${borde} C${w},-13 ${w},-6 ${k},0 Z`;
    const una = (a, largo) => `M${-a},0 C${-a * 0.9},${largo * 0.5} ${-a * 0.4},${largo * 0.95} 0,${largo} C${a * 0.4},${largo * 0.95} ${a * 0.9},${largo * 0.5} ${a},0 Z`;
    if (t !== "molar") return { corona, raiz: una(k, r), atras: null };
    const dos =
        `M${-k},0 C${-k},${TRONCO * 1.6} ${-k * 1.05},${r * 0.8} ${-k * 0.6},${r} C${-k * 0.3},${r * 0.85} ${-k * 0.2},${TRONCO * 1.5} 0,${TRONCO}` +
        ` C${k * 0.2},${TRONCO * 1.5} ${k * 0.3},${r * 0.85} ${k * 0.6},${r} C${k * 1.05},${r * 0.8} ${k},${TRONCO * 1.6} ${k},0 Z`;
    if (!esSuperior(pieza)) return { corona, raiz: dos, atras: null };
    return cara === "V" ? { corona, raiz: dos, atras: una(k * 0.55, r + 5) } : { corona, raiz: una(k * 0.72, r + 5), atras: dos };
};

/** Entradas de furcación que se ven en cada cara. Las mesiales y distales superiores, por palatino. */
export const furcasVisibles = (pieza, cara) => {
    const n = pieza % 10;
    if (n >= 6 && cara === "V") return [{ campo: "furca_v", x: 0 }];
    if (n >= 6 && !esSuperior(pieza)) return [{ campo: "furca_l", x: 0 }];
    if (cara === "V" || !esSuperior(pieza) || (n < 6 && n !== 4)) return [];
    const campo = { ML: "furca_m", DL: "furca_d" };
    return sitiosDe(pieza, "L").flatMap((s, i) => (campo[s] ? [{ campo: campo[s], x: (i - 1) * 14 }] : []));
};

/** Descripción para lectores de pantalla: solo lo registrado, sin interpretarlo. */
export const describir = (pieza, datos) => {
    if (datos.estado === "ausente") return `Pieza ${pieza}, ausente`;
    const sitios = Object.values(datos.sitios);
    const n = sitios.filter((s) => medida(s.sondaje) !== null).length;
    const hallazgos = [["sangrado", "sangrado"], ["placa", "placa"], ["supuracion", "supuración"]]
        .map(([c, t]) => [sitios.filter((s) => s[c] === true).length, t])
        .filter(([c]) => c)
        .map(([c, t]) => `${t} en ${c}`);
    const base = `Pieza ${pieza}${datos.estado === "implante" ? ", implante" : ""}`;
    return [base, n ? `sondaje en ${n} de 6 sitios` : "sondaje no registrado", ...hallazgos].join(", ");
};

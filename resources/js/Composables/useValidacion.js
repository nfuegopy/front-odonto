// Validaciones de formulario en el navegador: PRIMERA CAPA de experiencia de usuario.
// No reemplazan las validaciones de Laravel ni de la API (que siguen siendo la autoridad).
// Funciones puras: devuelven un mensaje de error en español o null. Probadas con node --test.

/** Nombre o apellido de persona: letras Unicode, espacios internos, apóstrofes y guiones. */
export const NOMBRE_PERSONA = /^\p{L}(?:[\p{L}\p{M}\s'’-]*[\p{L}\p{M}])?$/u;

const vacio = (v) => v === null || v === undefined || String(v).trim() === "";

export function nombrePersona(valor, { requerido = true, max = 100, campo = "el nombre" } = {}) {
    if (vacio(valor)) return requerido ? `Completá ${campo}.` : null;
    const v = String(valor).trim();
    if (v.length > max) return `Máximo ${max} caracteres.`;
    if (!NOMBRE_PERSONA.test(v)) return "Solo letras, espacios, apóstrofes y guiones.";
    return null;
}

/** AAAA-MM-DD que existe en el calendario (sin 31 de febrero ni 29 en años no bisiestos). */
export function esFechaReal(valor) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(valor ?? "");
    if (!m) return false;
    const [y, mo, d] = [Number(m[1]), Number(m[2]), Number(m[3])];
    if (mo < 1 || mo > 12 || d < 1) return false;
    const dias = [31, (y % 4 === 0 && y % 100 !== 0) || y % 400 === 0 ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    return d <= dias[mo - 1];
}

/**
 * Hoy en Paraguay como AAAA-MM-DD. Prioriza la fecha que envía el servidor (PHP, prop `hoy`);
 * si falta, usa UTC−3 fijo (Paraguay no tiene horario de verano desde 2024). No usa la zona
 * horaria del navegador ni Intl (ICU puede tener reglas desactualizadas para Asunción).
 */
export function hoyParaguay(hoyServidor, ahora = new Date()) {
    if (esFechaReal(hoyServidor)) return hoyServidor;
    return new Date(ahora.getTime() - 3 * 3600 * 1000).toISOString().slice(0, 10);
}

export function fechaNacimiento(valor, hoy, { requerido = false } = {}) {
    if (vacio(valor)) return requerido ? "Completá la fecha de nacimiento." : null;
    if (!esFechaReal(valor)) return "La fecha no es válida.";
    if (valor > hoy) return "La fecha de nacimiento no puede ser posterior a hoy.";
    return null;
}

/** Edad cumplida al día `hoy` (AAAA-MM-DD), considerando mes y día. */
export function edadAl(fecha, hoy) {
    if (!esFechaReal(fecha) || !esFechaReal(hoy)) return null;
    const [y, m, d] = fecha.split("-").map(Number);
    const [hy, hm, hd] = hoy.split("-").map(Number);
    let e = hy - y;
    if (hm < m || (hm === m && hd < d)) e--;
    return e < 0 ? null : e;
}

/** Teléfono: dígitos, +, paréntesis, espacios y guiones (6 a 30), con al menos 6 dígitos. Se guarda como texto. */
export function telefono(valor) {
    if (vacio(valor)) return null;
    const v = String(valor).trim();
    if (!/^[0-9+()\s-]{6,30}$/.test(v) || (v.match(/\d/g) ?? []).length < 6) return "Ingresá un teléfono válido (ej.: 0981 123456 o +595 981 123456).";
    return null;
}

export function email(valor, { requerido = false } = {}) {
    if (vacio(valor)) return requerido ? "Completá el correo." : null;
    const v = String(valor).trim();
    if (v.length > 255 || !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return "Ingresá un correo válido.";
    return null;
}

/**
 * Documento: 3 a 60 letras, números, puntos, espacios o guiones (la API normaliza).
 * Cédula paraguaya ("ci"): solo dígitos (con o sin puntos). Se conservan ceros iniciales:
 * no se convierte a número.
 */
export function documento(tipo, numero) {
    if (vacio(numero)) return null;
    const v = String(numero).trim();
    if (!/^[A-Za-z0-9.\s-]{3,60}$/.test(v)) return "3 a 60 letras, números, puntos o guiones.";
    if (tipo === "ci" && !/^[0-9.]+$/.test(v)) return "La cédula solo tiene números.";
    return null;
}

/** Importe en guaraníes: entero, no negativo, hasta el máximo del contrato. */
export function importePYG(valor, { requerido = true, max = 999999999999 } = {}) {
    if (valor === null || valor === undefined || valor === "") return requerido ? "Ingresá un importe." : null;
    const n = Number(valor);
    if (!Number.isInteger(n)) return "El importe en guaraníes no lleva decimales.";
    if (n < 0) return "El importe no puede ser negativo.";
    if (n > max) return "El importe supera el máximo permitido.";
    return null;
}

/** Ejecuta reglas {campo: () => mensaje|null} sobre un useForm: marca errores y devuelve si es válido. */
export function validarFormulario(form, reglas) {
    let ok = true;
    for (const [campo, regla] of Object.entries(reglas)) {
        const msg = regla();
        if (msg) {
            form.setError(campo, msg);
            ok = false;
        } else if (form.errors?.[campo]) form.clearErrors(campo);
    }
    return ok;
}

/** Reglas para los datos de persona (paciente/profesional). `completa` agrega fecha de nacimiento. */
export function reglasPersona(persona, hoy, { prefijo = "persona", completa = true } = {}) {
    const r = {
        [`${prefijo}.nombre`]: () => nombrePersona(persona.nombre, { campo: "el nombre" }),
        [`${prefijo}.apellido`]: () => nombrePersona(persona.apellido, { campo: "el apellido" }),
        [`${prefijo}.documento_numero`]: () => documento(persona.documento_tipo, persona.documento_numero),
        [`${prefijo}.telefono`]: () => telefono(persona.telefono),
        [`${prefijo}.email`]: () => email(persona.email),
    };
    if (completa) r[`${prefijo}.fecha_nacimiento`] = () => fechaNacimiento(persona.fecha_nacimiento, hoy);
    return r;
}

// Validaciones del navegador (primera capa de UX; Laravel y la API siguen siendo la autoridad).
import { test } from "node:test";
import assert from "node:assert/strict";
import {
    nombrePersona, esFechaReal, hoyParaguay, fechaNacimiento, edadAl, telefono, email, documento, importePYG, validarFormulario,
} from "../../resources/js/Composables/useValidacion.js";

test("nombres de persona válidos", () => {
    for (const v of ["José Antonio", "María José", "Ana-María", "O'Connor", "O’Brien", "Ñandutí", "Müller", "Jean Luc", "Lú"])
        assert.equal(nombrePersona(v), null, v);
});

test("nombres de persona inválidos", () => {
    for (const v of ["Juan123", "Pedro!!!", "Ana@", "12345", "#Luis", "$ara", "Ana*", "-Ana", "Ana-", "'Ana"])
        assert.notEqual(nombrePersona(v), null, v);
    assert.equal(nombrePersona("   "), "Completá el nombre.");
    assert.equal(nombrePersona(""), "Completá el nombre.");
    assert.equal(nombrePersona("", { requerido: false }), null);
    assert.equal(nombrePersona("a".repeat(101)), "Máximo 100 caracteres.");
    assert.equal(nombrePersona("  Ana  "), null); // se valida recortado (la app recorta al enviar)
});

test("fechas reales del calendario", () => {
    assert.equal(esFechaReal("2024-02-29"), true); // bisiesto
    assert.equal(esFechaReal("2000-02-29"), true); // divisible por 400
    assert.equal(esFechaReal("2025-02-29"), false);
    assert.equal(esFechaReal("1900-02-29"), false); // divisible por 100, no por 400
    assert.equal(esFechaReal("2026-02-31"), false);
    assert.equal(esFechaReal("2026-04-31"), false);
    assert.equal(esFechaReal("2026-13-01"), false);
    assert.equal(esFechaReal("2026-00-10"), false);
    assert.equal(esFechaReal("10/12/2026"), false);
});

test("fecha de nacimiento: hoy y ayer válidas, mañana no", () => {
    const hoy = "2026-12-10";
    assert.equal(fechaNacimiento("2026-12-10", hoy), null);
    assert.equal(fechaNacimiento("2026-12-09", hoy), null);
    assert.equal(fechaNacimiento("2026-12-11", hoy), "La fecha de nacimiento no puede ser posterior a hoy.");
    assert.equal(fechaNacimiento("2024-02-29", hoy), null);
    assert.equal(fechaNacimiento("2025-02-29", hoy), "La fecha no es válida.");
    assert.equal(fechaNacimiento("", hoy), null); // opcional
    assert.equal(fechaNacimiento("", hoy, { requerido: true }), "Completá la fecha de nacimiento.");
});

test("hoy en Paraguay: prioriza el servidor; sin él usa UTC−3 en el cambio de día", () => {
    assert.equal(hoyParaguay("2026-12-10"), "2026-12-10");
    // 22:30 del 10/12 en Paraguay = 01:30 UTC del 11/12: sigue siendo 10/12 en Paraguay.
    assert.equal(hoyParaguay(null, new Date("2026-12-11T01:30:00Z")), "2026-12-10");
    // 00:10 del 11/12 en Paraguay = 03:10 UTC.
    assert.equal(hoyParaguay(undefined, new Date("2026-12-11T03:10:00Z")), "2026-12-11");
    // A las 22:30 en Paraguay, la fecha de "mañana" según UTC sigue siendo inválida.
    const hoy = hoyParaguay(null, new Date("2026-12-11T01:30:00Z"));
    assert.notEqual(fechaNacimiento("2026-12-11", hoy), null);
    assert.equal(fechaNacimiento("2026-12-10", hoy), null);
});

test("edad cumplida según mes y día", () => {
    assert.equal(edadAl("2018-04-02", "2026-12-10"), 8);
    assert.equal(edadAl("2018-12-10", "2026-12-10"), 8); // cumple hoy
    assert.equal(edadAl("2018-12-11", "2026-12-10"), 7); // cumple mañana
    assert.equal(edadAl("2024-02-29", "2025-02-28"), 0);
    assert.equal(edadAl("2024-02-29", "2025-03-01"), 1);
    assert.equal(edadAl("2026-12-10", "2026-12-10"), 0);
    assert.equal(edadAl("2027-01-01", "2026-12-10"), null);
});

test("teléfonos: nacionales e internacionales, sin convertir a número", () => {
    for (const v of ["0981 123456", "+595 981 123456", "(021) 600-123", "021600123", "+1 (305) 555-0100"]) assert.equal(telefono(v), null, v);
    for (const v of ["abc", "12345", "()()()", "0981-12345678901234567890123456", "0981 12a456"]) assert.notEqual(telefono(v), null, v);
    assert.equal(telefono(""), null);
});

test("correo", () => {
    assert.equal(email("ana@ejemplo.test"), null);
    for (const v of ["ana", "ana@", "@ejemplo.com", "ana @ejemplo.com", "ana@ejemplo"]) assert.notEqual(email(v), null, v);
    assert.equal(email(""), null);
    assert.equal(email("", { requerido: true }), "Completá el correo.");
});

test("documentos: cédula numérica (con ceros iniciales), pasaporte y extranjero alfanuméricos", () => {
    assert.equal(documento("ci", "1.234.567"), null);
    assert.equal(documento("ci", "0012345"), null);
    assert.notEqual(documento("ci", "AB123"), null);
    assert.equal(documento("pasaporte", "AB123456"), null);
    assert.equal(documento("extranjero", "RNE-55-12"), null);
    assert.notEqual(documento("otro", "12"), null);
    assert.notEqual(documento("otro", "12#45"), null);
    assert.equal(documento("ci", ""), null);
});

test("importes en guaraníes", () => {
    assert.equal(importePYG(250000), null);
    assert.equal(importePYG(0), null);
    assert.equal(importePYG("180000"), null);
    assert.notEqual(importePYG(-1), null);
    assert.notEqual(importePYG(1.5), null);
    assert.notEqual(importePYG(10 ** 13), null);
    assert.notEqual(importePYG(""), null);
    assert.equal(importePYG("", { requerido: false }), null);
});

test("validarFormulario marca y limpia errores sin tocar los valores", () => {
    const form = { nombre: "Juan123", errors: { apellido: "viejo" },
        setError(c, m) { this.errors[c] = m; }, clearErrors(c) { delete this.errors[c]; } };
    const ok = validarFormulario(form, { nombre: () => nombrePersona(form.nombre), apellido: () => nombrePersona("Pérez", { campo: "el apellido" }) });
    assert.equal(ok, false);
    assert.equal(form.errors.nombre, "Solo letras, espacios, apóstrofes y guiones.");
    assert.equal(form.errors.apellido, undefined);
    assert.equal(form.nombre, "Juan123");
});

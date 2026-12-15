// Regresión de textos: lo ya construido no se anuncia como "en relevamiento" (10/12/2026).
import { test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";

test("Inicio y login no presentan módulos disponibles como pendientes", () => {
    const dash = readFileSync("resources/js/Pages/Admin/Dashboard.vue", "utf8");
    const pendientes = dash.slice(dash.indexOf("const enRelevamiento"), dash.indexOf("];", dash.indexOf("const enRelevamiento")));
    for (const hecho of ["Pacientes", "Agenda", "odontograma", "Profesionales", "Tratamientos"])
        assert.ok(!pendientes.includes(hecho), `"${hecho}" figura como pendiente en el Inicio`);
    assert.ok(!readFileSync("resources/js/Pages/Auth/Login.vue", "utf8").includes("en relevamiento"));
});

test("Próximas incorporaciones no se renderiza si está deshabilitada y no enlaza a nada", () => {
    const dash = readFileSync("resources/js/Pages/Admin/Dashboard.vue", "utf8");
    assert.match(dash, /proximasIncorporaciones: \{ type: Boolean, default: false \}/);
    const seccion = dash.slice(dash.indexOf('<section v-if="proximasIncorporaciones"'));
    assert.ok(seccion.includes("Próximas incorporaciones"));
    assert.equal(dash.split("Próximas incorporaciones").length, 2);
    assert.ok(!/<Link|<a |href|@click/.test(seccion));
});

test("el detalle de clínica de Plataforma no presenta módulos construidos como no disponibles", () => {
    const show = readFileSync("resources/js/Pages/Plataforma/Clinicas/Show.vue", "utf8");
    assert.ok(!show.includes("Todavía no están disponibles"));
    assert.ok(show.includes("La administración de plataforma no accede a esos datos"));
});

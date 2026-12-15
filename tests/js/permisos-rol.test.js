import { test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { agruparPermisos, alternarPermiso, daAccesoClinico } from "../../resources/js/Support/permisosRol.js";

const P = [
    { code: "clinic.patients.read", requires: [] },
    { code: "clinic.records.read", requires: ["clinic.patients.read"] },
    { code: "clinic.records.write", requires: ["clinic.records.read"] },
    { code: "clinic.nuevo.read", requires: [] },
];

test("marcar un permiso suma los que necesita, en cadena", () => {
    assert.deepEqual(alternarPermiso([], "clinic.records.write", P), ["clinic.patients.read", "clinic.records.read", "clinic.records.write"]);
});

test("desmarcar un permiso quita los que dependían de él y conserva el resto", () => {
    assert.deepEqual(alternarPermiso(P.map((p) => p.code), "clinic.patients.read", P), ["clinic.nuevo.read"]);
    assert.deepEqual(alternarPermiso(["clinic.patients.read", "clinic.records.read"], "clinic.records.read", P), ["clinic.patients.read"]);
});

test("un permiso desconocido para la pantalla igual se muestra", () => {
    const g = agruparPermisos(P);
    assert.deepEqual(g.map((x) => x.titulo), ["Pacientes", "Historia clínica", "Otros"]);
    assert.equal(g.flatMap((x) => x.permisos).length, P.length);
});

test("avisa cuando el rol da acceso a la historia clínica", () => {
    assert.ok(daAccesoClinico(["clinic.records.read"]));
    assert.ok(daAccesoClinico(["clinic.periodontogram.read"]));
    assert.ok(!daAccesoClinico(["clinic.patients.read"]));
});

test("la marca es de salud general: ingreso, inicio y logo no hablan solo de odontología", () => {
    for (const f of ["Pages/Auth/Login.vue", "Pages/Admin/Dashboard.vue", "Components/AppLogo.vue"])
        assert.doesNotMatch(readFileSync(`resources/js/${f}`, "utf8"), /odontol|odontól|diente|sillón|sillones|dental/i, f);
});

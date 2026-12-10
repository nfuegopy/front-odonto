// V5/V6 — Pruebas de la lógica del odontograma y del presupuesto: `node --test tests/js`
import { test } from "node:test";
import assert from "node:assert/strict";
import {
    rowsFor, surfaceLayout, toothState, toothSummary, findingsFor, toothHistory,
    isPermanent, isPrimary, toothInDentition, guaranies, requiereMotivo, editable, subtotalItem, ubicacion,
} from "../../resources/js/Composables/useOdontograma.js";

const teeth = (rows) => rows.flatMap((r) => [...r.left, ...r.right]);

test("FDI: 32 permanentes, 20 temporales, mixta con ambas", () => {
    assert.equal(teeth(rowsFor("permanente")).length, 32);
    assert.equal(teeth(rowsFor("temporal")).length, 20);
    assert.equal(teeth(rowsFor("mixta")).length, 52);
    assert.equal(new Set(teeth(rowsFor("mixta"))).size, 52);
    assert.ok(teeth(rowsFor("permanente")).every(isPermanent));
    assert.ok(teeth(rowsFor("temporal")).every(isPrimary));
    assert.equal(toothInDentition(55, "permanente"), false);
    assert.equal(toothInDentition(55, "mixta"), true);
});

test("FDI: arcadas y cuadrantes en orden de visualización", () => {
    const [sup, inf] = rowsFor("permanente");
    assert.deepEqual([sup.arch, inf.arch], ["upper", "lower"]);
    assert.equal(sup.left[0], 18);
    assert.equal(sup.left.at(-1), 11);
    assert.equal(sup.right[0], 21);
    assert.equal(inf.left[0], 48);
    assert.equal(inf.right.at(-1), 38);
    const mix = rowsFor("mixta");
    assert.deepEqual(mix.map((r) => `${r.arch}:${r.primary}`), ["upper:false", "upper:true", "lower:true", "lower:false"]);
});

test("superficies: vestibular hacia afuera y mesial hacia la línea media", () => {
    assert.deepEqual(surfaceLayout(16), { top: "V", bottom: "L", left: "D", right: "M", center: "O" });
    assert.deepEqual(surfaceLayout(26), { top: "V", bottom: "L", left: "M", right: "D", center: "O" });
    assert.deepEqual(surfaceLayout(36), { top: "L", bottom: "V", left: "M", right: "D", center: "O" });
    assert.deepEqual(surfaceLayout(46), { top: "L", bottom: "V", left: "D", right: "M", center: "O" });
    assert.equal(surfaceLayout(55).right, "M");
    assert.equal(surfaceLayout(75).left, "M");
});

const caries = { code: "caries", name: "Caries", color: "#D32F2F", is_absence: false };
const resina = { code: "restauracion_resina", name: "Restauración de resina", color: "#1976D2", is_absence: false };
const ausente = { code: "ausente", name: "Pieza ausente", color: "#616161", is_absence: true };
const corona = { code: "corona", name: "Corona", color: "#F9A825", is_absence: false };
const registros = [
    { id: 5, pieza: 36, superficie: "O", estado: "active", finding: resina },
    { id: 4, pieza: 36, superficie: "O", estado: "superseded", finding: caries },
    { id: 3, pieza: 36, superficie: null, estado: "active", finding: corona },
    { id: 2, pieza: 18, superficie: null, estado: "active", finding: ausente },
    { id: 1, pieza: 36, superficie: "M", estado: "corrected", finding: caries },
];

test("estado actual: solo registros vigentes; reemplazados y corregidos quedan en el historial", () => {
    const s = toothState(registros, 36);
    assert.deepEqual(Object.keys(s.surfaces), ["O"]);
    assert.equal(s.surfaces.O.code, "restauracion_resina");
    assert.deepEqual(s.whole.map((f) => f.code), ["corona"]);
    assert.equal(s.absent, false);
    assert.equal(toothState(registros, 18).absent, true);
    assert.equal(toothState(registros, 11).count, 0);
    assert.deepEqual(toothHistory(registros, 36).map((r) => r.id), [5, 4, 3, 1]);
});

test("resumen accesible por pieza", () => {
    assert.equal(toothSummary(registros, 11), "Pieza 11: sin hallazgos");
    assert.equal(toothSummary(registros, 36), "Pieza 36: Restauración de resina (oclusal / incisal); Corona");
});

test("hallazgos aplicables según pieza o superficie", () => {
    const cat = [{ code: "caries", applies_to: "surface" }, { code: "fractura", applies_to: "both" }, { code: "corona", applies_to: "tooth" }];
    assert.deepEqual(findingsFor(cat, "O").map((c) => c.code), ["caries", "fractura"]);
    assert.deepEqual(findingsFor(cat, null).map((c) => c.code), ["fractura", "corona"]);
});

test("presupuesto en guaraníes y reglas de edición", () => {
    assert.equal(guaranies(1250000), "₲ 1.250.000");
    assert.equal(guaranies(0), "₲ 0");
    assert.equal(guaranies("860000"), "₲ 860.000");
    assert.equal(subtotalItem(180000, 2), 360000);
    assert.equal(subtotalItem(-5, 0), 0);
    assert.equal(requiereMotivo({ status: "accepted" }), true);
    assert.equal(requiereMotivo({ status: "draft" }), false);
    assert.equal(editable({ status: "completed" }), false);
    assert.equal(editable({ status: "proposed" }), true);
    assert.equal(ubicacion({ pieza: 36, superficie: "O" }), "36 · Oclusal / incisal");
    assert.equal(ubicacion({ pieza: null }), "General");
});

import { test } from "node:test";
import assert from "node:assert/strict";
import {
    PIEZAS, aFormulario, aPiezas, cambiarEstado, comparar, entero, furcasDe, nic, pierdeDatos, primerError, proporcion, siguienteTri, sitioLabel, sitiosDe, triLabel,
} from "../../resources/js/Composables/usePeriodontograma.js";
import { readFileSync } from "node:fs";

const sitio = (s, extra = {}) => ({ sitio: s, sondaje: null, recesion: null, sangrado: null, placa: null, supuracion: null, ...extra });
const pieza = (n, sitios = [], extra = {}) => ({ pieza: n, estado: "presente", movilidad: null, furca_v: null, furca_l: null, furca_m: null, furca_d: null, nota: null, sitios, ...extra });

test("32 piezas permanentes sin repetir", () => {
    assert.equal(new Set(PIEZAS).size, 32);
});

test("vacío es no registrado y cero es un dato", () => {
    assert.equal(entero(""), null);
    assert.equal(entero(null), null);
    assert.equal(entero(0), 0);
    assert.equal(entero("0"), 0);
    assert.ok(Number.isNaN(entero("2.5")));
});

test("una evaluación nueva no envía ninguna pieza ni valor inventado", () => {
    assert.deepEqual(aPiezas(aFormulario([])), []);
});

test("ida y vuelta: conserva 0, No y no registrado", () => {
    const origen = [pieza(16, [sitio("MV", { sondaje: 0, recesion: 0, sangrado: false }), sitio("L", { placa: true })], { movilidad: 0 }), pieza(18, [], { estado: "ausente" })];
    const vuelta = aPiezas(aFormulario(origen));
    assert.deepEqual(vuelta.map((p) => p.pieza), [18, 16]);
    assert.equal(vuelta[1].movilidad, 0);
    assert.deepEqual(vuelta[1].sitios, origen[0].sitios);
});

test("borrar un valor escrito lo deja como no registrado", () => {
    const f = aFormulario([pieza(11, [sitio("V", { sondaje: 3 })])]);
    f[11].sitios.V.sondaje = "";
    assert.deepEqual(aPiezas(f), []);
});

test("NIC solo con ambos datos, con recesión negativa y nunca en implantes", () => {
    assert.equal(nic("presente", 4, 2), 6);
    assert.equal(nic("presente", 4, -1), 3);
    assert.equal(nic("presente", 0, 0), 0);
    assert.equal(nic("presente", 4, ""), null);
    assert.equal(nic("implante", 4, 2), null);
});

test("lo mesial queda hacia la línea media en ambos lados", () => {
    assert.deepEqual(sitiosDe(16, "V"), ["DV", "V", "MV"]);
    assert.deepEqual(sitiosDe(26, "V"), ["MV", "V", "DV"]);
    assert.deepEqual(sitiosDe(46, "L"), ["DL", "L", "ML"]);
    assert.equal(sitioLabel("ML", 16), "Mesiopalatino");
    assert.equal(sitioLabel("DL", 46), "Distolingual");
    assert.equal(sitioLabel("V", 46), "Vestibular");
});

test("furcación solo donde corresponde", () => {
    assert.deepEqual(furcasDe(17), ["furca_v", "furca_m", "furca_d"]);
    assert.deepEqual(furcasDe(46), ["furca_v", "furca_l"]);
    assert.deepEqual(furcasDe(14), ["furca_m", "furca_d"]);
    assert.deepEqual(furcasDe(44), []);
});

test("marcar ausente quita mediciones; implante conserva los sitios", () => {
    const f = aFormulario([pieza(16, [sitio("V", { sondaje: 3 })], { movilidad: 1 })]);
    assert.ok(pierdeDatos(f[16], "implante"));
    cambiarEstado(f[16], "implante");
    assert.equal(f[16].movilidad, null);
    assert.equal(f[16].sitios.V.sondaje, 3);
    assert.ok(pierdeDatos(f[16], "ausente"));
    cambiarEstado(f[16], "ausente");
    assert.equal(f[16].sitios.V.sondaje, null);
    assert.ok(!pierdeDatos(f[11], "ausente"));
});

test("los errores nombran la pieza y el sitio", () => {
    const f = aFormulario([]);
    assert.equal(primerError(f), null);
    f[16].sitios.DV.sondaje = 25;
    assert.deepEqual(primerError(f), { pieza: 16, mensaje: "Pieza 16, distovestibular: el sondaje debe ser un número entero de 0 a 20 mm." });
    Object.assign(f[16].sitios.DV, { sondaje: 1, recesion: -3 });
    assert.match(primerError(f).mensaje, /recesión negativa/);
});

test("comparación: diferencia solo con ambos datos", () => {
    const a = [pieza(16, [sitio("MV", { sondaje: 5, recesion: 1, sangrado: true }), sitio("V", { sondaje: 3 })])];
    const b = [pieza(16, [sitio("MV", { sondaje: 3, recesion: 1, sangrado: false })]), pieza(18, [], { estado: "ausente" })];
    const [p18, p16] = comparar(a, b);
    assert.deepEqual(p18.cambios, [{ campo: "estado", a: null, b: "ausente" }]);
    const mv = p16.sitios.find((s) => s.sitio === "MV");
    assert.deepEqual([mv.dSondaje, mv.dNic], [-2, -2]);
    assert.equal(p16.sitios.find((s) => s.sitio === "V").dSondaje, null);
    assert.deepEqual(comparar([], []), []);
    assert.deepEqual(comparar([pieza(18, [], { estado: "ausente" })], [])[0].cambios, [{ campo: "estado", a: "ausente", b: null }]);
});

test("ciclo de tres estados y proporción sobre registrados", () => {
    assert.deepEqual([null, true, false].map(siguienteTri), [true, false, null]);
    assert.deepEqual([null, true, false].map(triLabel), ["—", "Sí", "No"]);
    assert.equal(proporcion({ con: 0, registrados: 0 }), "No registrado");
    assert.equal(proporcion({ con: 1, registrados: 4 }), "1 de 4 (25%)");
});

test("el módulo no importa nada del odontograma", () => {
    for (const f of ["Composables/usePeriodontograma.js", "Components/Clinica/PeriodontogramaMapa.vue", "Components/Clinica/PeriodontogramaPieza.vue", "Pages/Clinica/Periodontograma/Evaluacion.vue"])
        assert.ok(!/useOdontograma|OdontogramaSvg/.test(readFileSync(`resources/js/${f}`, "utf8")), f);
});

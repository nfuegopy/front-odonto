import { test } from "node:test";
import assert from "node:assert/strict";
import { PIEZAS, aFormulario, furcasDe } from "../../resources/js/Composables/usePeriodontograma.js";
import { ALTO, FILA, MM, carasDe, describir, furcasVisibles, marcas, silueta, tramosMargen, y, yMm } from "../../resources/js/Support/periodontogramaGrafico.js";

const sitio = (extra = {}) => ({ sondaje: null, recesion: null, sangrado: null, placa: null, supuracion: null, ...extra });

test("un sitio sin datos no dibuja nada y cero sí se dibuja", () => {
    assert.deepEqual([marcas(sitio()).recesion, marcas(sitio()).fondo], [null, null]);
    assert.deepEqual([marcas(sitio({ sondaje: "" })).fondo, marcas(sitio({ sondaje: "x" })).fondo], [null, null]);
    assert.equal(marcas(sitio({ sondaje: 0, recesion: 0 })).fondo, 0);
});

test("el fondo es margen más sondaje; la recesión negativa sube el margen", () => {
    assert.equal(marcas(sitio({ sondaje: 5, recesion: 2 })).fondo, 7);
    assert.equal(marcas(sitio({ sondaje: "5", recesion: "-2" })).fondo, 3);
});

test("sin recesión no se inventa el margen: queda marcado como referencia", () => {
    const m = marcas(sitio({ sondaje: 4 }));
    assert.equal(m.recesion, null);
    assert.ok(m.estimado);
    assert.ok(!marcas(sitio({ sondaje: 4, recesion: 0 })).estimado);
});

test("el margen solo une sitios contiguos registrados", () => {
    const p = aFormulario([])[16];
    p.sitios.DV.recesion = 1;
    p.sitios.MV.recesion = 2;
    assert.deepEqual(tramosMargen(16, p, "V").map((t) => t.length), [1, 1]);
    p.sitios.V.recesion = 0;
    assert.deepEqual(tramosMargen(16, p, "V"), [[{ i: 0, mm: 1 }, { i: 1, mm: 0 }, { i: 2, mm: 2 }]]);
});

test("escala: un milímetro mide igual en ambas caras y hacia apical es hacia afuera", () => {
    assert.equal(yMm(true, 0) - yMm(true, 3), 3 * MM);
    assert.equal(yMm(false, 3) - yMm(false, 0), 3 * MM);
    assert.equal(yMm(true, 40), yMm(true, 15));
    assert.ok(marcas(sitio({ sondaje: 14, recesion: 4 })).excede);
    assert.equal(y(true, FILA.sondaje) + y(false, FILA.sondaje), ALTO);
});

test("vestibular hacia afuera en ambas arcadas", () => {
    assert.deepEqual([carasDe(16), carasDe(46)], [["V", "L"], ["L", "V"]]);
});

test("cada furcación posible se ve exactamente una vez", () => {
    for (const n of PIEZAS) assert.deepEqual(["V", "L"].flatMap((c) => furcasVisibles(n, c).map((f) => f.campo)).sort(), [...furcasDe(n)].sort(), String(n));
    // Lo mesial mira a la línea media en ambos lados.
    assert.ok(furcasVisibles(16, "L").find((f) => f.campo === "furca_m").x > 0);
    assert.ok(furcasVisibles(26, "L").find((f) => f.campo === "furca_m").x < 0);
});

test("todas las piezas tienen silueta válida", () => {
    for (const n of PIEZAS) for (const c of ["V", "L"]) for (const d of Object.values(silueta(n, c)).filter(Boolean)) assert.ok(/^M.+Z$/.test(d) && !/NaN|undefined/.test(d), `${n}${c}`);
});

test("la descripción accesible no interpreta", () => {
    const f = aFormulario([]);
    assert.equal(describir(11, f[11]), "Pieza 11, sondaje no registrado");
    Object.assign(f[16].sitios.V, { sondaje: 9, sangrado: true, placa: false });
    assert.equal(describir(16, f[16]), "Pieza 16, sondaje en 1 de 6 sitios, sangrado en 1");
    f[18].estado = "ausente";
    assert.equal(describir(18, f[18]), "Pieza 18, ausente");
});

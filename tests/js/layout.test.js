// Regresión de diseño: un elemento `sr-only` (position:absolute) dentro de una tabla con
// scroll horizontal escapa del contenedor si este no está posicionado y ensancha la página
// en celulares (defecto hallado en Tratamientos, 10/12/2026). `node --test tests/js`
import { test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync, readdirSync, statSync } from "node:fs";
import { join } from "node:path";

const vueFiles = (dir) =>
    readdirSync(dir).flatMap((f) => {
        const p = join(dir, f);
        return statSync(p).isDirectory() ? vueFiles(p) : p.endsWith(".vue") ? [p] : [];
    });

test("el encabezado compartido identifica la clínica activa y no la muestra en plataforma", () => {
    const src = readFileSync("resources/js/Layouts/Partials/TopBar.vue", "utf8");
    assert.match(src, /Clínica:<\/span> <span[^>]*>\{\{ clinic\.name \}\}/);
    assert.match(src, /v-if="enAdministracion"[\s\S]*Administración general de Tesaia[\s\S]*v-else-if="clinic"/);
    const re = new RegExp(src.match(/enAdministracion = computed\(\(\) => \/(.+)\/\.test/)[1]);
    for (const u of ["/plataforma", "/plataforma/roles?x=1", "/admin/persona"]) assert.ok(re.test(u), u);
    for (const u of ["/dashboard", "/clinica/periodontograma", "/administrar"]) assert.ok(!re.test(u), u);
});

test("tablas con scroll horizontal que contienen sr-only tienen contenedor posicionado", () => {
    const fallas = [];
    for (const file of vueFiles("resources/js")) {
        const src = readFileSync(file, "utf8");
        const re = /<div([^>]*class="([^"]*\boverflow-x-auto\b[^"]*)"[^>]*)>([\s\S]*?)<\/table>/g;
        let m;
        while ((m = re.exec(src))) {
            if (m[3].includes("sr-only") && !/\brelative\b/.test(m[2])) fallas.push(`${file}: ${m[2]}`);
        }
    }
    assert.deepEqual(fallas, []);
});

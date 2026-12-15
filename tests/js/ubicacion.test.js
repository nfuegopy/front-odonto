import { test } from "node:test";
import assert from "node:assert/strict";
import { sinUbicacionIntacta } from "../../resources/js/Composables/useUbicacion.js";

test("con el catálogo caído, editar el teléfono no envía la ubicación", () => {
    assert.deepEqual(sinUbicacionIntacta({ telefono: "0981", ciudad_id: 109, departamento_id: null }, 109), { telefono: "0981" });
    assert.deepEqual(sinUbicacionIntacta({ telefono: "1", ciudad_id: "", departamento_id: null }, ""), { telefono: "1" });
});

test("cambiar o quitar la ciudad se envía completo", () => {
    assert.deepEqual(sinUbicacionIntacta({ ciudad_id: 197, departamento_id: 12 }, 109), { ciudad_id: 197, departamento_id: 12 });
    assert.deepEqual(sinUbicacionIntacta({ ciudad_id: null, departamento_id: null }, 109), { ciudad_id: null, departamento_id: null });
});

test("un departamento sin ciudad se envía para que el servidor lo rechace", () => {
    assert.deepEqual(sinUbicacionIntacta({ ciudad_id: null, departamento_id: 12 }), { ciudad_id: null, departamento_id: 12 });
});

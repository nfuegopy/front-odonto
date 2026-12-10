<script setup>
import { computed } from "vue";
import { rowsFor, surfaceLayout, toothState, toothSummary } from "@/Composables/useOdontograma";

// V5 — Odontograma gráfico (SVG). Cada pieza: 5 zonas (O, M, D, V, L) orientadas según
// arcada y cuadrante; los hallazgos de pieza completa se marcan con borde, puntos o una X
// (ausente). Teclado: Tab recorre piezas, Enter/Espacio selecciona; la superficie se
// elige en el panel. Solo dibuja: el estado viene de la API.
const props = defineProps({
    denticion: { type: String, default: "permanente" },
    registros: { type: Array, default: () => [] },
    selected: { type: Object, default: null }, // { pieza, superficie|null }
});
const emit = defineEmits(["select"]);

const CELL = 44;
const S = 34;
const A = 11;
const B = 23;
const MID = 16;
const ROW_H = 66;
const ARCH_GAP = 18;
const WIDTH = CELL * 16 + MID;

const POLY = {
    top: `0,0 ${S},0 ${B},${A} ${A},${A}`,
    bottom: `0,${S} ${S},${S} ${B},${B} ${A},${B}`,
    left: `0,0 ${A},${A} ${A},${B} 0,${S}`,
    right: `${S},0 ${S},${S} ${B},${B} ${B},${A}`,
};

const layout = computed(() => {
    const rows = rowsFor(props.denticion);
    let y = 6;
    let prevArch = null;
    return rows.map((r) => {
        if (prevArch === "upper" && r.arch === "lower") y += ARCH_GAP;
        prevArch = r.arch;
        const off = r.primary ? 3 * CELL : 0; // temporales centradas sobre la línea media
        const teeth = [
            ...r.left.map((p, i) => ({ pieza: p, x: off + i * CELL })),
            ...r.right.map((p, i) => ({ pieza: p, x: CELL * 8 + MID + i * CELL })),
        ].map((t) => ({ ...t, state: toothState(props.registros, t.pieza), sides: surfaceLayout(t.pieza), label: toothSummary(props.registros, t.pieza) }));
        const row = { ...r, y, teeth };
        y += ROW_H;
        return row;
    });
});
const height = computed(() => {
    const last = layout.value.at(-1);
    return (last?.y ?? 0) + ROW_H;
});
const midY = computed(() => {
    const firstLower = layout.value.find((r) => r.arch === "lower");
    return firstLower ? firstLower.y - ARCH_GAP / 2 : 0;
});

const isSel = (p) => props.selected?.pieza === p;
const isSelSurface = (p, s) => isSel(p) && props.selected?.superficie === s;
const fill = (t, s) => t.state.surfaces[s]?.color ?? null;
const pick = (pieza, superficie = null) => emit("select", { pieza, superficie });
</script>

<template>
    <div class="overflow-x-auto">
        <svg :viewBox="`0 0 ${WIDTH} ${height}`" class="w-full min-w-[640px] select-none" role="group" aria-label="Odontograma, numeración FDI">
            <title>Odontograma</title>
            <!-- Línea media y separación de arcadas -->
            <line :x1="CELL * 8 + MID / 2" y1="0" :x2="CELL * 8 + MID / 2" :y2="height" class="stroke-slate-200 dark:stroke-slate-700" stroke-dasharray="3 4" />
            <line x1="0" :y1="midY" :x2="WIDTH" :y2="midY" class="stroke-slate-200 dark:stroke-slate-700" stroke-dasharray="3 4" />

            <g v-for="(row, ri) in layout" :key="ri" :transform="`translate(0 ${row.y})`">
                <g v-for="t in row.teeth" :key="t.pieza" :transform="`translate(${t.x} 0)`" class="tooth cursor-pointer outline-none" tabindex="0" role="button"
                    :aria-label="t.label" :aria-pressed="isSel(t.pieza)" @click="pick(t.pieza)" @keydown.enter.prevent="pick(t.pieza)" @keydown.space.prevent="pick(t.pieza)">
                    <!-- número FDI (arriba en la arcada superior, abajo en la inferior) -->
                    <text :x="CELL / 2" :y="row.arch === 'upper' ? 11 : 62" text-anchor="middle"
                        class="text-[11px] font-mono" :class="isSel(t.pieza) ? 'fill-teal-600 dark:fill-teal-400 font-bold' : (row.primary ? 'fill-slate-400' : 'fill-slate-500 dark:fill-slate-400')">{{ t.pieza }}</text>
                    <g :transform="`translate(${(CELL - S) / 2} ${row.arch === 'upper' ? 15 : 13})`">
                        <rect class="ring" x="-3" y="-3" :width="S + 6" :height="S + 6" rx="5" fill="none" :stroke-dasharray="isSel(t.pieza) ? '0' : '2 3'"
                            :class="isSel(t.pieza) ? 'stroke-teal-500' : 'stroke-transparent'" stroke-width="2" />
                        <template v-for="side in ['top', 'bottom', 'left', 'right']" :key="side">
                            <polygon :points="POLY[side]" stroke-width="1" :style="fill(t, t.sides[side]) ? { fill: fill(t, t.sides[side]) } : null"
                                :class="[fill(t, t.sides[side]) ? '' : (t.state.absent ? 'fill-slate-100 dark:fill-slate-800' : 'fill-white dark:fill-slate-900'), isSelSurface(t.pieza, t.sides[side]) ? 'stroke-teal-500 stroke-[2.5]' : 'stroke-slate-400 dark:stroke-slate-500']"
                                @click.stop="pick(t.pieza, t.sides[side])">
                                <title>{{ t.pieza }} · {{ t.sides[side] }}</title>
                            </polygon>
                        </template>
                        <rect :x="A" :y="A" :width="B - A" :height="B - A" stroke-width="1" :style="fill(t, 'O') ? { fill: fill(t, 'O') } : null"
                            :class="[fill(t, 'O') ? '' : (t.state.absent ? 'fill-slate-100 dark:fill-slate-800' : 'fill-white dark:fill-slate-900'), isSelSurface(t.pieza, 'O') ? 'stroke-teal-500 stroke-[2.5]' : 'stroke-slate-400 dark:stroke-slate-500']"
                            @click.stop="pick(t.pieza, 'O')">
                            <title>{{ t.pieza }} · O</title>
                        </rect>
                        <!-- pieza ausente: X -->
                        <g v-if="t.state.absent" pointer-events="none" :style="{ stroke: t.state.whole.find((f) => f.is_absence).color }" stroke-width="3" stroke-linecap="round">
                            <line x1="2" y1="2" :x2="S - 2" :y2="S - 2" />
                            <line :x1="S - 2" y1="2" x2="2" :y2="S - 2" />
                        </g>
                        <!-- hallazgos de pieza completa: borde del primero y un punto por cada uno -->
                        <template v-else-if="t.state.whole.length">
                            <rect x="-1" y="-1" :width="S + 2" :height="S + 2" rx="3" fill="none" stroke-width="3" :style="{ stroke: t.state.whole[0].color }" pointer-events="none" />
                        </template>
                    </g>
                    <g v-if="t.state.whole.length && !t.state.absent" :transform="`translate(0 ${row.arch === 'upper' ? 56 : 4})`" pointer-events="none">
                        <circle v-for="(f, i) in t.state.whole.slice(0, 3)" :key="i" :cx="CELL / 2 + (i - (Math.min(t.state.whole.length, 3) - 1) / 2) * 8" cy="2" r="3" :style="{ fill: f.color }" />
                    </g>
                </g>
            </g>
        </svg>
    </div>
</template>

<style scoped>
.tooth:focus-visible .ring {
    stroke: #0d9488;
    stroke-dasharray: 0;
}
</style>

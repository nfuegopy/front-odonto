<script setup>
import { nextTick, ref, watch } from "vue";
import { ARCADAS } from "@/Composables/usePeriodontograma";
import PeriodontogramaGrafico from "@/Components/Clinica/PeriodontogramaGrafico.vue";
import { ANCHO, ETIQUETAS } from "@/Support/periodontogramaGrafico";
import PeriodontogramaLeyenda from "@/Components/Clinica/PeriodontogramaLeyenda.vue";

// Ambas arcadas. En pantallas angostas cada arcada se desplaza de lado y sigue a la pieza elegida.
const props = defineProps({
    piezas: { type: Object, required: true },
    selected: { type: Number, default: null },
    interactivo: { type: Boolean, default: true },
    leyenda: { type: Boolean, default: true },
});
defineEmits(["select"]);
const raiz = ref(null);
watch(() => props.selected, async (n) => {
    await nextTick();
    const pieza = raiz.value?.querySelector(`[data-pieza="${n}"]`);
    const caja = pieza?.closest("[data-arcada]");
    if (!caja || caja.scrollWidth <= caja.clientWidth) return;
    const [a, b] = [pieza.getBoundingClientRect(), caja.getBoundingClientRect()];
    caja.scrollLeft += a.left + a.width / 2 - b.left - b.width / 2;
});
</script>

<template>
    <div ref="raiz" class="space-y-4">
        <section v-for="a in ARCADAS" :key="a.titulo" :aria-label="a.titulo">
            <h3 class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">{{ a.titulo }}</h3>
            <div class="relative overflow-x-auto pb-1" data-arcada>
                <div class="grid min-w-[56rem]" :style="{ gridTemplateColumns: `${ETIQUETAS}fr ${a.piezas.length * ANCHO + 2}fr` }">
                    <PeriodontogramaGrafico parte="rotulos" class="sticky left-0 z-10 bg-[var(--odonto-surface)]" :titulo="a.titulo" :piezas="piezas" :numeros="a.piezas" />
                    <PeriodontogramaGrafico parte="piezas" :titulo="a.titulo" :piezas="piezas" :numeros="a.piezas" :selected="selected" :interactivo="interactivo" @select="(n, s) => $emit('select', n, s)" />
                </div>
            </div>
        </section>
        <template v-if="leyenda">
            <PeriodontogramaLeyenda />
            <p class="text-xs text-slate-500 dark:text-slate-400">Vista frente al paciente: su derecha a la izquierda de la pantalla. Escala en milímetros. Dientes esquemáticos: los colores identifican el tipo de dato, no un diagnóstico.</p>
        </template>
    </div>
</template>

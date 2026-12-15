<script setup>
import { ARCADAS, furcasDe, sitiosDe, tieneMediciones } from "@/Composables/usePeriodontograma";

// Vista general: sondaje por sitio y hallazgos presentes. No colorea por "valor normal":
// el módulo no define umbrales clínicos.
const props = defineProps({
    piezas: { type: Object, required: true }, // resultado de aFormulario()
    selected: { type: Number, default: null },
});
defineEmits(["select"]);

const valor = (v) => (v === null || v === "" ? "·" : v);
const resumenPieza = (n) => {
    const p = props.piezas[n];
    if (p.estado !== "presente") return `Pieza ${n}, ${p.estado}`;
    return `Pieza ${n}, ${tieneMediciones(p) ? "con datos" : "sin datos"}`;
};
const furcaMax = (n) => Math.max(-1, ...furcasDe(n).map((f) => props.piezas[n][f] ?? -1));
</script>

<template>
    <div class="space-y-5">
        <section v-for="a in ARCADAS" :key="a.titulo" :aria-label="a.titulo">
            <h3 class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1">{{ a.titulo }}</h3>
            <div class="overflow-x-auto pb-1">
                <div class="grid min-w-[62rem]" style="grid-template-columns: 4.5rem repeat(16, minmax(0, 1fr))">
                    <div class="flex flex-col justify-between py-2 pr-2 text-right text-[11px] text-slate-500 dark:text-slate-400"><span>Vestibular</span><span>Pieza</span><span>{{ a.lingual }}</span></div>
                    <button v-for="n in a.piezas" :key="n" type="button" :data-pieza="n" :aria-pressed="selected === n" :aria-label="resumenPieza(n)"
                        class="min-h-[8.5rem] flex flex-col items-stretch justify-between border-l border-[var(--odonto-border)] py-1.5 outline-none transition-colors focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-odonto-primary"
                        :class="[selected === n ? 'bg-odonto-mint dark:bg-[#137E81]/30' : 'hover:bg-odonto-bg dark:hover:bg-[#1B3142]', n === 11 || n === 41 ? 'border-r-2 border-r-slate-400' : '']"
                        @click="$emit('select', n)">
                        <span v-for="cara in ['V', 'L']" :key="cara" class="grid grid-cols-3 text-center" :class="cara === 'V' ? 'order-1' : 'order-3'">
                            <span v-for="s in sitiosDe(n, cara)" :key="s" class="flex flex-col items-center gap-0.5" :class="cara === 'L' ? 'flex-col-reverse' : ''">
                                <span class="flex flex-col gap-0.5 h-5 justify-center" aria-hidden="true">
                                    <i class="block w-1.5 h-1.5 rounded-full" :class="piezas[n].sitios[s].sangrado ? 'bg-red-600' : ''"></i>
                                    <i class="block w-1.5 h-1.5" :class="piezas[n].sitios[s].placa ? 'bg-sky-600' : ''"></i>
                                    <i class="block w-1.5 h-1.5 rotate-45" :class="piezas[n].sitios[s].supuracion ? 'bg-amber-500' : ''"></i>
                                </span>
                                <span class="text-sm tabular-nums font-semibold text-odonto-deep dark:text-slate-100">{{ piezas[n].estado === "ausente" ? "" : valor(piezas[n].sitios[s].sondaje) }}</span>
                            </span>
                        </span>
                        <span class="order-2 mx-auto my-1 flex h-9 w-9 flex-col items-center justify-center text-sm font-bold leading-none"
                            :class="{
                                'rounded-lg border border-slate-400 text-odonto-deep dark:text-slate-100': piezas[n].estado === 'presente',
                                'text-slate-400 line-through': piezas[n].estado === 'ausente',
                                'rounded-full border-2 border-dashed border-odonto-primary text-odonto-primary dark:text-[#74C8C5]': piezas[n].estado === 'implante',
                            }">
                            {{ n }}
                            <small v-if="piezas[n].estado === 'ausente'" class="text-[9px] font-medium no-underline">ausente</small>
                            <small v-else-if="piezas[n].estado === 'implante'" class="text-[9px] font-medium">impl.</small>
                            <small v-else-if="piezas[n].movilidad !== null || furcaMax(n) >= 0" class="text-[9px] font-medium whitespace-nowrap">{{ [piezas[n].movilidad !== null ? `M${piezas[n].movilidad}` : "", furcaMax(n) >= 0 ? `F${furcaMax(n)}` : ""].filter(Boolean).join(" ") }}</small>
                        </span>
                    </button>
                </div>
            </div>
        </section>
        <ul class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600 dark:text-slate-300">
            <li class="flex items-center gap-1.5"><i class="block w-2 h-2 rounded-full bg-red-600" aria-hidden="true"></i>Sangrado</li>
            <li class="flex items-center gap-1.5"><i class="block w-2 h-2 bg-sky-600" aria-hidden="true"></i>Placa</li>
            <li class="flex items-center gap-1.5"><i class="block w-2 h-2 rotate-45 bg-amber-500" aria-hidden="true"></i>Supuración</li>
            <li>Número = sondaje en mm</li>
            <li>· = no registrado</li>
            <li>M = movilidad, F = furcación (mayor grado)</li>
        </ul>
        <p class="text-xs text-slate-500 dark:text-slate-400">Vista frente al paciente: su derecha a la izquierda de la pantalla.</p>
    </div>
</template>

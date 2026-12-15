<script setup>
import { computed, nextTick, ref } from "vue";
import InputText from "primevue/inputtext";
import Message from "primevue/message";
import SelectButton from "primevue/selectbutton";
import {
    ESTADOS_PIEZA, FURCAS, HALLAZGOS, PIEZAS, cambiarEstado, errorDePieza, esSuperior, furcasDe, nic, pierdeDatos, siguienteTri, sitioLabel, sitiosDe, triLabel,
} from "@/Composables/usePeriodontograma";
import { useConfirm } from "primevue/useconfirm";
import PeriodontogramaGrafico from "@/Components/Clinica/PeriodontogramaGrafico.vue";

// Edición (o lectura) de una pieza. `pieza` es el objeto del formulario: se modifica en el lugar.
const props = defineProps({
    numero: { type: Number, required: true },
    pieza: { type: Object, required: true },
    editable: { type: Boolean, default: false },
});
const emit = defineEmits(["ir"]);
const confirm = useConfirm();

const caras = computed(() => [
    { id: "V", titulo: "Vestibular", sitios: sitiosDe(props.numero, "V") },
    { id: "L", titulo: esSuperior(props.numero) ? "Palatino" : "Lingual", sitios: sitiosDe(props.numero, "L") },
]);
const columnas = computed(() => caras.value.flatMap((c) => c.sitios));
const corto = (s) => ({ M: "Mesial", D: "Distal" })[s.length > 1 ? s[0] : ""] ?? "Centro";
const furcas = computed(() => furcasDe(props.numero));
const problema = computed(() => errorDePieza(props.numero, props.pieza));
const GRADOS = [null, 0, 1, 2, 3];
const MEDIDAS = [
    { campo: "sondaje", label: "Sondaje (mm)", min: 0, max: 20 },
    { campo: "recesion", label: "Recesión (mm)", min: -10, max: 20 },
];

const elegirEstado = (estado) => {
    if (!estado || estado === props.pieza.estado) return;
    const aplicar = () => cambiarEstado(props.pieza, estado);
    if (!pierdeDatos(props.pieza, estado)) return aplicar();
    confirm.require({
        header: `Marcar la pieza ${props.numero} como ${estado}`,
        message: estado === "ausente" ? "Se quitarán las mediciones cargadas en esta pieza." : "Se quitarán la movilidad y la furcación cargadas en esta pieza.",
        icon: "pi pi-exclamation-triangle",
        rejectProps: { label: "Cancelar", severity: "secondary", text: true },
        acceptProps: { label: "Quitar y marcar" },
        accept: aplicar,
    });
};
/** Acción explícita del profesional, solo sobre los sitios sin registrar de esta pieza. */
const completarConNo = (campo) => {
    for (const s of columnas.value) props.pieza.sitios[s][campo] ??= false;
};
const tabla = ref(null);
const sondados = computed(() => columnas.value.filter((s) => (props.pieza.sitios[s].sondaje ?? "") !== "").length);
/** Lleva el cursor a una medida. En una pieza ausente o de solo lectura no hay campo. */
const enfocar = async (sitio, medida = "sondaje") => {
    await nextTick();
    const input = tabla.value?.querySelector(`[data-campo="${medida}-${sitio}"]`);
    input?.focus({ preventScroll: true });
    input?.select();
};
defineExpose({ enfocar });
/** Enter recorre los seis sitios de sondaje y después los de recesión. No cambia de pieza. */
const avanzar = (medida, sitio) => {
    const i = columnas.value.indexOf(sitio) + 1;
    if (i < columnas.value.length) enfocar(columnas.value[i], medida);
    else if (medida === "sondaje") enfocar(columnas.value[0], "recesion");
};
const ir = (paso) => emit("ir", PIEZAS[(PIEZAS.indexOf(props.numero) + paso + PIEZAS.length) % PIEZAS.length]);
const campo = "h-11 w-full min-w-[2.75rem] rounded-lg border border-[var(--odonto-border)] bg-white px-1 text-center text-base tabular-nums text-odonto-deep focus:border-odonto-primary focus:ring-1 focus:ring-odonto-primary disabled:bg-transparent dark:bg-[#12222F] dark:text-slate-100";
</script>

<template>
    <section class="odonto-card p-4 sm:p-5" :aria-label="`Pieza ${numero}`">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <div class="flex items-center gap-1">
                <button type="button" class="h-11 w-11 rounded-lg text-odonto-primary hover:bg-odonto-bg dark:text-[#74C8C5] dark:hover:bg-[#1B3142]" aria-label="Pieza anterior" @click="ir(-1)"><i class="pi pi-chevron-left" aria-hidden="true"></i></button>
                <h2 class="text-lg font-bold text-odonto-deep dark:text-slate-100 min-w-[5.5rem] text-center" aria-live="polite">Pieza {{ numero }}</h2>
                <button type="button" class="h-11 w-11 rounded-lg text-odonto-primary hover:bg-odonto-bg dark:text-[#74C8C5] dark:hover:bg-[#1B3142]" aria-label="Pieza siguiente" @click="ir(1)"><i class="pi pi-chevron-right" aria-hidden="true"></i></button>
            </div>
            <SelectButton v-if="editable" :model-value="pieza.estado" :options="ESTADOS_PIEZA" option-label="label" option-value="value" :allow-empty="false" aria-label="Estado de la pieza" @update:model-value="elegirEstado" />
            <span v-else class="text-sm font-semibold text-slate-600 dark:text-slate-300">{{ ESTADOS_PIEZA.find((x) => x.value === pieza.estado)?.label }}</span>
        </div>

        <Message v-if="problema" severity="error" class="mb-3">{{ problema }}</Message>

        <p v-if="pieza.estado === 'ausente'" class="text-sm text-slate-500 dark:text-slate-400">Una pieza ausente no lleva mediciones.</p>
        <div v-else class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_11rem]">
            <div class="min-w-0">
            <p class="mb-1 text-xs text-slate-500 dark:text-slate-400">Sondaje registrado en {{ sondados }} de 6 sitios.</p>
            <div class="overflow-x-auto">
                <table ref="tabla" class="w-full min-w-[25rem] border-separate border-spacing-1 text-sm">
                    <thead class="text-xs text-slate-500 dark:text-slate-400">
                        <tr><td></td><th v-for="c in caras" :key="c.id" colspan="3" scope="colgroup" class="font-semibold">{{ c.titulo }}</th></tr>
                        <tr><td></td><th v-for="s in columnas" :key="s" scope="col" class="font-medium">{{ corto(s) }}</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="m in MEDIDAS" :key="m.campo">
                            <th scope="row" class="pr-2 text-left font-medium text-slate-600 dark:text-slate-300">{{ m.label }}</th>
                            <td v-for="s in columnas" :key="s">
                                <input v-if="editable" v-model="pieza.sitios[s][m.campo]" type="number" step="1" :min="m.min" :max="m.max" :class="campo" :data-campo="`${m.campo}-${s}`" @keydown.enter.prevent="avanzar(m.campo, s)" @wheel="$event.target.blur()" :aria-label="`${m.label}, ${sitioLabel(s, numero)}`" />
                                <span v-else class="block text-center tabular-nums">{{ pieza.sitios[s][m.campo] ?? "—" }}</span>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row" class="pr-2 text-left font-medium text-slate-600 dark:text-slate-300" title="Nivel de inserción clínica: sondaje más recesión">NIC (mm)</th>
                            <td v-for="s in columnas" :key="s" class="h-9 text-center tabular-nums font-semibold text-odonto-deep dark:text-slate-100" :data-nic="s">{{ nic(pieza.estado, pieza.sitios[s].sondaje, pieza.sitios[s].recesion) ?? "—" }}</td>
                        </tr>
                        <tr v-for="h in HALLAZGOS" :key="h.campo">
                            <th scope="row" class="pr-2 text-left font-medium text-slate-600 dark:text-slate-300">
                                {{ h.label }}
                                <button v-if="editable && columnas.some((s) => pieza.sitios[s][h.campo] === null)" type="button" class="block min-h-[1.75rem] text-xs font-medium text-odonto-primary hover:underline dark:text-[#74C8C5]" @click="completarConNo(h.campo)">El resto: No</button>
                            </th>
                            <td v-for="s in columnas" :key="s" class="text-center">
                                <button v-if="editable" type="button" class="h-11 w-full min-w-[2.75rem] rounded-lg border text-sm font-semibold outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
                                    :class="pieza.sitios[s][h.campo] === true ? 'border-red-600 bg-red-50 text-red-700 dark:bg-red-950/50 dark:text-red-300' : pieza.sitios[s][h.campo] === false ? 'border-slate-400 text-slate-700 dark:text-slate-200' : 'border-dashed border-[var(--odonto-border)] text-slate-400'"
                                    :aria-label="`${h.label}, ${sitioLabel(s, numero)}: ${pieza.sitios[s][h.campo] === null ? 'no registrado' : triLabel(pieza.sitios[s][h.campo])}`"
                                    @click="pieza.sitios[s][h.campo] = siguienteTri(pieza.sitios[s][h.campo])">{{ triLabel(pieza.sitios[s][h.campo]) }}</button>
                                <span v-else>{{ triLabel(pieza.sitios[s][h.campo]) }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-if="editable" class="mt-1 text-xs text-slate-500 dark:text-slate-400">Vacío o «—» significa no registrado; 0 y «No» son datos. Recesión negativa: el margen está por encima del límite amelocementario. Con Enter pasás al sitio siguiente.</p>

            <div v-if="pieza.estado === 'presente'" class="mt-4 grid gap-3 sm:grid-cols-2">
                <label v-for="g in [{ k: 'movilidad', t: 'Movilidad' }, ...furcas.map((f) => ({ k: f, t: `Furcación ${FURCAS[f].toLowerCase()}` }))]" :key="g.k" class="flex items-center justify-between gap-3 text-sm text-slate-600 dark:text-slate-300">
                    {{ g.t }} (grado)
                    <select v-if="editable" v-model="pieza[g.k]" :class="campo" class="!w-28">
                        <option v-for="o in GRADOS" :key="String(o)" :value="o">{{ o ?? "—" }}</option>
                    </select>
                    <span v-else class="font-semibold tabular-nums">{{ pieza[g.k] ?? "—" }}</span>
                </label>
            </div>
            </div>
            <figure class="mx-auto w-44 lg:w-full">
                <PeriodontogramaGrafico :titulo="`Gráfico de la pieza ${numero}`" :piezas="{ [numero]: pieza }" :numeros="[numero]" />
                <figcaption v-if="editable" class="mt-1 text-center text-xs text-slate-500 dark:text-slate-400">Se actualiza al escribir</figcaption>
            </figure>
        </div>

        <div class="mt-4">
            <label :for="`nota-${numero}`" class="block text-xs text-slate-500 dark:text-slate-400 mb-1">Nota de la pieza</label>
            <InputText v-if="editable" :id="`nota-${numero}`" v-model="pieza.nota" maxlength="300" class="w-full" />
            <p v-else class="text-sm text-slate-600 dark:text-slate-300">{{ pieza.nota || "—" }}</p>
        </div>
    </section>
</template>

<script setup>
import { computed } from "vue";
import { route } from "ziggy-js";
import { Head, Link } from "@inertiajs/vue3";
import Message from "primevue/message";
import Tag from "primevue/tag";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppEmptyState from "@/Components/App/AppEmptyState.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import PeriodontogramaMapa from "@/Components/Clinica/PeriodontogramaMapa.vue";
import { ESTADO_EVALUACION, FURCAS, HALLAZGOS, aFormulario, comparar, fechaHora, proporcion, sitioLabel, triLabel } from "@/Composables/usePeriodontograma";

// Comparación de dos evaluaciones del mismo paciente. Solo muestra diferencias numéricas.
const props = defineProps({
    paciente: { type: Object, default: null },
    anterior: { type: Object, default: null },
    posterior: { type: Object, default: null },
    error: { type: String, default: null },
});
const nombre = computed(() => [props.paciente?.nombre, props.paciente?.apellido].filter(Boolean).join(" ") || `Paciente #${props.paciente?.id ?? ""}`);
const filas = computed(() => (props.anterior ? comparar(props.anterior.piezas, props.posterior.piezas) : []));
const graficos = computed(() => [["Anterior", props.anterior], ["Posterior", props.posterior]].map(([titulo, e]) => ({ titulo, e, piezas: aFormulario(e?.piezas) })));
const noFinal = computed(() => [props.anterior, props.posterior].some((e) => e && e.estado !== "final"));
const v = (x) => x ?? "—";
const signo = (d) => (d === null ? "—" : d > 0 ? `+${d}` : d);
const cambioLabel = (k) => (k === "estado" ? "Estado" : k === "movilidad" ? "Movilidad" : `Furcación ${FURCAS[k].toLowerCase()}`);
const RESUMEN = [["sangrado", "Sitios con sangrado"], ["placa", "Sitios con placa"], ["supuracion", "Sitios con supuración"]];
const enlace = "font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline";
</script>

<template>
    <Head :title="paciente ? `Comparar periodontogramas · ${nombre}` : 'Comparar periodontogramas'" />
    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-7xl">
            <nav class="mb-3 text-sm"><Link :href="paciente ? route('clinica.periodontograma.historial', paciente.id) : route('clinica.periodontograma')" :class="enlace"><i class="pi pi-arrow-left text-xs mr-1" aria-hidden="true"></i>Evaluaciones del paciente</Link></nav>
            <AppErrorState v-if="error" :kind="error" class="odonto-card" :message="error === 'not_found' ? 'Alguna de las evaluaciones no existe o no es de este paciente.' : error === 'forbidden' ? 'El periodontograma es solo para profesionales con permiso.' : ''" />
            <template v-else-if="anterior">
                <AppPageHeader :title="nombre" subtitle="Comparación de evaluaciones periodontales" icon="pi pi-arrows-h" />
                <Message v-if="noFinal" severity="warn" class="mb-4" :closable="false">Alguna de las evaluaciones está en borrador o anulada.</Message>

                <div class="odonto-card overflow-x-auto mb-4">
                    <table class="w-full min-w-[34rem] text-sm">
                        <thead><tr class="text-left"><th class="p-3"></th>
                            <th v-for="[t, e] in [['Anterior', anterior], ['Posterior', posterior]]" :key="t" class="p-3 align-top"><span class="block text-xs font-medium text-slate-500 dark:text-slate-400">{{ t }}</span><Link :href="route('clinica.periodontograma.evaluacion', e.id)" :class="enlace">{{ fechaHora(e.evaluado) }}</Link> <Tag :value="ESTADO_EVALUACION[e.estado].label" :severity="ESTADO_EVALUACION[e.estado].severity" class="!text-[10px]" /><span class="block text-xs font-normal text-slate-500 dark:text-slate-400">{{ e.profesional.nombre }}</span></th>
                        </tr></thead>
                        <tbody>
                            <tr class="border-t border-[var(--odonto-border)]"><th scope="row" class="p-3 text-left font-medium">Sondaje mayor</th><td v-for="e in [anterior, posterior]" :key="e.id" class="p-3 tabular-nums">{{ e.resumen.sondaje_max === null ? "No registrado" : `${e.resumen.sondaje_max} mm` }} <span class="text-xs text-slate-500">({{ e.resumen.sitios_sondados }} sitios)</span></td></tr>
                            <tr v-for="[k, t] in RESUMEN" :key="k" class="border-t border-[var(--odonto-border)]"><th scope="row" class="p-3 text-left font-medium">{{ t }}</th><td v-for="e in [anterior, posterior]" :key="e.id" class="p-3 tabular-nums">{{ proporcion(e.resumen[k]) }}</td></tr>
                        </tbody>
                    </table>
                </div>

                <template v-if="filas.length">
                    <section v-for="g in graficos" :key="g.titulo" class="odonto-card p-4 sm:p-5 mb-4" :data-grafico="g.titulo">
                        <h2 class="mb-2 text-base font-bold text-odonto-deep dark:text-slate-100">{{ g.titulo }} · {{ fechaHora(g.e.evaluado) }}</h2>
                        <PeriodontogramaMapa :piezas="g.piezas" :interactivo="false" :leyenda="g.titulo === 'Posterior'" />
                    </section>
                </template>

                <div class="odonto-card overflow-hidden">
                    <AppEmptyState v-if="!filas.length" icon="pi pi-chart-bar" title="Sin datos para comparar" message="Ninguna de las dos evaluaciones tiene mediciones." />
                    <div v-else class="overflow-x-auto">
                        <table class="w-full min-w-[52rem] text-sm text-odonto-deep dark:text-slate-200">
                            <thead class="text-xs text-slate-500 dark:text-slate-400">
                                <tr><th rowspan="2" class="p-2 text-left">Pieza</th><th rowspan="2" class="p-2 text-left">Sitio</th><th colspan="3" class="p-2">Sondaje (mm)</th><th colspan="3" class="p-2">NIC (mm)</th><th v-for="h in HALLAZGOS" :key="h.campo" rowspan="2" class="p-2">{{ h.label }}</th></tr>
                                <tr><template v-for="i in 2" :key="i"><th class="p-1 font-medium">Antes</th><th class="p-1 font-medium">Después</th><th class="p-1 font-medium">Dif.</th></template></tr>
                            </thead>
                            <tbody v-for="f in filas" :key="f.pieza" class="border-t-2 border-[var(--odonto-border)]" :data-pieza="f.pieza">
                                <tr v-if="f.cambios.length"><th class="p-2 text-left text-base">{{ f.pieza }}</th><td :colspan="10" class="p-2 text-slate-600 dark:text-slate-300"><span v-for="c in f.cambios" :key="c.campo" class="mr-5 inline-block">{{ cambioLabel(c.campo) }}: <b>{{ v(c.a) }} → {{ v(c.b) }}</b></span></td></tr>
                                <tr v-for="(s, i) in f.sitios" :key="s.sitio" class="border-t border-[var(--odonto-border)] text-center tabular-nums">
                                    <th class="p-2 text-left text-base">{{ i === 0 && !f.cambios.length ? f.pieza : "" }}</th>
                                    <td class="p-2 text-left">{{ sitioLabel(s.sitio, f.pieza) }}</td>
                                    <td class="p-2">{{ v(s.a.sondaje) }}</td><td class="p-2">{{ v(s.b.sondaje) }}</td><td class="p-2 font-bold">{{ signo(s.dSondaje) }}</td>
                                    <td class="p-2">{{ v(s.a.nic) }}</td><td class="p-2">{{ v(s.b.nic) }}</td><td class="p-2 font-bold">{{ signo(s.dNic) }}</td>
                                    <td v-for="h in HALLAZGOS" :key="h.campo" class="p-2 whitespace-nowrap">{{ triLabel(s.a[h.campo]) }} → {{ triLabel(s.b[h.campo]) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">«—» significa no registrado. La diferencia se calcula solo cuando ambas evaluaciones tienen el dato y no reemplaza la interpretación del profesional.</p>
            </template>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { computed, ref } from "vue";
import { route } from "ziggy-js";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import Button from "primevue/button";
import Checkbox from "primevue/checkbox";
import Dialog from "primevue/dialog";
import InputText from "primevue/inputtext";
import Message from "primevue/message";
import Tag from "primevue/tag";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppEmptyState from "@/Components/App/AppEmptyState.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";
import InputError from "@/Components/InputError.vue";
import { useFormLimpio } from "@/Composables/useFormLimpio";
import { ESTADO_EVALUACION, fechaHora, proporcion } from "@/Composables/usePeriodontograma";

const props = defineProps({
    paciente: { type: Object, default: null },
    evaluaciones: { type: Array, default: () => [] },
    esProfesional: { type: Boolean, default: false },
    consultaId: { type: Number, default: null },
    puedeEscribir: { type: Boolean, default: false },
    error: { type: String, default: null },
});
const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const errorPagina = computed(() => page.props.errors?.general ?? page.props.errors?.a ?? page.props.errors?.b ?? null);
const nombre = computed(() => [props.paciente?.nombre, props.paciente?.apellido].filter(Boolean).join(" ") || `Paciente #${props.paciente?.id ?? ""}`);
const puedeCrear = computed(() => props.puedeEscribir && props.esProfesional && props.paciente?.status !== "inactive");
const borradorPropio = computed(() => props.evaluaciones.find((e) => e.estado === "draft" && e.es_autor));

const dialogo = ref(false);
const form = useFormLimpio({ fecha: "", hora: "", consulta_id: null });
const abrir = () => {
    form.limpiar();
    const [fecha, hora] = new Intl.DateTimeFormat("sv-SE", { timeZone: "America/Asuncion", dateStyle: "short", timeStyle: "short" }).format(new Date()).split(" ");
    Object.assign(form, { fecha, hora, consulta_id: props.consultaId });
    dialogo.value = true;
};
const crear = () => form.post(route("clinica.periodontograma.crear", props.paciente.id), { preserveState: true });

const elegidas = ref([]);
const comparar = () => router.get(route("clinica.periodontograma.comparar", props.paciente.id), { a: elegidas.value[0], b: elegidas.value[1] });
const enlace = "font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline";
</script>

<template>
    <Head :title="paciente ? `Periodontograma · ${nombre}` : 'Periodontograma'" />
    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-6xl">
            <nav class="mb-3 flex flex-wrap gap-3 text-sm" aria-label="Secciones del paciente">
                <Link :href="route('clinica.periodontograma')" :class="enlace"><i class="pi pi-arrow-left text-xs mr-1" aria-hidden="true"></i>Periodontograma</Link>
                <Link v-if="paciente" :href="route('clinica.pacientes.show', paciente.id)" :class="enlace">Datos del paciente</Link>
            </nav>
            <AppErrorState v-if="error" :kind="error" class="odonto-card"
                :message="error === 'forbidden' ? 'El periodontograma es solo para profesionales con permiso.' : error === 'not_found' ? 'El paciente no existe en esta clínica.' : ''" />
            <template v-else-if="paciente">
                <AppPageHeader :title="nombre" :subtitle="`Periodontograma${paciente.numero_ficha ? ' · Ficha N.º ' + paciente.numero_ficha : ''}`" icon="pi pi-chart-bar">
                    <template #actions>
                        <AppHomeButton />
                        <Button v-if="evaluaciones.length > 1" label="Comparar" icon="pi pi-arrows-h" severity="secondary" outlined :disabled="elegidas.length !== 2" @click="comparar" />
                        <Button v-if="puedeCrear && !borradorPropio" label="Nueva evaluación" icon="pi pi-plus" @click="abrir" />
                        <Link v-else-if="puedeCrear" :href="route('clinica.periodontograma.evaluacion', borradorPropio.id)" class="p-button"><i class="pi pi-pencil mr-2" aria-hidden="true"></i>Continuar borrador</Link>
                    </template>
                </AppPageHeader>
                <Message v-if="flashSuccess" severity="success" class="mb-4">{{ flashSuccess }}</Message>
                <Message v-if="errorPagina && !dialogo" severity="error" class="mb-4">{{ errorPagina }}</Message>
                <Message v-if="puedeEscribir && !esProfesional" severity="info" class="mb-4" :closable="false">Para registrar un periodontograma tu cuenta debe estar vinculada a una ficha profesional activa. Se hace en Profesionales, con «Vincular mi cuenta», o lo hace la administración de la clínica.</Message>
                <Message v-if="paciente.status === 'inactive'" severity="info" class="mb-4" :closable="false">El paciente está inactivo: se puede consultar el historial, pero no crear evaluaciones.</Message>

                <div class="odonto-card overflow-hidden">
                    <AppEmptyState v-if="!evaluaciones.length" icon="pi pi-chart-bar" title="Sin evaluaciones periodontales" message="Todavía no se registró ninguna evaluación para este paciente." />
                    <template v-else>
                        <p v-if="evaluaciones.length > 1" class="px-4 py-3 text-sm text-slate-500 dark:text-slate-400 border-b border-[var(--odonto-border)]">Marcá dos evaluaciones para compararlas.</p>
                        <div class="relative overflow-x-auto">
                            <table class="w-full min-w-[44rem] text-sm">
                                <thead class="text-left text-xs text-slate-500 dark:text-slate-400"><tr>
                                    <th v-if="evaluaciones.length > 1" class="w-12 p-3"><span class="sr-only">Comparar</span></th>
                                    <th class="p-3">Fecha</th><th class="p-3">Profesional</th><th class="p-3">Estado</th><th class="p-3">Sondaje mayor</th><th class="p-3">Sangrado</th><th class="p-3">Placa</th><th class="p-3"><span class="sr-only">Acciones</span></th>
                                </tr></thead>
                                <tbody>
                                    <tr v-for="e in evaluaciones" :key="e.id" class="border-t border-[var(--odonto-border)]" :class="e.estado === 'voided' ? 'text-slate-400' : 'text-odonto-deep dark:text-slate-200'">
                                        <td v-if="evaluaciones.length > 1" class="p-3"><Checkbox v-model="elegidas" :value="e.id" :disabled="elegidas.length === 2 && !elegidas.includes(e.id)" :aria-label="`Comparar la evaluación del ${fechaHora(e.evaluado)}`" /></td>
                                        <td class="p-3 tabular-nums whitespace-nowrap"><Link :href="route('clinica.periodontograma.evaluacion', e.id)" :class="enlace">{{ fechaHora(e.evaluado) }}</Link></td>
                                        <td class="p-3">{{ e.profesional.nombre }}</td>
                                        <td class="p-3"><Tag :value="ESTADO_EVALUACION[e.estado].label" :severity="ESTADO_EVALUACION[e.estado].severity" /><p v-if="e.motivo_anulacion" class="mt-1 text-xs">{{ e.motivo_anulacion }}</p></td>
                                        <td class="p-3 tabular-nums">{{ e.resumen.sondaje_max === null ? "—" : `${e.resumen.sondaje_max} mm` }}</td>
                                        <td class="p-3 tabular-nums">{{ proporcion(e.resumen.sangrado) }}</td>
                                        <td class="p-3 tabular-nums">{{ proporcion(e.resumen.placa) }}</td>
                                        <td class="p-3 text-right whitespace-nowrap"><a :href="route('clinica.periodontograma.imprimir', e.id)" target="_blank" rel="noopener" :class="enlace">Imprimir</a></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        <Dialog v-model:visible="dialogo" modal header="Nueva evaluación periodontal" class="w-full max-w-md" :draggable="false">
            <form class="space-y-3" @submit.prevent="crear">
                <Message v-if="form.errors.general" severity="error">{{ form.errors.general }}</Message>
                <Message v-if="consultaId" severity="info" :closable="false">Se vincula a la consulta #{{ consultaId }}.</Message>
                <div class="grid grid-cols-2 gap-3">
                    <div><label for="np-fecha" class="block text-sm font-medium mb-1">Fecha</label><InputText id="np-fecha" v-model="form.fecha" type="date" class="w-full" /><InputError :message="form.errors.fecha" /></div>
                    <div><label for="np-hora" class="block text-sm font-medium mb-1">Hora</label><InputText id="np-hora" v-model="form.hora" type="time" class="w-full" /><InputError :message="form.errors.hora" /></div>
                </div>
                <p class="text-sm text-slate-500 dark:text-slate-400">Empieza vacía: no se copian datos del odontograma ni de evaluaciones anteriores.</p>
                <div class="flex justify-end gap-2">
                    <Button type="button" label="Cancelar" text severity="secondary" @click="dialogo = false" />
                    <Button type="submit" label="Crear borrador" :loading="form.processing" />
                </div>
            </form>
        </Dialog>
    </AuthenticatedLayout>
</template>

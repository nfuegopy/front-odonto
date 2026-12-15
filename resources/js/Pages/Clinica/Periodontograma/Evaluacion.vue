<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { route } from "ziggy-js";
import { Head, Link, router, useForm, usePage } from "@inertiajs/vue3";
import { useConfirm } from "primevue/useconfirm";
import Button from "primevue/button";
import Dialog from "primevue/dialog";
import InputText from "primevue/inputtext";
import Message from "primevue/message";
import Tag from "primevue/tag";
import Textarea from "primevue/textarea";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";
import InputError from "@/Components/InputError.vue";
import PeriodontogramaMapa from "@/Components/Clinica/PeriodontogramaMapa.vue";
import PeriodontogramaPieza from "@/Components/Clinica/PeriodontogramaPieza.vue";
import { useFormLimpio } from "@/Composables/useFormLimpio";
import { ESTADO_EVALUACION, aFormulario, aPiezas, fechaHora, primerError, proporcion } from "@/Composables/usePeriodontograma";

// Evaluación periodontal. Borrador editable por su autor; finalizada o anulada, solo lectura.
const props = defineProps({
    paciente: { type: Object, default: null },
    evaluacion: { type: Object, default: null },
    puedeEscribir: { type: Boolean, default: false },
    error: { type: String, default: null },
});
const page = usePage();
const confirm = useConfirm();
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const nombre = computed(() => [props.paciente?.nombre, props.paciente?.apellido].filter(Boolean).join(" ") || `Paciente #${props.paciente?.id ?? ""}`);
const esAutor = computed(() => props.puedeEscribir && !!props.evaluacion?.es_autor);
const editable = computed(() => esAutor.value && props.evaluacion.estado === "draft");

const datos = reactive({ fecha: "", hora: "", observaciones: "", piezas: aFormulario() });
const seleccion = ref(18);
const panel = ref(null);
/** El editor está debajo del mapa: al tocar una pieza se lo trae a la vista. */
const editor = ref(null);
const elegir = (n, sitio = null) => {
    seleccion.value = n;
    panel.value?.scrollIntoView({ behavior: "smooth", block: "start" });
    if (sitio) editor.value?.enfocar(sitio);
};
const firma = () => JSON.stringify([datos.fecha, datos.hora, datos.observaciones, aPiezas(datos.piezas)]);
const guardado = ref("");
// Versión sobre la que se escribió. Tras un conflicto no se actualiza sola: si lo hiciera, el
// siguiente guardado pisaría los cambios de la otra pantalla.
const version = ref(null);
/** Al abrir y después de cada operación exitosa. Un error conserva lo escrito. */
const cargar = () => {
    const e = props.evaluacion;
    if (!e) return;
    Object.assign(datos, { fecha: e.evaluado.fecha, hora: e.evaluado.hora, observaciones: e.observaciones ?? "", piezas: aFormulario(e.piezas) });
    guardado.value = firma();
    version.value = e.version;
};
cargar();
const pendiente = computed(() => editable.value && firma() !== guardado.value);

const form = useForm({});
const aviso = ref(null);
const enviarErrores = computed(() => aviso.value ?? form.errors.general ?? Object.entries(form.errors).find(([k]) => !["fecha", "hora", "observaciones"].includes(k))?.[1] ?? null);
const guardar = (despues) => {
    const malo = primerError(datos.piezas);
    aviso.value = malo?.mensaje ?? null;
    if (malo) return (seleccion.value = malo.pieza);
    form.transform(() => ({ version: version.value, fecha: datos.fecha, hora: datos.hora, observaciones: datos.observaciones || null, piezas: aPiezas(datos.piezas) }))
        .put(route("clinica.periodontograma.guardar", props.evaluacion.id), { preserveScroll: true, preserveState: true, onSuccess: () => { cargar(); despues?.(); } });
};
const cerrar = () =>
    form.transform(() => ({ version: version.value })).post(route("clinica.periodontograma.finalizar", props.evaluacion.id), { preserveScroll: true, preserveState: true, onSuccess: cargar });
const finalizar = () =>
    confirm.require({
        header: "Finalizar evaluación",
        message: "Una evaluación finalizada no se puede modificar. Si tiene un error, solo se puede anular con un motivo.",
        icon: "pi pi-lock",
        rejectProps: { label: "Seguir editando", severity: "secondary", text: true },
        acceptProps: { label: "Finalizar" },
        accept: () => (pendiente.value ? guardar(cerrar) : cerrar()),
    });

const dlgAnular = ref(false);
const aForm = useFormLimpio({ motivo: "" });
const abrirAnular = () => {
    aForm.limpiar();
    dlgAnular.value = true;
};
const anular = () => aForm.post(route("clinica.periodontograma.anular", props.evaluacion.id), { preserveScroll: true, preserveState: true, onSuccess: () => { cargar(); dlgAnular.value = false; } });

// Evita perder mediciones al salir con cambios sin guardar.
const alCerrar = (e) => pendiente.value && e.preventDefault();
let soltar = null;
onMounted(() => {
    window.addEventListener("beforeunload", alCerrar);
    soltar = router.on("before", (e) => {
        if (e.detail.visit.method !== "get" || !pendiente.value) return;
        if (!window.confirm("Hay cambios sin guardar en esta evaluación. ¿Salir igual?")) e.preventDefault();
    });
});
onBeforeUnmount(() => {
    window.removeEventListener("beforeunload", alCerrar);
    soltar?.();
});
const enlace = "font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline";
</script>

<template>
    <Head :title="paciente ? `Periodontograma · ${nombre}` : 'Periodontograma'" />
    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-7xl">
            <nav class="mb-3 flex flex-wrap gap-3 text-sm" aria-label="Secciones del periodontograma">
                <Link v-if="evaluacion" :href="route('clinica.periodontograma.historial', evaluacion.paciente_id)" :class="enlace"><i class="pi pi-arrow-left text-xs mr-1" aria-hidden="true"></i>Evaluaciones del paciente</Link>
                <Link v-else :href="route('clinica.periodontograma')" :class="enlace"><i class="pi pi-arrow-left text-xs mr-1" aria-hidden="true"></i>Periodontograma</Link>
                <Link v-if="evaluacion" :href="route('clinica.pacientes.show', evaluacion.paciente_id)" :class="enlace">Datos del paciente</Link>
            </nav>

            <AppErrorState v-if="error" :kind="error" class="odonto-card"
                :message="error === 'forbidden' ? 'El periodontograma es solo para profesionales con permiso.' : error === 'not_found' ? 'La evaluación no existe en esta clínica.' : ''" />

            <template v-else-if="evaluacion">
                <AppPageHeader :title="nombre" :subtitle="`Periodontograma${paciente?.numero_ficha ? ' · Ficha N.º ' + paciente.numero_ficha : ''}`" icon="pi pi-chart-bar">
                    <template #actions>
                        <AppHomeButton />
                    </template>
                </AppPageHeader>

                <div class="sticky top-0 z-20 -mx-2 mb-4 flex flex-wrap items-center gap-2 rounded-xl bg-[var(--odonto-bg)] px-2 py-2">
                    <a :href="route('clinica.periodontograma.imprimir', evaluacion.id)" target="_blank" rel="noopener" class="p-button p-button-outlined"><i class="pi pi-print mr-2" aria-hidden="true"></i>Imprimir / PDF</a>
                    <Button v-if="esAutor && evaluacion.estado !== 'voided'" label="Anular" icon="pi pi-ban" severity="danger" outlined @click="abrirAnular" />
                    <template v-if="editable">
                        <Button label="Finalizar" icon="pi pi-lock" severity="secondary" :disabled="form.processing" @click="finalizar" />
                        <Button label="Guardar borrador" icon="pi pi-save" :loading="form.processing" :disabled="!pendiente" @click="guardar()" />
                    </template>
                    <span v-if="pendiente" class="text-sm font-medium text-amber-700 dark:text-amber-400" role="status">Cambios sin guardar</span>
                    <Message v-if="enviarErrores" severity="error" class="basis-full">{{ enviarErrores }}</Message>
                    <Message v-else-if="flashSuccess && !pendiente" severity="success" class="basis-full">{{ flashSuccess }}</Message>
                </div>

                <Message v-if="evaluacion.estado === 'voided'" severity="warn" class="mb-4" :closable="false">Evaluación anulada el {{ fechaHora(evaluacion.anulado) }}. Motivo: {{ evaluacion.motivo_anulacion }}</Message>
                <Message v-if="evaluacion.estado === 'draft' && !editable" severity="info" class="mb-4" :closable="false">Borrador de otro profesional: solo lectura.</Message>

                <section class="odonto-card p-4 sm:p-5 mb-4 flex flex-wrap items-end gap-x-6 gap-y-3 text-sm">
                    <div><span class="block text-xs text-slate-500 dark:text-slate-400">Estado</span><Tag :value="ESTADO_EVALUACION[evaluacion.estado].label" :severity="ESTADO_EVALUACION[evaluacion.estado].severity" /></div>
                    <div><span class="block text-xs text-slate-500 dark:text-slate-400">Profesional</span><span class="font-semibold text-odonto-deep dark:text-slate-100">{{ evaluacion.profesional.nombre }}</span></div>
                    <template v-if="editable">
                        <div><label for="pe-fecha" class="block text-xs text-slate-500 dark:text-slate-400">Fecha</label><InputText id="pe-fecha" v-model="datos.fecha" type="date" /><InputError :message="form.errors.fecha" /></div>
                        <div><label for="pe-hora" class="block text-xs text-slate-500 dark:text-slate-400">Hora</label><InputText id="pe-hora" v-model="datos.hora" type="time" /><InputError :message="form.errors.hora" /></div>
                    </template>
                    <div v-else><span class="block text-xs text-slate-500 dark:text-slate-400">Fecha y hora</span>{{ fechaHora(evaluacion.evaluado) }}</div>
                    <div v-if="evaluacion.consulta_id"><span class="block text-xs text-slate-500 dark:text-slate-400">Consulta</span>#{{ evaluacion.consulta_id }}</div>
                </section>

                <section class="odonto-card p-4 sm:p-5 mb-4">
                    <p v-if="editable" class="mb-3 text-sm text-slate-600 dark:text-slate-300">Tocá una pieza, o uno de sus sitios, para registrar sus mediciones.</p>
                    <PeriodontogramaMapa :piezas="datos.piezas" :selected="seleccion" @select="elegir" />
                    <dl class="mt-4 flex flex-wrap gap-x-8 gap-y-2 border-t border-[var(--odonto-border)] pt-3 text-sm">
                        <div><dt class="text-xs text-slate-500 dark:text-slate-400">Sitios sondados</dt><dd class="font-semibold">{{ evaluacion.resumen.sitios_sondados }}</dd></div>
                        <div><dt class="text-xs text-slate-500 dark:text-slate-400">Sondaje mayor</dt><dd class="font-semibold">{{ evaluacion.resumen.sondaje_max === null ? "No registrado" : `${evaluacion.resumen.sondaje_max} mm` }}</dd></div>
                        <div v-for="[k, t] in [['sangrado', 'Sitios con sangrado'], ['placa', 'Sitios con placa'], ['supuracion', 'Sitios con supuración']]" :key="k"><dt class="text-xs text-slate-500 dark:text-slate-400">{{ t }}</dt><dd class="font-semibold">{{ proporcion(evaluacion.resumen[k]) }}</dd></div>
                    </dl>
                    <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Resumen de lo último guardado, calculado solo sobre sitios registrados.</p>
                </section>

                <div ref="panel" class="scroll-mt-20 grid grid-cols-1 xl:grid-cols-3 gap-4">
                    <PeriodontogramaPieza ref="editor" class="xl:col-span-2" :numero="seleccion" :pieza="datos.piezas[seleccion]" :editable="editable" @ir="seleccion = $event" />
                    <section class="odonto-card p-4 sm:p-5 h-fit">
                        <label for="pe-obs" class="block text-sm font-semibold text-odonto-deep dark:text-slate-100 mb-2">Observaciones</label>
                        <Textarea v-if="editable" id="pe-obs" v-model="datos.observaciones" rows="6" maxlength="4000" class="w-full" />
                        <p v-else class="text-sm whitespace-pre-line text-slate-600 dark:text-slate-300">{{ evaluacion.observaciones || "Sin observaciones." }}</p>
                        <InputError :message="form.errors.observaciones" />
                    </section>
                </div>
            </template>
        </div>

        <Dialog v-model:visible="dlgAnular" modal header="Anular evaluación" class="w-full max-w-md" :draggable="false">
            <form class="space-y-3" @submit.prevent="anular">
                <Message v-if="aForm.errors.general" severity="error">{{ aForm.errors.general }}</Message>
                <p class="text-sm text-slate-600 dark:text-slate-300">La evaluación no se borra: queda en el historial como anulada.<span v-if="pendiente"> Los cambios sin guardar se pierden.</span></p>
                <label for="pe-motivo" class="block text-sm font-medium">Motivo</label>
                <InputText id="pe-motivo" v-model="aForm.motivo" maxlength="300" class="w-full" autofocus />
                <InputError :message="aForm.errors.motivo" />
                <div class="flex justify-end gap-2">
                    <Button type="button" label="Cancelar" text severity="secondary" @click="dlgAnular = false" />
                    <Button type="submit" label="Anular evaluación" severity="danger" :loading="aForm.processing" :disabled="!aForm.motivo.trim()" />
                </div>
            </form>
        </Dialog>
    </AuthenticatedLayout>
</template>

<script setup>
import { computed, nextTick, onMounted, ref } from "vue";
import { route } from "ziggy-js";
import { Head, Link, router, useForm, usePage } from "@inertiajs/vue3";
import Button from "primevue/button";
import Checkbox from "primevue/checkbox";
import Dialog from "primevue/dialog";
import InputText from "primevue/inputtext";
import Message from "primevue/message";
import Select from "primevue/select";
import Tag from "primevue/tag";
import Textarea from "primevue/textarea";
import { useFormLimpio } from "@/Composables/useFormLimpio";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppEmptyState from "@/Components/App/AppEmptyState.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";
import InputError from "@/Components/InputError.vue";
import { CONDICIONES, CONSULTA_STATUS, condicionLabel, edad } from "@/Composables/useClinic";

// V4 — Ficha clínica (dato clínico). La API decide quién lee y quién escribe; solo el
// profesional responsable edita, completa o anula su consulta. Fechas ya en hora de Paraguay.
const props = defineProps({
    ficha: { type: Object, default: null },
    turnoSugerido: { type: Number, default: null },
    consultaResaltada: { type: Number, default: null },
    puedeEscribir: { type: Boolean, default: false },
    error: { type: String, default: null },
});

const page = usePage();
const dental = computed(() => page.props.clinic?.current?.dentistry !== false);
const perio = (permiso) => dental.value && (page.props.clinic?.current?.permissions ?? []).includes(`clinic.periodontogram.${permiso}`);
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const accionError = computed(() => page.props.errors?.general ?? null);
const p = computed(() => props.ficha?.paciente ?? {});
const ant = computed(() => props.ficha?.antecedentes ?? null);
const consultas = computed(() => props.ficha?.consultas ?? []);
const esProfesional = computed(() => !!props.ficha?.profesional_propio);
const fechaLarga = (f) => (f ? f.split("-").reverse().join("/") : "");
// Alertas visibles antes de atender (condiciones con riesgo en procedimientos).
const ALERTA = ["anticoagulantes", "coagulopatia", "alergia_anestesia", "alergia_penicilina", "embarazo", "cardiopatia", "bifosfonatos", "inmunosupresion"];
const alertas = computed(() => (ant.value?.condiciones ?? []).filter((c) => ALERTA.includes(c)));

// --- Antecedentes --------------------------------------------------------------------
const dlgAnt = ref(false);
const antForm = useForm({ condiciones: [], alergias: "", medicacion: "", otros: "" });
const abrirAnt = () => {
    antForm.clearErrors();
    Object.assign(antForm, {
        condiciones: [...(ant.value?.condiciones ?? [])],
        alergias: ant.value?.alergias ?? "",
        medicacion: ant.value?.medicacion ?? "",
        otros: ant.value?.otros ?? "",
    });
    dlgAnt.value = true;
};
const guardarAnt = () =>
    antForm.post(route("clinica.pacientes.ficha.antecedentes", p.value.id), { preserveScroll: true, preserveState: true, onSuccess: () => (dlgAnt.value = false) });

// --- Consultas -----------------------------------------------------------------------
const dlgConsulta = ref(false);
const editando = ref(null);
const cForm = useForm({ motivo: "", turno_id: null, evolucion: "", observaciones: "" });
const turnosOpc = computed(() => (props.ficha?.turnos_atendibles ?? []).map((t) => ({ id: t.id, etiqueta: `${fechaLarga(t.fecha)} ${t.hora}` })));
const nuevaConsulta = (turnoId = null) => {
    editando.value = null;
    cForm.clearErrors();
    Object.assign(cForm, { motivo: "", turno_id: turnoId, evolucion: "", observaciones: "" });
    dlgConsulta.value = true;
};
const editarConsulta = (c) => {
    editando.value = c;
    cForm.clearErrors();
    Object.assign(cForm, { motivo: c.motivo, turno_id: c.turno_id, evolucion: c.evolucion ?? "", observaciones: c.observaciones ?? "" });
    dlgConsulta.value = true;
};
const guardarConsulta = () => {
    const opts = { preserveScroll: true, preserveState: true, onSuccess: () => (dlgConsulta.value = false) };
    if (editando.value) cForm.transform((d) => ({ motivo: d.motivo, evolucion: d.evolucion, observaciones: d.observaciones })).patch(route("clinica.consultas.update", editando.value.id), opts);
    else cForm.transform((d) => ({ ...d, turno_id: d.turno_id || undefined })).post(route("clinica.pacientes.consultas.store", p.value.id), opts);
};
const completar = (c) => router.post(route("clinica.consultas.completar", c.id), {}, { preserveScroll: true, preserveState: true });

const dlgAnular = ref(false);
const anularForm = useFormLimpio({ motivo: "" });
const anulando = ref(null);
const abrirAnular = (c) => { anulando.value = c; anularForm.limpiar(); dlgAnular.value = true; };
const anular = () => anularForm.post(route("clinica.consultas.anular", anulando.value.id), { preserveScroll: true, preserveState: true, onSuccess: () => (dlgAnular.value = false) });

// Desde la agenda: "Atender" abre la consulta con el turno elegido; "Ver consulta" (o un
// turno que ya tiene consulta) resalta la consulta existente en lugar de abrir otra.
const consultaDelTurno = computed(() => (props.turnoSugerido ? consultas.value.find((c) => c.turno_id === props.turnoSugerido) ?? null : null));
const resaltada = computed(() => props.consultaResaltada ?? consultaDelTurno.value?.id ?? null);
const avisoTurnoAtendido = computed(() => !!consultaDelTurno.value && !props.consultaResaltada);
onMounted(async () => {
    if (resaltada.value) {
        await nextTick();
        document.getElementById(`consulta-${resaltada.value}`)?.scrollIntoView({ block: "center" });
        return;
    }
    if (props.turnoSugerido && props.puedeEscribir && esProfesional.value && turnosOpc.value.some((t) => t.id === props.turnoSugerido))
        nuevaConsulta(props.turnoSugerido);
});
</script>

<template>
    <Head :title="ficha ? `Ficha clínica · ${p.nombre} ${p.apellido}` : 'Ficha clínica'" />

    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-5xl">
            <div class="mb-3 flex flex-wrap gap-3 text-sm">
                <Link :href="route('clinica.pacientes.index')" class="font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline"><i class="pi pi-arrow-left text-xs mr-1" aria-hidden="true"></i>Pacientes</Link>
                <Link v-if="ficha" :href="route('clinica.pacientes.show', p.id)" class="font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline">Datos del paciente</Link>
                <Link v-if="ficha && dental" :href="route('clinica.pacientes.odontograma', p.id)" class="font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline">Odontograma</Link>
                <Link v-if="ficha && perio('read')" :href="route('clinica.periodontograma.historial', p.id)" class="font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline">Periodontograma</Link>
                <Link v-if="ficha && dental" :href="route('clinica.pacientes.tratamientos', p.id)" class="font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline">Diagnósticos y tratamientos</Link>
            </div>

            <AppErrorState v-if="error" :kind="error" class="odonto-card"
                :message="error === 'forbidden' ? 'La ficha clínica es solo para profesionales con permiso clínico.' : (error === 'not_found' ? 'El paciente no existe en esta clínica.' : '')" />

            <template v-else-if="ficha">
                <AppPageHeader :title="`${p.nombre} ${p.apellido}`" :subtitle="`Ficha clínica · N.º ${p.numero_ficha}${p.fecha_nacimiento ? ' · ' + edad(p.fecha_nacimiento) + ' años' : ''}`" icon="pi pi-file-edit">
                    <template #actions>
                        <AppHomeButton />
                        <Button v-if="puedeEscribir && esProfesional && p.status === 'active'" label="Nueva consulta" icon="pi pi-plus" @click="nuevaConsulta()" />
                    </template>
                </AppPageHeader>

                <Message v-if="flashSuccess" severity="success" class="mb-4">{{ flashSuccess }}</Message>
                <Message v-if="avisoTurnoAtendido" severity="info" class="mb-4" :closable="false">Este turno ya tiene una consulta registrada: se muestra resaltada abajo.</Message>
                <Message v-if="accionError && !dlgConsulta && !dlgAnt && !dlgAnular" severity="error" class="mb-4">{{ accionError }}</Message>
                <Message v-if="alertas.length || ant?.alergias" severity="warn" class="mb-4" :closable="false">
                    <strong>Atención:</strong>&nbsp;
                    <span v-if="alertas.length">{{ alertas.map(condicionLabel).join(" · ") }}</span>
                    <span v-if="ant?.alergias">{{ alertas.length ? " · " : "" }}Alergias: {{ ant.alergias }}</span>
                </Message>
                <Message v-if="puedeEscribir && !esProfesional" severity="info" class="mb-4" :closable="false">
                    Para registrar consultas tu cuenta debe estar vinculada a una ficha profesional activa.
                </Message>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                    <!-- Antecedentes -->
                    <section class="odonto-card p-5 h-fit">
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-sm font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wide">Antecedentes</h2>
                            <Button v-if="puedeEscribir" icon="pi pi-pencil" text rounded size="small" aria-label="Editar antecedentes" v-tooltip.top="'Editar antecedentes'" @click="abrirAnt" />
                        </div>
                        <p v-if="!ant" class="text-sm text-slate-400">Sin antecedentes registrados.</p>
                        <template v-else>
                            <div class="flex flex-wrap gap-1 mb-3">
                                <Tag v-for="c in ant.condiciones" :key="c" :value="condicionLabel(c)" :severity="ALERTA.includes(c) ? 'warn' : 'secondary'" />
                                <span v-if="!ant.condiciones.length" class="text-sm text-slate-400">Sin condiciones marcadas.</span>
                            </div>
                            <dl class="space-y-2 text-sm">
                                <div><dt class="text-xs text-slate-400">Alergias</dt><dd class="text-slate-700 dark:text-slate-200 whitespace-pre-line">{{ ant.alergias || "—" }}</dd></div>
                                <div><dt class="text-xs text-slate-400">Medicación actual</dt><dd class="text-slate-700 dark:text-slate-200 whitespace-pre-line">{{ ant.medicacion || "—" }}</dd></div>
                                <div><dt class="text-xs text-slate-400">Otros antecedentes</dt><dd class="text-slate-700 dark:text-slate-200 whitespace-pre-line">{{ ant.otros || "—" }}</dd></div>
                            </dl>
                        </template>
                    </section>

                    <!-- Historial de consultas -->
                    <section class="lg:col-span-2 odonto-card p-5">
                        <h2 class="text-sm font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wide mb-3">Consultas</h2>
                        <AppEmptyState v-if="!consultas.length" icon="pi pi-file" title="Sin consultas registradas" :message="puedeEscribir && esProfesional ? 'Registrá la primera consulta con Nueva consulta.' : ''" />
                        <ol v-else class="relative border-l border-slate-200 dark:border-[#263041] ml-2 space-y-5">
                            <li v-for="c in consultas" :key="c.id" :id="`consulta-${c.id}`" class="ml-4 rounded-lg"
                                :class="resaltada === c.id ? 'ring-2 ring-teal-400 dark:ring-teal-600 p-2 -ml-0' : ''" :aria-current="resaltada === c.id ? 'true' : undefined">
                                <span class="absolute -left-1.5 mt-1.5 w-3 h-3 rounded-full" :class="c.status === 'completed' ? 'bg-odonto-primary' : c.status === 'voided' ? 'bg-slate-400' : 'bg-amber-400'" aria-hidden="true"></span>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-sm text-slate-500">{{ fechaLarga(c.fecha) }} {{ c.hora }}</span>
                                    <Tag :value="CONSULTA_STATUS[c.status]?.label" :severity="CONSULTA_STATUS[c.status]?.severity" class="!text-[10px]" />
                                    <span class="text-xs text-slate-400">{{ c.profesional?.nombre }}</span>
                                    <span v-if="c.turno_id" class="text-xs text-slate-400"><i class="pi pi-calendar text-[10px]" aria-hidden="true"></i> desde turno</span>
                                </div>
                                <p class="mt-1 font-medium text-slate-700 dark:text-slate-200" :class="c.status === 'voided' ? 'line-through' : ''">{{ c.motivo }}</p>
                                <p v-if="c.evolucion" class="mt-1 text-sm text-slate-600 dark:text-slate-300 whitespace-pre-line"><span class="text-xs text-slate-400">Evolución: </span>{{ c.evolucion }}</p>
                                <p v-if="c.observaciones" class="mt-1 text-sm text-slate-600 dark:text-slate-300 whitespace-pre-line"><span class="text-xs text-slate-400">Observaciones: </span>{{ c.observaciones }}</p>
                                <p v-if="c.status === 'voided'" class="mt-1 text-xs text-slate-400">Anulada: {{ c.void_reason }}</p>
                                <div v-if="puedeEscribir && c.es_autor && c.status !== 'voided'" class="flex flex-wrap gap-1 mt-2">
                                    <template v-if="c.status === 'in_progress'">
                                        <Button label="Editar" icon="pi pi-pencil" text size="small" @click="editarConsulta(c)" />
                                        <Button label="Completar" icon="pi pi-check" text size="small" @click="completar(c)" />
                                        <Link v-if="dental" :href="route('clinica.pacientes.odontograma', { paciente: p.id, consulta: c.id })" class="p-button p-button-text p-button-sm"><i class="pi pi-th-large mr-1" aria-hidden="true"></i>Odontograma</Link>
                                        <Link v-if="perio('write')" :href="route('clinica.periodontograma.historial', { paciente: p.id, consulta: c.id })" class="p-button p-button-text p-button-sm"><i class="pi pi-chart-bar mr-1" aria-hidden="true"></i>Periodontograma</Link>
                                        <Link v-if="dental" :href="route('clinica.pacientes.tratamientos', { paciente: p.id, consulta: c.id })" class="p-button p-button-text p-button-sm"><i class="pi pi-list-check mr-1" aria-hidden="true"></i>Tratamientos</Link>
                                    </template>
                                    <Button label="Anular" icon="pi pi-ban" text size="small" severity="secondary" @click="abrirAnular(c)" />
                                </div>
                            </li>
                        </ol>
                    </section>
                </div>
            </template>
        </div>

        <!-- Antecedentes -->
        <Dialog v-model:visible="dlgAnt" modal header="Antecedentes odontológicos" class="w-full max-w-2xl" :draggable="false">
            <form class="space-y-4" @submit.prevent="guardarAnt">
                <Message v-if="antForm.errors.general" severity="error">{{ antForm.errors.general }}</Message>
                <fieldset>
                    <legend class="text-sm font-medium text-slate-600 dark:text-slate-300 mb-2">Condiciones relevantes</legend>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <label v-for="c in CONDICIONES" :key="c.value" class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-200">
                            <Checkbox v-model="antForm.condiciones" :value="c.value" :input-id="`cond-${c.value}`" />
                            {{ c.label }}
                        </label>
                    </div>
                </fieldset>
                <div>
                    <label for="a-alergias" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Alergias</label>
                    <Textarea id="a-alergias" v-model="antForm.alergias" rows="2" class="w-full" maxlength="2000" />
                </div>
                <div>
                    <label for="a-med" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Medicación actual</label>
                    <Textarea id="a-med" v-model="antForm.medicacion" rows="2" class="w-full" maxlength="2000" />
                </div>
                <div>
                    <label for="a-otros" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Otros antecedentes</label>
                    <Textarea id="a-otros" v-model="antForm.otros" rows="3" class="w-full" maxlength="4000" />
                </div>
                <div class="flex justify-end gap-2">
                    <Button label="Cancelar" severity="secondary" text @click="dlgAnt = false" />
                    <Button type="submit" label="Guardar antecedentes" icon="pi pi-check" :loading="antForm.processing" />
                </div>
            </form>
        </Dialog>

        <!-- Consulta -->
        <Dialog v-model:visible="dlgConsulta" modal :header="editando ? 'Editar consulta' : 'Nueva consulta'" class="w-full max-w-2xl" :draggable="false">
            <form class="space-y-4" @submit.prevent="guardarConsulta">
                <Message v-if="cForm.errors.general" severity="error">{{ cForm.errors.general }}</Message>
                <div v-if="!editando && turnosOpc.length">
                    <label for="c-turno" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Turno atendido</label>
                    <Select input-id="c-turno" v-model="cForm.turno_id" :options="turnosOpc" option-label="etiqueta" option-value="id" class="w-full" placeholder="Sin turno (consulta espontánea)" show-clear />
                </div>
                <div>
                    <label for="c-motivo" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Motivo de consulta *</label>
                    <InputText id="c-motivo" v-model="cForm.motivo" class="w-full" maxlength="300" />
                    <InputError :message="cForm.errors.motivo" class="mt-1" />
                </div>
                <div>
                    <label for="c-evol" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Evolución</label>
                    <Textarea id="c-evol" v-model="cForm.evolucion" rows="5" class="w-full" maxlength="10000" />
                    <p class="text-xs text-slate-400 mt-1">Obligatoria para completar la consulta.</p>
                </div>
                <div>
                    <label for="c-obs" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Observaciones</label>
                    <Textarea id="c-obs" v-model="cForm.observaciones" rows="3" class="w-full" maxlength="5000" />
                </div>
                <p class="text-xs text-slate-400">La consulta queda "En curso" hasta que la completes; una consulta completada no se puede modificar.</p>
                <div class="flex justify-end gap-2">
                    <Button label="Cancelar" severity="secondary" text @click="dlgConsulta = false" />
                    <Button type="submit" :label="editando ? 'Guardar cambios' : 'Registrar consulta'" icon="pi pi-check" :loading="cForm.processing" />
                </div>
            </form>
        </Dialog>

        <!-- Anular -->
        <Dialog v-model:visible="dlgAnular" modal header="Anular consulta" class="w-full max-w-md" :draggable="false">
            <form class="space-y-4" @submit.prevent="anular">
                <Message v-if="anularForm.errors.general" severity="error">{{ anularForm.errors.general }}</Message>
                <p class="text-sm text-slate-600 dark:text-slate-300">La consulta queda en el historial marcada como anulada. Indicá el motivo.</p>
                <InputText v-model="anularForm.motivo" class="w-full" maxlength="300" placeholder="Motivo de la anulación" aria-label="Motivo de la anulación" />
                <InputError :message="anularForm.errors.motivo" />
                <div class="flex justify-end gap-2">
                    <Button label="Volver" severity="secondary" text @click="dlgAnular = false" />
                    <Button type="submit" label="Anular" severity="danger" :loading="anularForm.processing" />
                </div>
            </form>
        </Dialog>
    </AuthenticatedLayout>
</template>

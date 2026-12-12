<script setup>
import { computed, ref, watch } from "vue";
import { route } from "ziggy-js";
import { Head, Link, router, useForm, usePage } from "@inertiajs/vue3";
import axios from "axios";
import Button from "primevue/button";
import Dialog from "primevue/dialog";
import InputText from "primevue/inputtext";
import Message from "primevue/message";
import Select from "primevue/select";
import SelectButton from "primevue/selectbutton";
import Tag from "primevue/tag";
import { useFormLimpio } from "@/Composables/useFormLimpio";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppEmptyState from "@/Components/App/AppEmptyState.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";
import Checkbox from "primevue/checkbox";
import InputError from "@/Components/InputError.vue";
import { APPOINTMENT_STATUS, especialidadLabel, useClinic } from "@/Composables/useClinic";

// V3 — Agenda. Fechas y horas llegan ya convertidas a hora de Paraguay por el servidor
// (PHP); esta pantalla no convierte zonas horarias. La API impide superposiciones.
const props = defineProps({
    vista: { type: String, default: "dia" },
    fecha: { type: String, required: true },
    hoy: { type: String, required: true },
    dias: { type: Array, default: () => [] },
    anterior: { type: String, required: true },
    siguiente: { type: String, required: true },
    profesionalId: { type: Number, default: null },
    profesionales: { type: Array, default: () => [] },
    turnos: { type: Array, default: () => [] },
    duraciones: { type: Array, default: () => [30] },
    puedeEditar: { type: Boolean, default: false },
    puedeConfigurar: { type: Boolean, default: false },
    alcance: { type: Object, default: null }, // { tipo: clinica|propio|sin_ficha, profesional }
    puedeExcepciones: { type: Boolean, default: false },
    configuracion: { type: Object, default: () => ({ default_duration_min: 30, slot_step_min: 15, configured: false }) },
    error: { type: String, default: null },
});
const propia = computed(() => props.alcance?.tipo === "propio");
const sinFicha = computed(() => props.alcance?.tipo === "sin_ficha");
// Multirrol (p. ej. dentist + clinic_admin): toda la agenda y además su ficha propia.
const fichaPropia = computed(() => (props.alcance?.tipo === "clinica" ? props.alcance?.profesional ?? null : null));
// V4: "Atender" en los turnos de su propia ficha (la API valida autoría y permiso).
const idPropio = computed(() => props.alcance?.profesional?.id ?? null);
// Un turno que ya tiene consulta muestra "Ver consulta" (no se abre una segunda consulta).
const puedeAtender = (t) => !t.consulta && can("clinic.records.write") && idPropio.value === t.profesional?.id && ["scheduled", "confirmed", "attended"].includes(t.status);
const puedeVerConsulta = (t) => !!t.consulta && can("clinic.records.read");
const viendoPropios = computed(() => !!fichaPropia.value && props.profesionalId === fichaPropia.value.id);

const page = usePage();
const { current, can } = useClinic();
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const accionError = computed(() => page.props.errors?.general ?? null);

const ir = (params) =>
    router.get(route("clinica.agenda.index"), { vista: props.vista, fecha: props.fecha, profesional: props.profesionalId ?? undefined, ...params }, { preserveScroll: true, preserveState: false });
const vistaModel = computed({ get: () => props.vista, set: (v) => v && ir({ vista: v }) });
const profModel = computed({ get: () => props.profesionalId, set: (v) => ir({ profesional: v ?? undefined }) });
const opcionesProf = computed(() => props.profesionales);

const turnosDe = (fecha) => props.turnos.filter((t) => t.fecha === fecha);
const activos = (lista) => lista.filter((t) => t.status !== "cancelled");
const titulo = computed(() => {
    const [y, m, d] = props.fecha.split("-");
    return props.vista === "semana" ? `Semana del ${props.dias[0]?.etiqueta ?? ""}` : `${props.dias[0]?.etiqueta.split(" ")[0] ?? ""} ${d}/${m}/${y}`;
});

// --- Alta de turno -------------------------------------------------------------------
const dlgNuevo = ref(false);
const nuevo = useForm({ paciente_id: null, profesional_id: null, fecha: props.fecha, hora: "08:00", duracion_min: props.configuracion.default_duration_min, motivo: "", fuera_de_horario: false });
const pacientesOpc = ref([]);
const buscando = ref(false);
let timer = null;
const buscarPaciente = (e) => {
    const q = (e?.value ?? "").trim();
    clearTimeout(timer);
    if (q.length < 2) return;
    timer = setTimeout(async () => {
        buscando.value = true;
        try {
            const { data } = await axios.get(route("clinica.agenda.pacientes"), { params: { q } });
            pacientesOpc.value = data.map((p) => ({ ...p, etiqueta: `${p.nombre} · ficha #${p.numero_ficha}${p.documento ? " · " + p.documento : ""}` }));
        } catch { pacientesOpc.value = []; } finally { buscando.value = false; }
    }, 300);
};
const abrirNuevo = (fecha = props.fecha, hora = "08:00") => {
    nuevo.clearErrors();
    Object.assign(nuevo, {
        paciente_id: null,
        profesional_id: props.profesionalId ?? (props.profesionales.length === 1 ? props.profesionales[0].id : null),
        fecha, hora, duracion_min: props.configuracion.default_duration_min, motivo: "", fuera_de_horario: false,
    });
    pacientesOpc.value = [];
    dlgNuevo.value = true;
};

// V3b — Horarios libres según el horario de atención del profesional (la API decide).
const disponibles = ref([]);
const dispEstado = ref("idle"); // idle | cargando | ok | sin_horario | no_disponible
const cargarDisponibles = async (form) => {
    if (!form.profesional_id || !form.fecha) { disponibles.value = []; dispEstado.value = "idle"; return; }
    dispEstado.value = "cargando";
    try {
        const { data } = await axios.get(route("clinica.agenda.disponibilidad"), { params: { profesional_id: form.profesional_id, fecha: form.fecha, duracion_min: form.duracion_min } });
        disponibles.value = data.horarios ?? [];
        dispEstado.value = data.no_disponible ? "no_disponible" : data.configurado ? "ok" : "sin_horario";
    } catch { disponibles.value = []; dispEstado.value = "no_disponible"; }
};
watch(() => [dlgNuevo.value, nuevo.profesional_id, nuevo.fecha, nuevo.duracion_min], () => dlgNuevo.value && cargarDisponibles(nuevo));
const guardarNuevo = () => nuevo.post(route("clinica.agenda.store"), { preserveScroll: true, preserveState: true, onSuccess: () => (dlgNuevo.value = false) });

// --- Reprogramar / cancelar ----------------------------------------------------------
const turnoSel = ref(null);
const dlgRepro = ref(false);
const repro = useForm({ profesional_id: null, fecha: "", hora: "", duracion_min: 30, fuera_de_horario: false });
const abrirRepro = (t) => {
    turnoSel.value = t;
    repro.clearErrors();
    Object.assign(repro, { profesional_id: t.profesional.id, fecha: t.fecha, hora: t.hora_inicio, duracion_min: t.duracion_min, fuera_de_horario: false });
    dlgRepro.value = true;
};
const guardarRepro = () => repro.post(route("clinica.agenda.reprogramar", turnoSel.value.id), { preserveScroll: true, preserveState: true, onSuccess: () => (dlgRepro.value = false) });

const dlgCancel = ref(false);
const cancel = useFormLimpio({ motivo: "" });
const abrirCancel = (t) => { turnoSel.value = t; cancel.limpiar(); dlgCancel.value = true; };
const guardarCancel = () => cancel.post(route("clinica.agenda.cancelar", turnoSel.value.id), { preserveScroll: true, preserveState: true, onSuccess: () => (dlgCancel.value = false) });

const accion = (nombre, t) => router.post(route(`clinica.agenda.${nombre}`, t.id), {}, { preserveScroll: true, preserveState: true });
const editable = (t) => props.puedeEditar && ["scheduled", "confirmed"].includes(t.status);
// V3b — Configuración de agenda de la clínica (duración predeterminada y paso).
const dlgConf = ref(false);
const conf = useForm({ default_duration_min: props.configuracion.default_duration_min, slot_step_min: props.configuracion.slot_step_min });
const guardarConf = () => conf.post(route("clinica.agenda.configuracion"), { preserveScroll: true, preserveState: true, onSuccess: () => (dlgConf.value = false) });

const duracionesOpc = computed(() => props.duraciones.map((d) => ({ value: d, label: d < 60 ? `${d} min` : `${d / 60} h`.replace(".5", " h 30") })));
const turnoBorde = (status) => {
    switch (status) {
        case "confirmed": return "border-l-[#137E81] bg-[#EDF8F7]/65 dark:bg-[#137E81]/18";
        case "attended": return "border-l-emerald-500 bg-emerald-50/55 dark:bg-emerald-950/25";
        case "absent": return "border-l-rose-500 bg-rose-50/55 dark:bg-rose-950/25";
        case "cancelled": return "border-dashed border-l-slate-300 bg-slate-50/60 dark:bg-slate-900/30 opacity-65";
        default: return "border-l-sky-500 bg-[#F2F7FC] dark:bg-sky-950/20";
    }
};
const estadoLeyenda = [
    { label: "Agendado", dot: "bg-sky-500" },
    { label: "Confirmado", dot: "bg-[#137E81]" },
    { label: "Asistió", dot: "bg-emerald-500" },
    { label: "Ausente", dot: "bg-rose-500" },
    { label: "Cancelado", dot: "bg-slate-300" },
];
</script>

<template>
    <Head title="Agenda" />

    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-7xl">
            <AppPageHeader title="Agenda" :subtitle="current ? `${current.name} · hora de Paraguay` : ''" icon="pi pi-calendar">
                <template #actions>
                    <AppHomeButton />
                    <Button v-if="puedeConfigurar && !error" icon="pi pi-cog" outlined aria-label="Configuración de agenda" v-tooltip.bottom="'Configuración de agenda'" @click="dlgConf = true" />
                    <Button v-if="puedeEditar && !error" label="Nuevo turno" icon="pi pi-plus" :disabled="!profesionales.length" @click="abrirNuevo()" />
                </template>
            </AppPageHeader>

            <Message v-if="flashSuccess" severity="success" class="mb-4">{{ flashSuccess }}</Message>
            <Message v-if="accionError && !dlgNuevo && !dlgRepro && !dlgCancel" severity="error" class="mb-4">{{ accionError }}</Message>

            <AppErrorState v-if="error" :kind="error" :message="error === 'forbidden' ? 'Tu rol en esta clínica no permite ver la agenda.' : ''"
                class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633]" />
            <template v-else>
                <!-- V3b: alcance de la agenda (la API lo aplica en cada petición) -->
                <Message v-if="propia" severity="info" class="mb-4" :closable="false">
                    Mi agenda: ves y gestionás solo los turnos de <strong>{{ alcance.profesional?.nombre }}</strong>.
                </Message>
                <AppEmptyState v-if="sinFicha" icon="pi pi-link" title="Tu cuenta no está vinculada a una ficha profesional"
                    message="Pedile al administrador de la clínica que vincule tu cuenta con tu ficha en Profesionales. Hasta entonces no ves turnos."
                    class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] mb-4" />
                <template v-if="!sinFicha">
                <!-- Barra de navegación elevada -->
                <div class="odonto-card p-3.5 sm:p-4 mb-4 space-y-3">
                    <div class="flex flex-col lg:flex-row lg:items-center gap-3">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <Button icon="pi pi-chevron-left" text rounded aria-label="Anterior" @click="ir({ fecha: anterior })" />
                            <Button label="Hoy" size="small" outlined :disabled="fecha === hoy" @click="ir({ fecha: hoy })" />
                            <Button icon="pi pi-chevron-right" text rounded aria-label="Siguiente" @click="ir({ fecha: siguiente })" />
                            <input type="date" :value="fecha" aria-label="Ir a la fecha"
                                class="ml-1 rounded-lg border border-[var(--odonto-border)] bg-odonto-bg dark:bg-[#12222F] text-odonto-deep dark:text-slate-100 px-3 py-1.5 text-sm font-medium tabular-nums focus:outline-none focus:ring-2 focus:ring-odonto-primary/40 focus:border-odonto-primary"
                                @change="(e) => e.target.value && ir({ fecha: e.target.value })" />
                            <h2 class="ml-2 text-lg font-bold text-odonto-deep dark:text-white tabular-nums">{{ titulo }}</h2>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 lg:ml-auto">
                            <Button v-if="fichaPropia" :label="viendoPropios ? 'Ver toda la agenda' : 'Mis turnos'" :icon="viendoPropios ? 'pi pi-users' : 'pi pi-user'"
                                size="small" :outlined="!viendoPropios" @click="ir({ profesional: viendoPropios ? undefined : fichaPropia.id })" />
                            <Select v-if="!propia" v-model="profModel" :options="opcionesProf" option-label="nombre" option-value="id" class="w-full sm:w-60" placeholder="Todos los profesionales" show-clear aria-label="Profesional" />
                            <SelectButton v-model="vistaModel" :options="[{ label: 'Día', value: 'dia' }, { label: 'Semana', value: 'semana' }]" option-label="label" option-value="value" :allow-empty="false" aria-label="Vista" />
                        </div>
                    </div>
                    <!-- Leyenda rápida de estados -->
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 pt-2.5 border-t border-[var(--odonto-border)]/70">
                        <span v-for="e in estadoLeyenda" :key="e.label" class="inline-flex items-center gap-1.5 text-[11px] font-medium text-odonto-muted dark:text-slate-400">
                            <span class="w-2 h-2 rounded-full" :class="e.dot" aria-hidden="true"></span>
                            {{ e.label }}
                        </span>
                    </div>
                </div>

                <AppEmptyState v-if="!profesionales.length" icon="pi pi-id-card" title="No hay profesionales activos"
                    :message="can('clinic.professionals.write') ? 'Para agendar turnos, primero registrá a los odontólogos de la clínica.' : 'El administrador de la clínica todavía no registró profesionales activos.'"
                    class="odonto-card">
                    <Link v-if="can('clinic.professionals.read')" :href="route('clinica.profesionales.index')" class="text-sm font-semibold text-odonto-primary hover:underline dark:text-[#74C8C5]">Ir a Profesionales</Link>
                </AppEmptyState>

                <!-- Vista de día / semana -->
                <div v-else class="grid gap-3.5" :class="vista === 'semana' ? 'grid-cols-1 md:grid-cols-7' : 'grid-cols-1'">
                    <section v-for="d in dias" :key="d.fecha"
                        class="odonto-card min-h-[10rem] flex flex-col overflow-hidden"
                        :class="d.fecha === hoy ? '!border-odonto-primary/70 shadow-sm' : ''"
                        :aria-label="d.etiqueta">
                        <header v-if="vista === 'semana'" class="px-3 py-2.5 border-b flex items-center justify-between"
                            :class="d.fecha === hoy ? 'bg-odonto-primary text-white border-odonto-primary' : 'bg-odonto-bg/80 dark:bg-[#12222F] border-[var(--odonto-border)]'">
                            <button type="button" class="text-xs font-bold tracking-wide hover:underline rounded outline-none focus-visible:ring-2 focus-visible:ring-white/80"
                                :class="d.fecha === hoy ? 'text-white' : 'text-odonto-deep dark:text-slate-100'"
                                @click="ir({ vista: 'dia', fecha: d.fecha })">{{ d.etiqueta }}</button>
                            <span v-if="activos(turnosDe(d.fecha)).length" class="text-[11px] font-bold tabular-nums px-1.5 py-0.5 rounded-md"
                                :class="d.fecha === hoy ? 'bg-white/20 text-white' : 'bg-white dark:bg-[#1B3142] text-odonto-primary dark:text-[#74C8C5] border border-[var(--odonto-border)]'">{{ activos(turnosDe(d.fecha)).length }}</span>
                        </header>
                        <ul :class="vista === 'dia' ? 'p-4 space-y-3 flex-1' : 'p-2.5 space-y-2 flex-1'">
                            <li v-for="t in turnosDe(d.fecha)" :key="t.id"
                                class="rounded-xl border border-[var(--odonto-border)] border-l-4 text-sm transition-colors"
                                :class="[turnoBorde(t.status), vista === 'dia' ? 'p-4' : 'p-2.5']">
                                <!-- Vista DÍA: línea de tiempo con columna de hora destacada -->
                                <div v-if="vista === 'dia'" class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-5">
                                    <div class="sm:w-20 flex-shrink-0 flex sm:flex-col items-baseline sm:items-start gap-2 sm:gap-0">
                                        <span class="text-lg font-bold tabular-nums text-odonto-deep dark:text-white leading-none">{{ t.hora_inicio }}</span>
                                        <span class="text-xs font-medium tabular-nums text-odonto-muted dark:text-slate-400 mt-1">{{ t.hora_fin }}</span>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-[15px] font-bold text-odonto-deep dark:text-white" :class="t.status === 'cancelled' ? 'line-through' : ''">{{ t.paciente?.nombre }}</p>
                                            <Tag :value="APPOINTMENT_STATUS[t.status]?.label ?? t.status" :severity="APPOINTMENT_STATUS[t.status]?.severity" class="!text-[10px]" />
                                        </div>
                                        <p class="text-xs text-odonto-muted dark:text-slate-300 mt-1">
                                            <i class="pi pi-user-md text-[10px] mr-1" aria-hidden="true"></i>{{ t.profesional?.nombre }}<span v-if="t.profesional?.especialidad"> · {{ especialidadLabel(t.profesional.especialidad) }}</span>
                                        </p>
                                        <p v-if="t.motivo" class="text-xs text-odonto-deep/80 dark:text-slate-200 mt-1">{{ t.motivo }}</p>
                                        <p v-if="t.status === 'cancelled' && t.cancel_reason" class="text-xs text-odonto-muted mt-1">Motivo: {{ t.cancel_reason }}</p>
                                    </div>
                                </div>
                                <!-- Vista SEMANA: compacta -->
                                <div v-else class="flex items-start flex-wrap justify-between gap-1.5">
                                    <span class="font-bold tabular-nums text-xs text-odonto-primary dark:text-[#74C8C5] whitespace-nowrap">{{ t.hora_inicio }}</span>
                                    <Tag :value="APPOINTMENT_STATUS[t.status]?.label ?? t.status" :severity="APPOINTMENT_STATUS[t.status]?.severity" class="!text-[9px]" />
                                    <div class="min-w-0 basis-full mt-0.5">
                                        <p class="font-semibold text-odonto-deep dark:text-slate-100 text-xs leading-snug break-words" :class="t.status === 'cancelled' ? 'line-through' : ''" :title="t.paciente?.nombre">{{ t.paciente?.nombre }}</p>
                                        <p class="text-[11px] text-odonto-muted dark:text-slate-400 truncate mt-0.5">{{ t.profesional?.nombre }}</p>
                                    </div>
                                </div>

                                <!-- Acciones -->
                                <div v-if="editable(t) || puedeAtender(t) || puedeVerConsulta(t)" class="flex flex-wrap gap-1 mt-3 pt-2.5 border-t border-[var(--odonto-border)]/70">
                                    <Link v-if="puedeVerConsulta(t)" :href="route('clinica.pacientes.ficha', { paciente: t.paciente.id, consulta: t.consulta.id })"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-white dark:bg-[#1B3142] border border-[var(--odonto-border)] text-odonto-primary dark:text-[#74C8C5] hover:border-odonto-primary outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
                                        :aria-label="`Ver consulta de ${t.paciente?.nombre}`"><i class="pi pi-eye text-xs" aria-hidden="true"></i><span v-if="vista !== 'semana'">Ver consulta</span></Link>
                                    <Link v-if="puedeAtender(t)" :href="route('clinica.pacientes.ficha', { paciente: t.paciente.id, turno: t.id })"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-odonto-primary text-white hover:bg-odonto-primary-hover outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
                                        :aria-label="`Atender a ${t.paciente?.nombre}`"><i class="pi pi-file-edit text-xs" aria-hidden="true"></i><span v-if="vista !== 'semana'">Atender</span></Link>
                                    <template v-if="editable(t)">
                                    <Button v-if="t.status === 'scheduled'" :label="vista === 'semana' ? undefined : 'Confirmar'" aria-label="Confirmar" v-tooltip.top="vista === 'semana' ? 'Confirmar' : null" size="small" text icon="pi pi-check" @click="accion('confirmar', t)" />
                                    <template v-if="t.empezo">
                                        <Button :label="vista === 'semana' ? undefined : 'Asistió'" aria-label="Asistió" v-tooltip.top="vista === 'semana' ? 'Asistió' : null" size="small" text icon="pi pi-user-plus" @click="accion('asistio', t)" />
                                        <Button :label="vista === 'semana' ? undefined : 'Ausente'" aria-label="Ausente" v-tooltip.top="vista === 'semana' ? 'Ausente' : null" size="small" text severity="danger" icon="pi pi-user-minus" @click="accion('ausente', t)" />
                                    </template>
                                    <Button :label="vista === 'semana' ? undefined : 'Reprogramar'" aria-label="Reprogramar" v-tooltip.top="vista === 'semana' ? 'Reprogramar' : null" size="small" text icon="pi pi-clock" @click="abrirRepro(t)" />
                                    <Button :label="vista === 'semana' ? undefined : 'Cancelar'" aria-label="Cancelar" v-tooltip.top="vista === 'semana' ? 'Cancelar' : null" size="small" text severity="secondary" icon="pi pi-times" @click="abrirCancel(t)" />
                                    </template>
                                </div>
                            </li>
                        </ul>
                        <p v-if="!turnosDe(d.fecha).length" class="px-4 pb-3 text-xs text-odonto-muted dark:text-slate-400">{{ vista === 'dia' ? 'Sin turnos programados para este día.' : 'Libre' }}</p>
                        <button v-if="puedeEditar && d.fecha >= hoy" type="button"
                            class="mx-3 mb-3 text-xs font-semibold text-odonto-primary dark:text-[#74C8C5] hover:underline self-start rounded outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary" @click="abrirNuevo(d.fecha)">+ Agendar turno</button>
                    </section>
                </div>
                </template>
            </template>
        </div>

        <!-- Nuevo turno -->
        <Dialog v-model:visible="dlgNuevo" modal header="Nuevo turno" class="w-full max-w-xl" :draggable="false">
            <form class="space-y-4" @submit.prevent="guardarNuevo">
                <Message v-if="nuevo.errors.general" severity="error">{{ nuevo.errors.general }}</Message>
                <div>
                    <label for="t-paciente" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Paciente *</label>
                    <Select input-id="t-paciente" v-model="nuevo.paciente_id" :options="pacientesOpc" option-label="etiqueta" option-value="id" filter
                        :loading="buscando" class="w-full" placeholder="Buscar por nombre, documento o ficha" empty-filter-message="Escribí al menos 2 letras" @filter="buscarPaciente" />
                    <InputError :message="nuevo.errors.paciente_id" class="mt-1" />
                    <p class="text-xs text-slate-400 mt-1">¿No está registrado? <Link :href="route('clinica.pacientes.index')" class="text-teal-600 hover:underline">Registrar paciente</Link></p>
                </div>
                <div>
                    <label for="t-prof" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Profesional *</label>
                    <Select input-id="t-prof" v-model="nuevo.profesional_id" :options="profesionales" option-label="nombre" option-value="id" class="w-full" placeholder="Elegí un profesional" :disabled="propia" />
                    <InputError :message="nuevo.errors.profesional_id" class="mt-1" />
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label for="t-fecha" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Fecha *</label>
                        <input id="t-fecha" v-model="nuevo.fecha" type="date" :min="hoy" class="w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 px-2 py-2 text-sm" />
                        <InputError :message="nuevo.errors.fecha" class="mt-1" />
                    </div>
                    <div>
                        <label for="t-hora" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Hora *</label>
                        <input id="t-hora" v-model="nuevo.hora" type="time" step="300" class="w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 px-2 py-2 text-sm" />
                        <InputError :message="nuevo.errors.hora" class="mt-1" />
                    </div>
                    <div>
                        <label for="t-dur" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Duración *</label>
                        <Select input-id="t-dur" v-model="nuevo.duracion_min" :options="duracionesOpc" option-label="label" option-value="value" class="w-full" />
                    </div>
                </div>
                <div v-if="nuevo.profesional_id" class="rounded-lg border border-slate-100 dark:border-[#263041] p-3" aria-live="polite">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-2">Horarios disponibles</p>
                    <p v-if="dispEstado === 'cargando'" class="text-xs text-slate-400">Buscando horarios…</p>
                    <p v-else-if="dispEstado === 'sin_horario'" class="text-xs text-slate-400">El profesional no tiene horario de atención cargado: elegí la hora a mano.</p>
                    <p v-else-if="dispEstado === 'no_disponible'" class="text-xs text-slate-400">Los horarios sugeridos todavía no están habilitados: elegí la hora a mano.</p>
                    <p v-else-if="dispEstado === 'ok' && !disponibles.length" class="text-xs text-amber-600 dark:text-amber-400">No quedan horarios libres ese día.</p>
                    <div v-else-if="dispEstado === 'ok'" class="flex flex-wrap gap-1.5 max-h-32 overflow-y-auto">
                        <button v-for="h in disponibles" :key="h.hora" type="button"
                            class="px-2.5 py-1 rounded-md text-xs font-mono border transition-colors"
                            :class="nuevo.hora === h.hora ? 'bg-teal-600 border-teal-600 text-white' : 'border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:border-teal-400'"
                            :aria-pressed="nuevo.hora === h.hora" @click="nuevo.hora = h.hora">{{ h.hora }}</button>
                    </div>
                </div>
                <div v-if="puedeExcepciones" class="flex items-center gap-2">
                    <Checkbox v-model="nuevo.fuera_de_horario" input-id="t-excepcion" binary />
                    <label for="t-excepcion" class="text-sm text-slate-600 dark:text-slate-300">Permitir fuera del horario de atención (excepción)</label>
                </div>
                <div>
                    <label for="t-motivo" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Motivo de la consulta</label>
                    <InputText id="t-motivo" v-model="nuevo.motivo" class="w-full" maxlength="200" placeholder="Opcional (sin datos clínicos sensibles)" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <Button label="Cancelar" severity="secondary" text @click="dlgNuevo = false" />
                    <Button type="submit" label="Agendar" icon="pi pi-check" :loading="nuevo.processing" />
                </div>
            </form>
        </Dialog>

        <!-- Reprogramar -->
        <Dialog v-model:visible="dlgRepro" modal header="Reprogramar turno" class="w-full max-w-lg" :draggable="false">
            <form v-if="turnoSel" class="space-y-4" @submit.prevent="guardarRepro">
                <p class="text-sm text-slate-600 dark:text-slate-300">{{ turnoSel.paciente?.nombre }} · actualmente {{ turnoSel.fecha }} {{ turnoSel.hora_inicio }}</p>
                <Message v-if="repro.errors.general" severity="error">{{ repro.errors.general }}</Message>
                <Select v-model="repro.profesional_id" :options="profesionales" option-label="nombre" option-value="id" class="w-full" aria-label="Profesional" :disabled="propia" />
                <div class="grid grid-cols-3 gap-3">
                    <input v-model="repro.fecha" type="date" :min="hoy" aria-label="Fecha" class="rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 px-2 py-2 text-sm" />
                    <input v-model="repro.hora" type="time" step="300" aria-label="Hora" class="rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 px-2 py-2 text-sm" />
                    <Select v-model="repro.duracion_min" :options="duracionesOpc" option-label="label" option-value="value" aria-label="Duración" />
                </div>
                <div v-if="puedeExcepciones" class="flex items-center gap-2">
                    <Checkbox v-model="repro.fuera_de_horario" input-id="r-excepcion" binary />
                    <label for="r-excepcion" class="text-sm text-slate-600 dark:text-slate-300">Permitir fuera del horario de atención</label>
                </div>
                <p class="text-xs text-slate-400">Al reprogramar, el turno vuelve a quedar "Agendado" hasta que se confirme.</p>
                <div class="flex justify-end gap-2">
                    <Button label="Volver" severity="secondary" text @click="dlgRepro = false" />
                    <Button type="submit" label="Reprogramar" icon="pi pi-clock" :loading="repro.processing" />
                </div>
            </form>
        </Dialog>

        <!-- Cancelar -->
        <Dialog v-model:visible="dlgCancel" modal header="Cancelar turno" class="w-full max-w-md" :draggable="false">
            <form v-if="turnoSel" class="space-y-4" @submit.prevent="guardarCancel">
                <p class="text-sm text-slate-600 dark:text-slate-300">{{ turnoSel.paciente?.nombre }} · {{ turnoSel.fecha }} {{ turnoSel.hora_inicio }}</p>
                <Message v-if="cancel.errors.general" severity="error">{{ cancel.errors.general }}</Message>
                <InputText v-model="cancel.motivo" class="w-full" maxlength="200" placeholder="Motivo (opcional)" aria-label="Motivo de la cancelación" />
                <p class="text-xs text-slate-400">El horario queda libre. La cancelación no se puede deshacer.</p>
                <div class="flex justify-end gap-2">
                    <Button label="Volver" severity="secondary" text @click="dlgCancel = false" />
                    <Button type="submit" label="Cancelar turno" severity="danger" :loading="cancel.processing" />
                </div>
            </form>
        </Dialog>
        <!-- Configuración de agenda -->
        <Dialog v-model:visible="dlgConf" modal header="Configuración de agenda" class="w-full max-w-md" :draggable="false">
            <form class="space-y-4" @submit.prevent="guardarConf">
                <Message v-if="conf.errors.general" severity="error">{{ conf.errors.general }}</Message>
                <div>
                    <label for="c-dur" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Duración predeterminada de la consulta</label>
                    <Select input-id="c-dur" v-model="conf.default_duration_min" :options="duracionesOpc" option-label="label" option-value="value" class="w-full" />
                </div>
                <div>
                    <label for="c-paso" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Intervalo entre horarios sugeridos</label>
                    <Select input-id="c-paso" v-model="conf.slot_step_min" :options="[5, 10, 15, 20, 30, 60].map((v) => ({ value: v, label: `${v} min` }))" option-label="label" option-value="value" class="w-full" />
                </div>
                <p class="text-xs text-slate-400">Hora de la clínica: Paraguay (UTC-3).</p>
                <div class="flex justify-end gap-2">
                    <Button label="Cancelar" severity="secondary" text @click="dlgConf = false" />
                    <Button type="submit" label="Guardar" icon="pi pi-check" :loading="conf.processing" />
                </div>
            </form>
        </Dialog>
    </AuthenticatedLayout>
</template>

<script setup>
import { computed, ref } from "vue";
import { route } from "ziggy-js";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import Button from "primevue/button";
import Message from "primevue/message";
import Tag from "primevue/tag";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";
import PacienteFormDialog from "@/Components/Clinica/PacienteFormDialog.vue";
import { APPOINTMENT_STATUS, documentoLabel, edad, relacionLabel, useClinic } from "@/Composables/useClinic";

const props = defineProps({
    paciente: { type: Object, default: null },
    turnos: { type: Array, default: null },
    verAgenda: { type: Boolean, default: false },
    puedeCrear: { type: Boolean, default: false },
    puedeEditar: { type: Boolean, default: false },
    puedeCambiarEstado: { type: Boolean, default: false },
    error: { type: String, default: null },
});

const page = usePage();
const { can } = useClinic();
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const accionError = computed(() => page.props.errors?.general ?? null);
const dialog = ref(false);
const p = computed(() => props.paciente?.persona ?? {});

const iniciales = computed(() => {
    const n = (p.value.nombre ?? "").trim()[0] ?? "";
    const a = (p.value.apellido ?? "").trim()[0] ?? "";
    return (n + a).toUpperCase() || "P";
});

const puedeVerClinica = computed(() => can("clinic.records.read"));
const dental = computed(() => page.props.clinic?.current?.dentistry !== false);
const puedeVerPerio = computed(() => dental.value && can("clinic.periodontogram.read"));

const cambiarEstado = () =>
    router.post(
        route("clinica.pacientes.estado", props.paciente.id),
        { status: props.paciente.status === "active" ? "inactive" : "active" },
        { preserveScroll: true, preserveState: true }
    );

const datos = computed(() => [
    {
        label: "Documento",
        icon: "pi pi-id-card",
        tabular: true,
        value: p.value.documento_numero ? `${documentoLabel(p.value.documento_tipo)} ${p.value.documento_numero}` : null,
    },
    {
        label: "Fecha de nacimiento",
        icon: "pi pi-calendar",
        tabular: true,
        value: p.value.fecha_nacimiento
            ? `${p.value.fecha_nacimiento.split("-").reverse().join("/")} (${edad(p.value.fecha_nacimiento)} años)`
            : null,
    },
    { label: "Teléfono", icon: "pi pi-phone", tabular: true, value: p.value.telefono },
    { label: "Correo de contacto", icon: "pi pi-envelope", tabular: false, value: p.value.email },
    { label: "Dirección", icon: "pi pi-map-marker", tabular: false, value: p.value.direccion },
    { label: "Ciudad", icon: "pi pi-building", tabular: false, value: p.value.ciudad_nombre ?? p.value.ciudad },
]);

const fechaPartes = (iso) => {
    const [, m, d] = (iso ?? "").split("-");
    const meses = ["", "ENE", "FEB", "MAR", "ABR", "MAY", "JUN", "JUL", "AGO", "SEP", "OCT", "NOV", "DIC"];
    return { dia: d ?? "", mes: meses[Number(m)] ?? "" };
};

const turnoPill = (status) => {
    switch (status) {
        case "confirmed": return "bg-[#E6F4F3] text-[#0F686B] border-[#C2E5E2] dark:bg-[#137E81]/25 dark:text-[#74C8C5]";
        case "attended": return "bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300";
        case "absent": return "bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300";
        case "cancelled": return "bg-slate-100 text-slate-500 border-slate-200 opacity-70 dark:bg-slate-800 dark:text-slate-400";
        default: return "bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300";
    }
};
</script>

<template>
    <Head :title="paciente ? `${p.nombre} ${p.apellido}` : 'Paciente'" />

    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-6xl space-y-5">
            <div>
                <Link
                    :href="route('clinica.pacientes.index')"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline rounded outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
                >
                    <i class="pi pi-arrow-left text-xs" aria-hidden="true"></i>
                    Volver a pacientes
                </Link>
            </div>

            <AppErrorState
                v-if="error"
                :kind="error"
                class="odonto-card"
                :message="error === 'not_found' ? 'El paciente no existe en esta clínica.' : (error === 'forbidden' ? 'Tu rol en esta clínica no permite ver pacientes.' : '')"
            />

            <template v-else-if="paciente">
                <!-- Cabecera tipo Historia Clínica -->
                <header class="odonto-card overflow-hidden">
                    <div class="h-2 bg-gradient-to-r from-[#137E81] via-[#1E9193] to-[#74C8C5]"></div>
                    <div class="p-5 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                        <div class="flex items-center gap-4 sm:gap-5 min-w-0">
                            <div
                                class="w-16 h-16 rounded-2xl bg-odonto-primary text-white flex items-center justify-center text-xl font-bold flex-shrink-0 shadow-sm select-none"
                                aria-hidden="true"
                            >
                                {{ iniciales }}
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <h1 class="text-2xl font-bold tracking-tight text-odonto-deep dark:text-white truncate">
                                        {{ p.nombre }} {{ p.apellido }}
                                    </h1>
                                    <Tag
                                        :value="paciente.status === 'active' ? 'Activo' : 'Inactivo'"
                                        :severity="paciente.status === 'active' ? 'success' : 'secondary'"
                                    />
                                </div>
                                <div class="flex flex-wrap items-center gap-2 mt-2">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-semibold bg-odonto-mint dark:bg-[#137E81]/25 text-odonto-primary dark:text-[#74C8C5] tabular-nums">
                                        <i class="pi pi-hashtag text-[10px]" aria-hidden="true"></i>
                                        Ficha {{ paciente.numero_ficha }}
                                    </span>
                                    <span v-if="p.fecha_nacimiento" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-medium bg-odonto-bg dark:bg-slate-800 text-odonto-muted dark:text-slate-300 tabular-nums">
                                        {{ edad(p.fecha_nacimiento) }} años
                                    </span>
                                    <span v-if="p.documento_numero" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-medium bg-odonto-bg dark:bg-slate-800 text-odonto-muted dark:text-slate-300 tabular-nums">
                                        {{ documentoLabel(p.documento_tipo) }} {{ p.documento_numero }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                            <AppHomeButton />
                            <Button v-if="puedeEditar" label="Editar datos" icon="pi pi-pencil" outlined @click="dialog = true" />
                            <Button
                                v-if="puedeCambiarEstado"
                                :label="paciente.status === 'active' ? 'Desactivar' : 'Activar'"
                                :icon="paciente.status === 'active' ? 'pi pi-ban' : 'pi pi-check-circle'"
                                :severity="paciente.status === 'active' ? 'secondary' : 'success'"
                                outlined
                                @click="cambiarEstado"
                            />
                        </div>
                    </div>

                    <!-- Barra de navegación clínica integrada (solo con permiso clínico) -->
                    <nav
                        v-if="puedeVerClinica || puedeVerPerio"
                        aria-label="Secciones clínicas del paciente"
                        class="px-5 sm:px-7 py-3.5 bg-odonto-bg/70 dark:bg-[#12222F] border-t border-[var(--odonto-border)] flex flex-wrap gap-2.5"
                    >
                        <Link
                            v-if="puedeVerClinica"
                            :href="route('clinica.pacientes.ficha', paciente.id)"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold bg-odonto-primary text-white hover:bg-odonto-primary-hover shadow-sm transition-colors outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
                        >
                            <i class="pi pi-file-edit text-sm" aria-hidden="true"></i>
                            Ficha clínica y consultas
                        </Link>
                        <Link
                            v-if="puedeVerClinica && dental"
                            :href="route('clinica.pacientes.odontograma', paciente.id)"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold bg-white dark:bg-[#1B3142] text-odonto-deep dark:text-slate-100 border border-[var(--odonto-border)] hover:border-odonto-primary transition-colors outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
                        >
                            <i class="pi pi-th-large text-sm text-odonto-primary dark:text-[#74C8C5]" aria-hidden="true"></i>
                            Odontograma FDI
                        </Link>
                        <Link
                            v-if="puedeVerPerio"
                            :href="route('clinica.periodontograma.historial', paciente.id)"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold bg-white dark:bg-[#1B3142] text-odonto-deep dark:text-slate-100 border border-[var(--odonto-border)] hover:border-odonto-primary transition-colors outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
                        >
                            <i class="pi pi-chart-bar text-sm text-odonto-primary dark:text-[#74C8C5]" aria-hidden="true"></i>
                            Periodontograma
                        </Link>
                        <Link
                            v-if="puedeVerClinica && dental"
                            :href="route('clinica.pacientes.tratamientos', paciente.id)"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold bg-white dark:bg-[#1B3142] text-odonto-deep dark:text-slate-100 border border-[var(--odonto-border)] hover:border-odonto-primary transition-colors outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
                        >
                            <i class="pi pi-list-check text-sm text-odonto-primary dark:text-[#74C8C5]" aria-hidden="true"></i>
                            Tratamientos y presupuestos
                        </Link>
                    </nav>
                </header>

                <Message v-if="flashSuccess" severity="success">{{ flashSuccess }}</Message>
                <Message v-if="accionError && !dialog" severity="error">{{ accionError }}</Message>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <!-- Datos personales en tarjetas limpias -->
                    <section class="lg:col-span-7 odonto-card p-5 sm:p-6 space-y-5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-bold text-odonto-deep dark:text-slate-100">Información personal</h2>
                            <span class="text-xs font-medium text-odonto-muted dark:text-slate-400">Datos administrativos</span>
                        </div>

                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div
                                v-for="d in datos"
                                :key="d.label"
                                class="rounded-xl border border-[var(--odonto-border)]/80 bg-odonto-bg/60 dark:bg-[#12222F] p-3.5 flex items-start gap-3"
                            >
                                <span class="w-8 h-8 rounded-lg bg-white dark:bg-[#1B3142] border border-[var(--odonto-border)] flex items-center justify-center flex-shrink-0">
                                    <i :class="d.icon" class="text-xs text-odonto-primary dark:text-[#74C8C5]" aria-hidden="true"></i>
                                </span>
                                <div class="min-w-0">
                                    <dt class="text-[11px] font-medium text-odonto-muted dark:text-slate-400">{{ d.label }}</dt>
                                    <dd
                                        class="text-sm font-semibold text-odonto-deep dark:text-slate-100 break-words mt-0.5"
                                        :class="{ 'tabular-nums': d.tabular }"
                                    >
                                        {{ d.value || "—" }}
                                    </dd>
                                </div>
                            </div>
                        </dl>

                        <div class="rounded-xl border border-odonto-mint-border bg-odonto-mint/60 dark:bg-[#137E81]/15 p-4 flex items-start gap-3">
                            <span class="w-8 h-8 rounded-lg bg-white dark:bg-[#162634] border border-odonto-mint-border flex items-center justify-center flex-shrink-0">
                                <i class="pi pi-shield text-xs text-odonto-primary dark:text-[#74C8C5]" aria-hidden="true"></i>
                            </span>
                            <div class="min-w-0">
                                <h3 class="text-xs font-bold text-odonto-deep dark:text-slate-100">Responsable legal</h3>
                                <p v-if="paciente.responsable" class="text-sm font-medium text-odonto-deep dark:text-slate-100 mt-0.5">
                                    {{ paciente.responsable.persona.nombre }} {{ paciente.responsable.persona.apellido }}
                                    <span class="font-normal text-odonto-muted dark:text-slate-300"> · {{ relacionLabel(paciente.responsable.relacion) }}</span>
                                    <span v-if="paciente.responsable.persona.telefono" class="font-normal text-odonto-muted dark:text-slate-300 tabular-nums">
                                        · {{ paciente.responsable.persona.telefono }}
                                    </span>
                                </p>
                                <p v-else class="text-xs text-odonto-muted dark:text-slate-400 mt-0.5">Sin responsable legal registrado.</p>
                            </div>
                        </div>

                        <p class="text-xs text-odonto-muted dark:text-slate-400 flex items-center gap-2">
                            <i class="pi pi-lock text-[11px]" aria-hidden="true"></i>
                            Los antecedentes médicos y consultas están protegidos en la Ficha clínica (solo profesionales autorizados).
                        </p>
                    </section>

                    <!-- Próximos turnos con tarjeta de fecha compacta -->
                    <section v-if="verAgenda" class="lg:col-span-5 odonto-card p-5 sm:p-6 flex flex-col">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-base font-bold text-odonto-deep dark:text-slate-100">Próximos turnos</h2>
                            <Link
                                :href="route('clinica.agenda.index')"
                                class="text-xs font-semibold text-odonto-primary dark:text-[#74C8C5] hover:underline"
                            >
                                Ir a agenda
                            </Link>
                        </div>

                        <p v-if="turnos === null" class="text-sm text-odonto-muted dark:text-slate-400">No se pudieron cargar los turnos.</p>
                        <div v-else-if="!turnos.length" class="flex-1 flex flex-col items-center justify-center text-center py-10 px-4 rounded-xl border border-dashed border-[var(--odonto-border)] bg-odonto-bg/40 dark:bg-[#12222F]/50">
                            <span class="w-11 h-11 rounded-2xl bg-odonto-mint dark:bg-[#137E81]/20 flex items-center justify-center mb-3">
                                <i class="pi pi-calendar text-odonto-primary dark:text-[#74C8C5]" aria-hidden="true"></i>
                            </span>
                            <p class="text-sm font-semibold text-odonto-deep dark:text-slate-200">Sin turnos próximos</p>
                            <p class="text-xs text-odonto-muted dark:text-slate-400 mt-1">No hay citas en las próximas 6 semanas.</p>
                        </div>
                        <ul v-else class="space-y-3">
                            <li
                                v-for="t in turnos"
                                :key="t.id"
                                class="rounded-xl border border-[var(--odonto-border)] bg-white dark:bg-[#12222F] p-3 flex items-center gap-3.5 hover:border-odonto-primary/60 transition-colors"
                            >
                                <div
                                    class="w-12 h-12 rounded-xl border flex flex-col items-center justify-center flex-shrink-0 leading-none tabular-nums"
                                    :class="turnoPill(t.status)"
                                >
                                    <span class="text-sm font-bold">{{ fechaPartes(t.fecha).dia }}</span>
                                    <span class="text-[9px] font-bold tracking-wider mt-0.5">{{ fechaPartes(t.fecha).mes }}</span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <Link
                                            :href="route('clinica.agenda.index', { fecha: t.fecha })"
                                            class="text-sm font-bold text-odonto-deep dark:text-slate-100 hover:text-odonto-primary tabular-nums"
                                        >
                                            {{ t.hora_inicio }}
                                        </Link>
                                        <Tag
                                            :value="APPOINTMENT_STATUS[t.status]?.label"
                                            :severity="APPOINTMENT_STATUS[t.status]?.severity"
                                            class="!text-[10px]"
                                        />
                                    </div>
                                    <p class="text-xs text-odonto-muted dark:text-slate-400 truncate mt-0.5">
                                        {{ t.profesional?.nombre }}<span v-if="t.motivo"> · {{ t.motivo }}</span>
                                    </p>
                                </div>
                            </li>
                        </ul>
                    </section>
                </div>
            </template>
        </div>

        <PacienteFormDialog v-if="paciente" v-model:visible="dialog" :paciente="paciente" />
    </AuthenticatedLayout>
</template>

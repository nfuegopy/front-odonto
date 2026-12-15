<script setup>
import { computed } from "vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import Message from "primevue/message";
import { useClinic } from "@/Composables/useClinic";

defineProps({
    // MOSTRAR_PROXIMAS_INCORPORACIONES (config/tesaia.php). Sin el dato, no se muestra.
    proximasIncorporaciones: { type: Boolean, default: false },
});

const page = usePage();
const user = computed(() => page.props.auth.userFromApi);
const firstName = computed(() => user.value?.nombre ?? "");

const { current: clinic, memberships, modules: clinicModules, roleNames, can } = useClinic();
const clinicNotice = computed(() => page.props.flash?.clinicNotice ?? null);

// Fecha de hoy en America/Asunción entregada por el servidor (PHP).
const hoy = computed(() => page.props.hoy ?? null);
const hoyLabel = computed(() => {
    if (!hoy.value || !/^\d{4}-\d{2}-\d{2}$/.test(hoy.value)) return null;
    const [y, m, d] = hoy.value.split("-");
    return `${d}/${m}/${y}`;
});

const subtitulo = computed(() => {
    if (clinic.value) return `${clinic.value.name} · ${roleNames.value.join(" · ")}`;
    if (page.props.platform?.isAdmin) return "Administración de plataforma";
    return "Panel principal";
});

const descripcionModulo = (m) => {
    const n = (m.nombre ?? "").toLowerCase();
    if (n.startsWith("roles y")) return "Qué puede hacer cada rol en las clínicas.";
    if (n.includes("agenda")) return "Turnos diarios, semanales y disponibilidad por profesional.";
    if (n.includes("paciente")) return "Registro, búsqueda, fichas clínicas y próximos turnos.";
    if (n.includes("profesional")) return "Equipo profesional, matrículas y horarios de atención.";
    if (n.includes("equipo") || n.includes("miembro")) return "Cuentas con acceso a la clínica y roles asignados.";
    if (n.includes("clínica") || n.includes("clinica")) return "Alta de clínicas, invitaciones y gestión de accesos.";
    return m.grupo ?? "Módulo habilitado para tu rol.";
};

const acentoModulo = (m) => {
    const n = (m.nombre ?? "").toLowerCase();
    if (n.includes("agenda")) return "bg-[#E6F4F3] text-[#137E81] border-[#C2E5E2] dark:bg-[#137E81]/25 dark:text-[#74C8C5]";
    if (n.includes("paciente")) return "bg-[#EAF3FA] text-[#1D5F8A] border-[#C9DFEF] dark:bg-sky-950/50 dark:text-sky-300";
    if (n.includes("profesional")) return "bg-[#EDF6F0] text-[#1E7A50] border-[#C8E4D3] dark:bg-emerald-950/50 dark:text-emerald-300";
    if (n.includes("clínica") || n.includes("clinica")) return "bg-[#EEF1F7] text-[#17344D] border-[#CDD7E4] dark:bg-slate-800 dark:text-slate-200";
    return "bg-odonto-mint text-odonto-primary border-odonto-mint-border dark:bg-[#137E81]/20 dark:text-[#74C8C5]";
};

const disponibles = computed(() => [
    ...clinicModules.value.map((m) => ({ ...m, grupo: clinic.value?.name ?? "Clínica" })),
    ...(page.props.platform?.isAdmin
        ? [
              { id: "plataforma-clinicas", nombre: "Clínicas", url: "/plataforma/clinicas", icono: "pi pi-building", grupo: "Plataforma" },
              { id: "plataforma-roles", nombre: "Roles y permisos", url: "/plataforma/roles", icono: "pi pi-shield", grupo: "Plataforma" },
          ]
        : []),
    ...(page.props.menuGrupos ?? []).flatMap((g) =>
        (g.opciones ?? []).map((o) => ({ ...o, grupo: g.nombre }))
    ),
]);

const tieneAgendaHoy = computed(() => !!clinic.value && can("clinic.appointments.read"));
const tienePacientes = computed(() => !!clinic.value && can("clinic.patients.read"));

// Alcance relevado (v0.3) que todavía no está construido.
const enRelevamiento = [
    { nombre: "Sedes y consultorios", detalle: "Sucursales y consultorios por clínica", icono: "pi pi-building" },
    { nombre: "Recetas y consentimientos", detalle: "Recetas, consentimientos informados y firmas", icono: "pi pi-file" },
    { nombre: "Caja, pagos y facturación", detalle: "Separado de la atención clínica (fase posterior)", icono: "pi pi-wallet" },
    { nombre: "Recordatorios por WhatsApp", detalle: "Diseño preliminar; sin conexión todavía", icono: "pi pi-comment" },
];
</script>

<template>
    <Head title="Inicio" />

    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-6xl space-y-7">
            <!-- Hero clínico luminoso -->
            <header class="isolate relative overflow-hidden rounded-2xl border border-odonto-mint-border bg-gradient-to-br from-[#EDF8F7] via-white to-[#F3F8FB] dark:from-[#162D3A] dark:via-[#162634] dark:to-[#12222F] p-6 sm:p-8">
                <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="space-y-2 max-w-xl">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-white dark:bg-[#137E81]/25 text-odonto-primary dark:text-[#82DCD8] border border-odonto-mint-border">
                                <i class="pi pi-heart-fill text-[10px]" aria-hidden="true"></i>
                                Espacio clínico
                            </span>
                            <span v-if="hoyLabel" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-white/80 dark:bg-slate-800/60 text-odonto-muted dark:text-slate-300 border border-[var(--odonto-border)] tabular-nums">
                                <i class="pi pi-calendar text-[10px] text-odonto-primary dark:text-[#74C8C5]" aria-hidden="true"></i>
                                Hoy: {{ hoyLabel }} · Paraguay
                            </span>
                        </div>

                        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-odonto-deep dark:text-white pt-1">
                            Hola, {{ firstName || "equipo" }}
                        </h1>
                        <p class="text-sm sm:text-[15px] text-odonto-muted dark:text-slate-300" data-testid="dashboard-contexto">
                            {{ subtitulo }}
                        </p>
                    </div>

                    <div v-if="tieneAgendaHoy || tienePacientes" class="flex flex-wrap items-center gap-2.5 flex-shrink-0">
                        <Link
                            v-if="tieneAgendaHoy"
                            :href="route('clinica.agenda.index', hoy ? { vista: 'dia', fecha: hoy } : { vista: 'dia' })"
                            class="inline-flex items-center gap-2 px-5 py-3 rounded-xl text-sm font-semibold bg-odonto-primary text-white hover:bg-odonto-primary-hover shadow-sm transition-colors outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
                        >
                            <i class="pi pi-calendar text-sm" aria-hidden="true"></i>
                            Abrir agenda de hoy
                        </Link>
                        <Link
                            v-if="tienePacientes"
                            :href="route('clinica.pacientes.index')"
                            class="inline-flex items-center gap-2 px-5 py-3 rounded-xl text-sm font-semibold bg-white dark:bg-[#1B3142] text-odonto-deep dark:text-slate-100 border border-[var(--odonto-border)] hover:border-odonto-primary transition-colors outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
                        >
                            <i class="pi pi-users text-sm text-odonto-primary dark:text-[#74C8C5]" aria-hidden="true"></i>
                            Ver pacientes
                        </Link>
                    </div>
                </div>
            </header>

            <Message v-if="clinicNotice" severity="warn">{{ clinicNotice }}</Message>

            <!-- Selector de clínica si no hay contexto activo -->
            <section
                v-if="!clinic && memberships.length"
                class="rounded-2xl border border-odonto-mint-border bg-odonto-mint dark:bg-[#137E81]/15 p-5 flex flex-col sm:flex-row sm:items-center gap-4"
            >
                <div class="w-11 h-11 rounded-xl bg-white dark:bg-[#162634] border border-odonto-mint-border flex items-center justify-center flex-shrink-0">
                    <i class="pi pi-building text-odonto-primary dark:text-[#74C8C5]" aria-hidden="true"></i>
                </div>
                <p class="text-sm text-odonto-deep dark:text-slate-100 flex-1">
                    Tenés acceso a {{ memberships.length === 1 ? "una clínica" : `${memberships.length} clínicas` }}. Elegí con cuál trabajar.
                </p>
                <Link
                    :href="route('clinica.seleccionar')"
                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl text-sm font-semibold bg-odonto-primary text-white hover:bg-odonto-primary-hover transition-colors outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
                >
                    Elegir clínica
                </Link>
            </section>

            <!-- Módulos habilitados según el rol real -->
            <section>
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="text-base font-bold text-odonto-deep dark:text-slate-100">
                        Tus áreas de trabajo
                    </h2>
                    <span v-if="disponibles.length" class="text-xs font-medium px-2.5 py-1 rounded-full bg-white dark:bg-[#162634] border border-[var(--odonto-border)] text-odonto-muted dark:text-slate-300 tabular-nums">
                        {{ disponibles.length }} {{ disponibles.length === 1 ? "módulo activo" : "módulos activos" }}
                    </span>
                </div>

                <div v-if="disponibles.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <Link
                        v-for="m in disponibles"
                        :key="m.id"
                        :href="m.url"
                        class="group odonto-card p-5 flex flex-col justify-between gap-4 hover:border-odonto-primary hover:shadow-[0_6px_20px_rgba(19,126,129,0.08)] transition-colors outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
                    >
                        <div class="flex items-start gap-3.5">
                            <div
                                class="w-12 h-12 rounded-2xl border flex items-center justify-center flex-shrink-0"
                                :class="acentoModulo(m)"
                            >
                                <i :class="m.icono || 'pi pi-circle'" class="text-lg" aria-hidden="true"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[15px] font-bold text-odonto-deep dark:text-slate-100 truncate">{{ m.nombre }}</p>
                                <p class="text-xs text-odonto-muted dark:text-slate-400 mt-1 leading-relaxed">{{ descripcionModulo(m) }}</p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between pt-3 border-t border-[var(--odonto-border)]/70">
                            <span class="text-[11px] font-medium text-odonto-muted dark:text-slate-400 truncate">{{ m.grupo }}</span>
                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-odonto-primary dark:text-[#74C8C5]">
                                Abrir
                                <i class="pi pi-arrow-right text-[10px] transition-transform duration-150 group-hover:translate-x-0.5" aria-hidden="true"></i>
                            </span>
                        </div>
                    </Link>
                </div>
                <p v-else class="text-sm text-odonto-muted dark:text-slate-400 odonto-card p-6">
                    {{ clinic ? "Tu rol en esta clínica todavía no tiene módulos habilitados." : "Tu rol todavía no tiene módulos asignados." }}
                </p>
            </section>

            <!-- Próximas etapas (discreto, sin tocar textos.test.js) -->
            <section v-if="proximasIncorporaciones" data-testid="proximas-incorporaciones" class="pt-4 border-t border-[var(--odonto-border)]">
                <div class="flex flex-col sm:flex-row sm:items-baseline justify-between gap-1 mb-3.5">
                    <h2 class="text-sm font-semibold text-odonto-muted dark:text-slate-300">
                        Próximas incorporaciones
                    </h2>
                    <p class="text-xs text-odonto-muted dark:text-slate-400">
                        En planificación para futuras versiones
                    </p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div
                        v-for="m in enRelevamiento"
                        :key="m.nombre"
                        class="rounded-xl border border-dashed border-[var(--odonto-border)] bg-white/60 dark:bg-[#162634]/50 p-3.5 flex items-start gap-3"
                    >
                        <span class="w-8 h-8 rounded-lg bg-odonto-bg dark:bg-slate-800/70 flex items-center justify-center flex-shrink-0">
                            <i :class="m.icono" class="text-odonto-muted dark:text-slate-400 text-xs" aria-hidden="true"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-odonto-deep dark:text-slate-200">{{ m.nombre }}</p>
                            <p class="text-[11px] text-odonto-muted dark:text-slate-400 mt-0.5 leading-snug">{{ m.detalle }}</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>

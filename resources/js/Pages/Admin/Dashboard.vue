<script setup>
import { computed } from "vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import Message from "primevue/message";
import { useClinic } from "@/Composables/useClinic";

const page = usePage();
const user = computed(() => page.props.auth.userFromApi);
const firstName = computed(() => user.value?.nombre ?? "");

// Módulos que hoy funcionan: salen del menú real del rol (permisos en la API)
// y, para el administrador de plataforma, de su rol de plataforma (V1-8).
// V1-7: con clínica elegida, sus módulos según los permisos efectivos confirmados por la API.
const { current: clinic, memberships, modules: clinicModules, roleNames } = useClinic();
const clinicNotice = computed(() => page.props.flash?.clinicNotice ?? null);
const subtitulo = computed(() => {
    if (clinic.value) return `${clinic.value.name} · ${roleNames.value.join(" · ")}`;
    if (page.props.platform?.isAdmin) return "Administración de plataforma · Sistema Odontológico";
    return "Sistema Odontológico";
});

const disponibles = computed(() => [
    ...clinicModules.value.map((m) => ({ ...m, grupo: clinic.value?.name ?? "Clínica" })),
    ...(page.props.platform?.isAdmin
        ? [{ id: "plataforma-clinicas", nombre: "Clínicas", url: "/plataforma/clinicas", icono: "pi pi-building", grupo: "Plataforma" }]
        : []),
    ...(page.props.menuGrupos ?? []).flatMap((g) =>
        (g.opciones ?? []).map((o) => ({ ...o, grupo: g.nombre }))
    ),
]);

// Alcance definido en el relevamiento v0.3, aún no construido.
const enRelevamiento = [
    { nombre: "Sedes y sillones", detalle: "Sucursales, horarios y sillones por clínica", icono: "pi pi-building" },
    { nombre: "Profesionales y personal", detalle: "Matrícula, especialidades, roles por clínica e invitaciones", icono: "pi pi-id-card" },
    { nombre: "Pacientes", detalle: "Ficha administrativa, búsqueda, duplicados y responsable legal", icono: "pi pi-user" },
    { nombre: "Agenda y recepción", detalle: "Citas por profesional y sillón, estados y llegada", icono: "pi pi-calendar" },
    { nombre: "Historia clínica y odontograma", detalle: "Anamnesis, diagnósticos, odontograma y evolución", icono: "pi pi-file-edit" },
    { nombre: "Tratamientos, recetas y consentimientos", detalle: "Planes, actos clínicos, recetas y firmas", icono: "pi pi-heart" },
    { nombre: "Presupuestos, caja y pagos", detalle: "Separado de la atención clínica", icono: "pi pi-wallet" },
];
</script>

<template>
    <Head title="Inicio" />

    <AuthenticatedLayout>
        <div class="p-8 max-w-6xl">
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-slate-800 dark:text-slate-100">
                    Bienvenido, {{ firstName }}
                </h1>
                <p class="text-slate-400 dark:text-slate-500 text-sm mt-1" data-testid="dashboard-contexto">
                    {{ subtitulo }}
                </p>
            </div>

            <Message v-if="clinicNotice" severity="warn" class="mb-6">{{ clinicNotice }}</Message>

            <section
                v-if="!clinic && memberships.length"
                class="mb-8 rounded-xl border border-teal-200 dark:border-teal-900 bg-teal-50/60 dark:bg-teal-950/30 p-4 flex items-center gap-3"
            >
                <i class="pi pi-building text-teal-600 dark:text-teal-400" aria-hidden="true"></i>
                <p class="text-sm text-slate-700 dark:text-slate-200 flex-1">
                    Tenés acceso a {{ memberships.length === 1 ? "una clínica" : `${memberships.length} clínicas` }}. Elegí con cuál trabajar.
                </p>
                <Link :href="route('clinica.seleccionar')" class="text-sm font-medium text-teal-700 dark:text-teal-300 hover:underline">Elegir clínica</Link>
            </section>

            <section class="mb-10">
                <div class="flex items-center gap-2 mb-3">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <h2 class="text-sm font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wide">
                        Disponible ahora
                    </h2>
                </div>
                <div v-if="disponibles.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <Link
                        v-for="m in disponibles"
                        :key="m.id"
                        :href="m.url"
                        class="group bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] p-4 flex items-center gap-3 hover:border-teal-300 dark:hover:border-teal-700 transition-colors"
                    >
                        <div class="w-10 h-10 rounded-lg bg-teal-50 dark:bg-teal-950/50 flex items-center justify-center flex-shrink-0">
                            <i :class="m.icono || 'pi pi-circle'" class="text-teal-600 dark:text-teal-400"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-slate-700 dark:text-slate-200 truncate">{{ m.nombre }}</p>
                            <p class="text-xs text-slate-400 dark:text-slate-500">{{ m.grupo }}</p>
                        </div>
                        <i class="pi pi-arrow-right text-xs text-slate-300 dark:text-slate-600 ml-auto group-hover:text-teal-500"></i>
                    </Link>
                </div>
                <p v-else class="text-sm text-slate-400">
                    {{ clinic ? "Tu rol en esta clínica todavía no tiene módulos habilitados. Los módulos de pacientes y agenda se habilitan a medida que se construyen." : "Tu rol todavía no tiene módulos asignados." }}
                </p>
            </section>

            <section>
                <div class="flex items-center gap-2 mb-1">
                    <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                    <h2 class="text-sm font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wide">
                        En relevamiento
                    </h2>
                </div>
                <p class="text-xs text-slate-400 dark:text-slate-500 mb-3">
                    Alcance definido en el relevamiento odontológico v0.3. Pendiente de validación con odontólogos antes de construirse.
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div
                        v-for="m in enRelevamiento"
                        :key="m.nombre"
                        class="rounded-xl border border-dashed border-slate-200 dark:border-[#263041] p-4 flex items-start gap-3"
                    >
                        <div class="w-10 h-10 rounded-lg bg-slate-50 dark:bg-slate-800/60 flex items-center justify-center flex-shrink-0">
                            <i :class="m.icono" class="text-slate-400 dark:text-slate-500"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-slate-600 dark:text-slate-300">{{ m.nombre }}</p>
                            <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5">{{ m.detalle }}</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { computed } from "vue";
import { route } from "ziggy-js";
import { Head, Link, usePage } from "@inertiajs/vue3";
import Message from "primevue/message";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import ClinicStatusTag from "@/Components/App/ClinicStatusTag.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";

const props = defineProps({
    clinica: { type: Object, default: null },
    error: { type: String, default: null },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success ?? null);

const formatDateTime = (iso) => {
    if (!iso) return "—";
    const d = new Date(iso);
    return Number.isNaN(d.getTime())
        ? "—"
        : d.toLocaleString("es-PY", { dateStyle: "long", timeStyle: "short" });
};
</script>

<template>
    <Head :title="clinica ? clinica.name : 'Clínica'" />

    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-4xl">
            <nav class="flex flex-wrap items-center gap-2 mb-4" aria-label="Navegación de la página">
                <AppHomeButton />
                <Link
                    :href="route('plataforma.clinicas.index')"
                    class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-500 hover:text-teal-600 dark:text-slate-400"
                >
                    <i class="pi pi-arrow-left text-xs" aria-hidden="true"></i> Volver a clínicas
                </Link>
            </nav>

            <Message v-if="flashSuccess" severity="success" class="mb-4">{{ flashSuccess }}</Message>

            <section
                v-if="error || !clinica"
                class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633]"
            >
                <AppErrorState :kind="error ?? 'not_found'" />
            </section>

            <template v-else>
                <AppPageHeader :title="clinica.name" subtitle="Detalle de la clínica" icon="pi pi-building">
                    <template #actions><ClinicStatusTag :status="clinica.status" /></template>
                </AppPageHeader>

                <section class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] p-6">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5">
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Nombre</dt>
                            <dd class="mt-1 text-slate-800 dark:text-slate-100 font-medium">{{ clinica.name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Código</dt>
                            <dd class="mt-1">
                                <code v-if="clinica.code" class="text-slate-700 dark:text-slate-200">{{ clinica.code }}</code>
                                <span v-else class="text-slate-400">Sin código</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Estado</dt>
                            <dd class="mt-1"><ClinicStatusTag :status="clinica.status" /></dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Identificador</dt>
                            <dd class="mt-1 text-slate-700 dark:text-slate-200">#{{ clinica.id }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Alta</dt>
                            <dd class="mt-1 text-slate-700 dark:text-slate-200">{{ formatDateTime(clinica.created_at) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Última modificación</dt>
                            <dd class="mt-1 text-slate-700 dark:text-slate-200">{{ formatDateTime(clinica.updated_at) }}</dd>
                        </div>
                    </dl>
                </section>

                <!-- Módulos siguientes: se informan como pendientes, no como operativos. -->
                <section class="mt-6 rounded-xl border border-dashed border-slate-200 dark:border-[#30363D] p-5">
                    <h2 class="text-sm font-semibold text-slate-600 dark:text-slate-300">Próximamente para esta clínica</h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                        Incorporación de personal por invitación, pacientes, profesionales y agenda. Todavía no están disponibles.
                    </p>
                </section>
            </template>
        </div>
    </AuthenticatedLayout>
</template>

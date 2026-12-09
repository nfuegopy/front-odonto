<script setup>
import { computed } from "vue";
import { route } from "ziggy-js";
import { Head, Link, useForm } from "@inertiajs/vue3";
import Message from "primevue/message";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppEmptyState from "@/Components/App/AppEmptyState.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";
import { roleLabel } from "@/Composables/useClinic";

// V1-7 — Selector de clínica. La lista viene de la API; la elección la confirma la
// API antes de guardarse en la sesión del servidor.
const props = defineProps({
    membresias: { type: Array, default: () => [] },
    actual: { type: Number, default: null },
    esAdminPlataforma: { type: Boolean, default: false },
    aviso: { type: String, default: null },
    error: { type: String, default: null },
});

const form = useForm({ clinic_id: null });
const elegir = (id) => {
    form.clinic_id = id;
    form.post(route("clinica.seleccionar.store"), { preserveScroll: true, preserveState: true });
};

const hayActual = computed(() => props.actual !== null);
</script>

<template>
    <Head title="Elegir clínica" />

    <AuthenticatedLayout>
        <div class="p-8 max-w-3xl">
            <AppPageHeader
                title="Elegí una clínica"
                subtitle="Trabajás dentro de una clínica a la vez. Podés cambiarla cuando quieras."
                icon="pi pi-building"
            >
                <template #actions>
                    <AppHomeButton v-if="hayActual || esAdminPlataforma" />
                </template>
            </AppPageHeader>

            <Message v-if="aviso" severity="warn" class="mb-4">{{ aviso }}</Message>
            <Message v-if="error === 'unavailable'" severity="error" class="mb-4">
                No pudimos actualizar la lista desde el servidor. Se muestran los datos del inicio de sesión.
            </Message>
            <Message v-if="form.errors.clinic_id" severity="error" class="mb-4">{{ form.errors.clinic_id }}</Message>

            <ul v-if="membresias.length" class="space-y-3" aria-label="Clínicas disponibles">
                <li v-for="m in membresias" :key="m.clinic_id">
                    <button
                        type="button"
                        class="w-full text-left bg-white dark:bg-[#161B22] rounded-xl border p-4 flex items-center gap-4 transition-colors outline-none focus-visible:ring-2 focus-visible:ring-teal-400 disabled:opacity-60"
                        :class="m.clinic_id === actual
                            ? 'border-teal-400 dark:border-teal-600'
                            : 'border-slate-100 dark:border-[#1E2633] hover:border-teal-300 dark:hover:border-teal-700'"
                        :disabled="form.processing"
                        :aria-current="m.clinic_id === actual ? 'true' : undefined"
                        @click="elegir(m.clinic_id)"
                    >
                        <div class="w-11 h-11 rounded-lg bg-teal-50 dark:bg-teal-950/50 flex items-center justify-center flex-shrink-0" aria-hidden="true">
                            <i class="pi pi-building text-teal-600 dark:text-teal-400"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100 truncate">{{ m.clinic_name }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                {{ m.roles.map((r) => roleLabel(r.code)).join(" · ") }}
                            </p>
                        </div>
                        <span v-if="m.clinic_id === actual" class="text-xs font-medium text-teal-600 dark:text-teal-400">Actual</span>
                        <i v-else class="pi pi-arrow-right text-xs text-slate-300 dark:text-slate-600" aria-hidden="true"></i>
                    </button>
                </li>
            </ul>

            <AppEmptyState
                v-else
                icon="pi pi-lock"
                title="Sin clínicas activas"
                message="Tu cuenta no tiene acceso activo a ninguna clínica. Pedí una invitación al administrador de tu clínica."
            >
                <Link
                    v-if="esAdminPlataforma"
                    :href="route('plataforma.clinicas.index')"
                    class="text-sm font-medium text-teal-600 hover:underline dark:text-teal-400"
                >Ir a Plataforma → Clínicas</Link>
            </AppEmptyState>
        </div>
    </AuthenticatedLayout>
</template>

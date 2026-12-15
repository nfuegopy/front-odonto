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
        <div class="p-4 sm:p-8 max-w-3xl">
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
                        class="w-full text-left odonto-card p-4 sm:p-5 flex items-center gap-4 transition-colors outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary disabled:opacity-60"
                        :class="m.clinic_id === actual
                            ? '!border-odonto-primary bg-odonto-mint/50 dark:bg-[#137E81]/15'
                            : 'hover:border-odonto-primary/70'"
                        :disabled="form.processing"
                        :aria-current="m.clinic_id === actual ? 'true' : undefined"
                        @click="elegir(m.clinic_id)"
                    >
                        <div class="w-12 h-12 rounded-2xl bg-odonto-mint dark:bg-[#137E81]/20 border border-odonto-mint-border flex items-center justify-center flex-shrink-0" aria-hidden="true">
                            <i class="pi pi-building text-odonto-primary dark:text-[#74C8C5] text-lg"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-[15px] font-bold text-odonto-deep dark:text-slate-100 truncate">{{ m.clinic_name }}</p>
                            <p class="text-xs text-odonto-muted dark:text-slate-400 mt-0.5">
                                {{ m.roles.map((r) => roleLabel(r.code, r.name)).join(" · ") }}
                            </p>
                        </div>
                        <span v-if="m.clinic_id === actual" class="px-2.5 py-1 rounded-full text-xs font-semibold bg-odonto-primary text-white">Actual</span>
                        <i v-else class="pi pi-arrow-right text-xs text-odonto-muted" aria-hidden="true"></i>
                    </button>
                </li>
            </ul>

            <AppEmptyState
                v-else
                icon="pi pi-lock"
                title="Sin clínicas activas"
                message="Tu cuenta no tiene acceso activo a ninguna clínica. Pedí una invitación al administrador de tu clínica."
                class="odonto-card"
            >
                <Link
                    v-if="esAdminPlataforma"
                    :href="route('plataforma.clinicas.index')"
                    class="text-sm font-semibold text-odonto-primary hover:underline dark:text-[#74C8C5]"
                >Ir a Plataforma → Clínicas</Link>
            </AppEmptyState>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { Head } from "@inertiajs/vue3";
import Column from "primevue/column";
import DataTable from "primevue/datatable";
import Tag from "primevue/tag";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppEmptyState from "@/Components/App/AppEmptyState.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";
import { roleLabel, useClinic } from "@/Composables/useClinic";

// V1-7 — Equipo de la clínica elegida (solo lectura). La API exige clinic.members.read.
defineProps({
    miembros: { type: Array, default: () => [] },
    error: { type: String, default: null },
});

const { current } = useClinic();
const STATUS = {
    active: { label: "Activo", severity: "success" },
    suspended: { label: "Suspendido", severity: "warn" },
    revoked: { label: "Revocado", severity: "secondary" },
};
</script>

<template>
    <Head title="Equipo de la clínica" />

    <AuthenticatedLayout>
        <div class="p-8 max-w-5xl">
            <AppPageHeader
                title="Equipo de la clínica"
                :subtitle="current ? current.name : ''"
                icon="pi pi-users"
            >
                <template #actions><AppHomeButton /></template>
            </AppPageHeader>

            <div class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633]">
                <AppErrorState
                    v-if="error"
                    :kind="error"
                    :message="error === 'forbidden' ? 'Tu rol en esta clínica no permite ver el equipo.' : ''"
                />
                <AppEmptyState v-else-if="!miembros.length" icon="pi pi-users" title="Sin miembros" />
                <DataTable v-else :value="miembros" data-key="membership_id" size="small">
                    <Column header="Nombre">
                        <template #body="{ data }">
                            <p class="font-medium text-slate-700 dark:text-slate-200">{{ data.nombre || "—" }}</p>
                            <p class="text-xs text-slate-400">{{ data.email }}</p>
                        </template>
                    </Column>
                    <Column header="Roles">
                        <template #body="{ data }">
                            <span class="text-sm text-slate-600 dark:text-slate-300">
                                {{ data.roles.filter((r) => r.status === "active").map((r) => roleLabel(r.code)).join(" · ") || "—" }}
                            </span>
                        </template>
                    </Column>
                    <Column header="Estado">
                        <template #body="{ data }">
                            <Tag :value="STATUS[data.status]?.label ?? data.status" :severity="STATUS[data.status]?.severity ?? 'secondary'" />
                        </template>
                    </Column>
                </DataTable>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

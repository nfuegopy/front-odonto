<script setup>
import { route } from "ziggy-js";
import { ref, computed } from "vue";
import { Head, router } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import CreateForm from "./Partials/CreateForm.vue";
import EditForm from "./Partials/EditForm.vue";

import DataTable from "primevue/datatable";
import Column from "primevue/column";
import Button from "primevue/button";
import Dialog from "primevue/dialog";
import Tag from "primevue/tag";
import { useConfirm } from "primevue/useconfirm";
import { useToast } from "primevue/usetoast";

const props = defineProps({
    suscripciones:  Array,
    contribuyentes: Array,
});

const confirm = useConfirm();
const toast   = useToast();
const showCreate = ref(false);
const showEdit   = ref(false);
const selected   = ref(null);

const estadoSeverity = { ACTIVO: "success", MOROSO: "warn", CANCELADO: "danger" };

const openEdit = (item) => { selected.value = { ...item }; showEdit.value = true; };

const confirmDelete = (item) => {
    confirm.require({
        message: `¿Eliminar suscripción de "${item.contribuyente?.razon_social ?? 'contribuyente'}"?`,
        header: "Confirmar eliminación",
        icon: "pi pi-exclamation-triangle",
        rejectLabel: "Cancelar", acceptLabel: "Sí, eliminar",
        acceptClass: "p-button-danger", rejectClass: "p-button-secondary p-button-outlined",
        accept: () => {
            router.delete(route("cobranzas.suscripciones.destroy", item.id), {
                onSuccess: () => toast.add({ severity: "success", summary: "Eliminado", detail: "Suscripción eliminada.", life: 3000 }),
                onError: (e) => toast.add({ severity: "error", summary: "Error", detail: e.api_error ?? "Error al eliminar.", life: 5000 }),
            });
        },
    });
};

const formatDate = (d) => d ? new Date(d + 'T00:00:00').toLocaleDateString('es-PY', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '—';
</script>

<template>
    <Head title="Suscripciones" />
    <AuthenticatedLayout>
        <div class="p-6 md:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-xl font-bold text-slate-800 dark:text-slate-100">Suscripciones</h1>
                    <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">Estado comercial de cada contribuyente — controla acceso al sistema</p>
                </div>
                <Button label="Nueva Suscripción" icon="pi pi-plus" @click="showCreate = true"
                    class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-500 !font-semibold shrink-0" />
            </div>

            <div class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] overflow-hidden">
                <DataTable :value="suscripciones" :rows="15" paginator size="small" striped-rows table-style="min-width: 40rem">
                    <template #empty>
                        <div class="py-12 flex flex-col items-center">
                            <i class="pi pi-credit-card text-4xl text-slate-200 dark:text-slate-700 mb-3"></i>
                            <p class="text-slate-500 dark:text-slate-400 font-medium">Sin suscripciones</p>
                            <p class="text-slate-400 dark:text-slate-600 text-sm mt-1">Sin suscripción activa el contribuyente no puede cargar comprobantes.</p>
                        </div>
                    </template>

                    <Column header="Contribuyente" style="min-width: 14rem;">
                        <template #body="{ data }">
                            <div v-if="data.contribuyente">
                                <p class="font-medium text-slate-800 dark:text-slate-200 text-sm">{{ data.contribuyente.razon_social }}</p>
                                <code class="text-xs text-slate-400 font-mono">{{ data.contribuyente.ruc }}-{{ data.contribuyente.dv }}</code>
                            </div>
                        </template>
                    </Column>

                    <Column header="Estado" style="width: 9rem;">
                        <template #body="{ data }">
                            <Tag :value="data.estado" :severity="estadoSeverity[data.estado] ?? 'secondary'" />
                        </template>
                    </Column>

                    <Column header="Inicio" style="width: 9rem;">
                        <template #body="{ data }">
                            <span class="text-sm text-slate-500 dark:text-slate-400">{{ formatDate(data.fecha_inicio) }}</span>
                        </template>
                    </Column>

                    <Column header="Trial" style="width: 10rem;">
                        <template #body="{ data }">
                            <div v-if="data.es_trial" class="flex items-center gap-1">
                                <i class="pi pi-clock text-amber-500 text-sm"></i>
                                <span class="text-xs text-amber-600 dark:text-amber-400 font-medium">Hasta {{ formatDate(data.trial_hasta) }}</span>
                            </div>
                            <span v-else class="text-slate-300 dark:text-slate-600 text-xs">—</span>
                        </template>
                    </Column>

                    <Column header="Acciones" style="width: 8rem; text-align: center;">
                        <template #body="{ data }">
                            <div class="flex justify-center gap-1">
                                <Button @click="openEdit(data)" icon="pi pi-pencil" severity="info" text rounded size="small" v-tooltip.top="'Editar'" />
                                <Button @click="confirmDelete(data)" icon="pi pi-trash" severity="danger" text rounded size="small" v-tooltip.top="'Eliminar'" />
                            </div>
                        </template>
                    </Column>
                </DataTable>
            </div>
        </div>

        <Dialog v-model:visible="showCreate" modal header="Nueva Suscripción" :style="{ width: '34rem' }" :draggable="false">
            <CreateForm :contribuyentes="contribuyentes" @close="showCreate = false" />
        </Dialog>
        <Dialog v-model:visible="showEdit" modal header="Editar Suscripción" :style="{ width: '32rem' }" :draggable="false">
            <EditForm v-if="selected" :suscripcion="selected" @close="showEdit = false" />
        </Dialog>
    </AuthenticatedLayout>
</template>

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
    cuotas:         Array,
    suscripciones:  Array,
});

const confirm = useConfirm();
const toast   = useToast();
const showCreate = ref(false);
const showEdit   = ref(false);
const selected   = ref(null);

const estadoSeverity = { PENDIENTE: "warn", PAGADO: "success", VENCIDO: "danger" };

const openEdit = (item) => { selected.value = { ...item }; showEdit.value = true; };

const confirmDelete = (item) => {
    confirm.require({
        message: "¿Eliminar esta cuota de pago?",
        header: "Confirmar eliminación",
        icon: "pi pi-exclamation-triangle",
        rejectLabel: "Cancelar", acceptLabel: "Sí, eliminar",
        acceptClass: "p-button-danger", rejectClass: "p-button-secondary p-button-outlined",
        accept: () => {
            router.delete(route("cobranzas.cuotas-pagos.destroy", item.id), {
                onSuccess: () => toast.add({ severity: "success", summary: "Eliminado", detail: "Cuota eliminada.", life: 3000 }),
                onError: (e) => toast.add({ severity: "error", summary: "Error", detail: e.api_error ?? "Error al eliminar.", life: 5000 }),
            });
        },
    });
};

const formatDate   = (d) => d ? new Date(d + 'T00:00:00').toLocaleDateString('es-PY', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '—';
const formatMonto  = (m) => m != null ? Number(m).toLocaleString('es-PY') + ' Gs.' : '—';
const contribuyenteDesusc = (s) => s?.contribuyente?.razon_social ?? s?.contribuyente_id ?? '—';
</script>

<template>
    <Head title="Cuotas y Pagos" />
    <AuthenticatedLayout>
        <div class="p-6 md:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-xl font-bold text-slate-800 dark:text-slate-100">Cuotas y Pagos</h1>
                    <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">Historial de cuotas asociadas a cada suscripción</p>
                </div>
                <Button label="Registrar Cuota" icon="pi pi-plus" @click="showCreate = true"
                    class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-500 !font-semibold shrink-0" />
            </div>

            <div class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] overflow-hidden">
                <DataTable :value="cuotas" :rows="15" paginator size="small" striped-rows table-style="min-width: 40rem">
                    <template #empty>
                        <div class="py-12 flex flex-col items-center">
                            <i class="pi pi-wallet text-4xl text-slate-200 dark:text-slate-700 mb-3"></i>
                            <p class="text-slate-500 dark:text-slate-400 font-medium">Sin cuotas registradas</p>
                        </div>
                    </template>

                    <Column header="Contribuyente" style="min-width: 14rem;">
                        <template #body="{ data }">
                            <span class="font-medium text-slate-800 dark:text-slate-200 text-sm">
                                {{ contribuyenteDesusc(data.suscripcion) }}
                            </span>
                        </template>
                    </Column>

                    <Column header="Monto" style="width: 10rem;">
                        <template #body="{ data }">
                            <span class="font-mono text-sm text-slate-700 dark:text-slate-300">{{ formatMonto(data.monto) }}</span>
                        </template>
                    </Column>

                    <Column header="Vencimiento" style="width: 9rem;">
                        <template #body="{ data }">
                            <span class="text-sm text-slate-500 dark:text-slate-400">{{ formatDate(data.fecha_vencimiento) }}</span>
                        </template>
                    </Column>

                    <Column header="Fecha pago" style="width: 9rem;">
                        <template #body="{ data }">
                            <span class="text-sm" :class="data.fecha_pago ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-300 dark:text-slate-600'">
                                {{ formatDate(data.fecha_pago) }}
                            </span>
                        </template>
                    </Column>

                    <Column header="Estado" style="width: 9rem;">
                        <template #body="{ data }">
                            <Tag :value="data.estado" :severity="estadoSeverity[data.estado] ?? 'secondary'" />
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

        <Dialog v-model:visible="showCreate" modal header="Registrar Cuota" :style="{ width: '32rem' }" :draggable="false">
            <CreateForm :suscripciones="suscripciones" @close="showCreate = false" />
        </Dialog>
        <Dialog v-model:visible="showEdit" modal header="Editar Cuota" :style="{ width: '32rem' }" :draggable="false">
            <EditForm v-if="selected" :cuota="selected" @close="showEdit = false" />
        </Dialog>
    </AuthenticatedLayout>
</template>

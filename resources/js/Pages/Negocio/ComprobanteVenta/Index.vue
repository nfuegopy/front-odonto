<script setup>
import { route } from "ziggy-js";
import { ref } from "vue";
import { Head, router } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import CreateForm from "./Partials/CreateForm.vue";
import EditForm from "./Partials/EditForm.vue";

import DataTable from "primevue/datatable";
import Column from "primevue/column";
import Button from "primevue/button";
import Dialog from "primevue/dialog";
import Select from "primevue/select";
import Tag from "primevue/tag";
import { useConfirm } from "primevue/useconfirm";
import { useToast } from "primevue/usetoast";

const props = defineProps({
    comprobantes:   Array,
    contribuyentes: Array,
    filtros:        Object,
});

const confirm = useConfirm();
const toast   = useToast();

const showCreate = ref(false);
const showEdit   = ref(false);
const selected   = ref(null);

const filtroContribuyente = ref(props.filtros?.contribuyente_id ? Number(props.filtros.contribuyente_id) : null);
const filtroEstado        = ref(props.filtros?.estado_ocr ?? null);

const contribuyenteOpciones = props.contribuyentes.map((c) => ({
    value: c.id,
    label: `${c.razon_social} (${c.ruc}-${c.dv})`,
}));

const estadoOpciones = [
    { value: "EN_COLA",              label: "En Cola" },
    { value: "PROCESANDO",           label: "Procesando" },
    { value: "AUTO_PROCESADO",       label: "Auto Procesado" },
    { value: "REQUIERE_REVISION",    label: "Requiere Revisión" },
    { value: "VERIFICADO_HUMANO",    label: "Verificado" },
    { value: "ERROR_PROCESAMIENTO",  label: "Error" },
];

const estadoSeverity = {
    EN_COLA:             "secondary",
    PROCESANDO:          "info",
    AUTO_PROCESADO:      "success",
    REQUIERE_REVISION:   "warn",
    VERIFICADO_HUMANO:   "success",
    ERROR_PROCESAMIENTO: "danger",
};

const applyFilter = () => {
    const params = {};
    if (filtroContribuyente.value) params.contribuyente_id = filtroContribuyente.value;
    if (filtroEstado.value)        params.estado_ocr        = filtroEstado.value;
    router.get(route("negocio.comprobantes-ventas.index"), params, { preserveState: true, replace: true });
};

const clearFilter = () => {
    filtroContribuyente.value = null;
    filtroEstado.value        = null;
    router.get(route("negocio.comprobantes-ventas.index"), {}, { preserveState: false });
};

const openEdit = (item) => {
    selected.value = { ...item };
    showEdit.value = true;
};

const reclamar = (item) => {
    confirm.require({
        message: `¿Reclamar el comprobante ${item.nro_comprobante} para revisión manual?`,
        header:  "Confirmar reclamo",
        icon:    "pi pi-exclamation-circle",
        rejectLabel:  "Cancelar",
        acceptLabel:  "Sí, reclamar",
        acceptClass:  "p-button-warning",
        rejectClass:  "p-button-secondary p-button-outlined",
        accept: () => {
            router.post(route("negocio.comprobantes-ventas.reclamar", item.id), {}, {
                onError: (errors) =>
                    toast.add({ severity: "error", summary: "Error", detail: errors.api_error ?? "No se pudo reclamar.", life: 5000 }),
            });
        },
    });
};

const confirmDelete = (item) => {
    confirm.require({
        message: `¿Eliminar el comprobante de venta ${item.nro_comprobante}? (soft delete)`,
        header:  "Confirmar eliminación",
        icon:    "pi pi-exclamation-triangle",
        rejectLabel:  "Cancelar",
        acceptLabel:  "Sí, eliminar",
        acceptClass:  "p-button-danger",
        rejectClass:  "p-button-secondary p-button-outlined",
        accept: () => {
            router.delete(route("negocio.comprobantes-ventas.destroy", item.id), {
                onSuccess: () =>
                    toast.add({ severity: "success", summary: "Eliminado", detail: "Comprobante de venta eliminado.", life: 3000 }),
                onError: (errors) =>
                    toast.add({ severity: "error", summary: "Error", detail: errors.api_error ?? "No se pudo eliminar.", life: 5000 }),
            });
        },
    });
};

const formatGS   = (val) => val != null ? Number(val).toLocaleString("es-PY") + " Gs." : "—";
const formatFecha = (val) => val ? val.slice(0, 10) : "—";
</script>

<template>
    <Head title="Comprobantes de Venta" />

    <AuthenticatedLayout>
        <div class="p-6 md:p-8">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
                <div>
                    <h1 class="text-xl font-bold text-slate-800 dark:text-slate-100">Comprobantes de Venta</h1>
                    <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">
                        Facturas y documentos de venta emitidos por contribuyente
                    </p>
                </div>
                <Button
                    label="Nuevo Comprobante"
                    icon="pi pi-plus"
                    @click="showCreate = true"
                    class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-500 !font-semibold shrink-0"
                />
            </div>

            <!-- Filtros -->
            <div class="flex flex-wrap gap-3 mb-5 p-4 bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633]">
                <div class="flex-1 min-w-48">
                    <Select
                        v-model="filtroContribuyente"
                        :options="contribuyenteOpciones"
                        option-label="label"
                        option-value="value"
                        placeholder="Todos los contribuyentes"
                        filter
                        show-clear
                        class="w-full"
                    />
                </div>
                <div class="flex-1 min-w-40">
                    <Select
                        v-model="filtroEstado"
                        :options="estadoOpciones"
                        option-label="label"
                        option-value="value"
                        placeholder="Todos los estados OCR"
                        show-clear
                        class="w-full"
                    />
                </div>
                <div class="flex gap-2">
                    <Button label="Filtrar" icon="pi pi-search" @click="applyFilter"
                        class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-500" />
                    <Button label="Limpiar" icon="pi pi-times" severity="secondary" outlined @click="clearFilter" />
                </div>
            </div>

            <!-- Tabla -->
            <div class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] overflow-hidden">
                <DataTable
                    :value="comprobantes"
                    :rows="15"
                    paginator
                    paginator-template="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink RowsPerPageDropdown"
                    :rows-per-page-options="[10, 15, 25]"
                    striped-rows
                    size="small"
                    table-style="min-width: 60rem"
                >
                    <template #empty>
                        <div class="py-12 flex flex-col items-center text-center">
                            <i class="pi pi-file-export text-4xl text-slate-200 dark:text-slate-700 mb-3"></i>
                            <p class="text-slate-500 dark:text-slate-400 font-medium">Sin comprobantes de venta</p>
                            <p class="text-slate-400 dark:text-slate-600 text-sm mt-1">Registrá el primero con el botón de arriba.</p>
                        </div>
                    </template>

                    <Column header="Contribuyente" style="min-width: 12rem;">
                        <template #body="{ data }">
                            <span class="font-medium text-slate-800 dark:text-slate-200 text-sm">
                                {{ data.contribuyente?.razon_social ?? "—" }}
                            </span>
                        </template>
                    </Column>

                    <Column header="Cliente" style="min-width: 13rem;">
                        <template #body="{ data }">
                            <div>
                                <p class="text-sm text-slate-700 dark:text-slate-300">{{ data.razon_social_cliente }}</p>
                                <code class="text-xs text-slate-400 dark:text-slate-500 font-mono">{{ data.ruc_cliente }}</code>
                            </div>
                        </template>
                    </Column>

                    <Column header="Nro. Comprobante" style="width: 11rem;">
                        <template #body="{ data }">
                            <code class="text-xs bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 px-2 py-0.5 rounded font-mono">
                                {{ data.nro_comprobante }}
                            </code>
                        </template>
                    </Column>

                    <Column header="Fecha" style="width: 8rem;">
                        <template #body="{ data }">
                            <span class="text-sm text-slate-600 dark:text-slate-400">{{ formatFecha(data.fecha_emision) }}</span>
                        </template>
                    </Column>

                    <Column header="Monto Total" style="width: 10rem; text-align: right;">
                        <template #body="{ data }">
                            <span class="font-mono text-sm font-semibold text-slate-800 dark:text-slate-200">
                                {{ formatGS(data.monto_total) }}
                            </span>
                        </template>
                    </Column>

                    <Column header="Estado OCR" style="width: 11rem;">
                        <template #body="{ data }">
                            <Tag
                                v-if="data.estado_ocr"
                                :value="estadoOpciones.find(e => e.value === data.estado_ocr)?.label ?? data.estado_ocr"
                                :severity="estadoSeverity[data.estado_ocr] ?? 'secondary'"
                            />
                            <span v-else class="text-slate-300 dark:text-slate-600 text-xs italic">—</span>
                        </template>
                    </Column>

                    <Column header="Acciones" style="width: 10rem; text-align: center;">
                        <template #body="{ data }">
                            <div class="flex justify-center gap-1">
                                <Button
                                    v-if="data.estado_ocr === 'REQUIERE_REVISION'"
                                    @click="reclamar(data)"
                                    icon="pi pi-user-edit"
                                    severity="warn"
                                    text rounded size="small"
                                    v-tooltip.top="'Reclamar para revisión'"
                                />
                                <Button @click="openEdit(data)" icon="pi pi-pencil" severity="info" text rounded size="small" v-tooltip.top="'Editar'" />
                                <Button @click="confirmDelete(data)" icon="pi pi-trash" severity="danger" text rounded size="small" v-tooltip.top="'Eliminar'" />
                            </div>
                        </template>
                    </Column>
                </DataTable>
            </div>
        </div>

        <!-- Dialogs -->
        <Dialog v-model:visible="showCreate" modal header="Nuevo Comprobante de Venta" :style="{ width: '48rem' }" :draggable="false">
            <CreateForm :contribuyentes="contribuyentes" @close="showCreate = false" />
        </Dialog>

        <Dialog v-model:visible="showEdit" modal header="Editar Comprobante de Venta" :style="{ width: '48rem' }" :draggable="false">
            <EditForm v-if="selected" :comprobante="selected" @close="showEdit = false" />
        </Dialog>
    </AuthenticatedLayout>
</template>

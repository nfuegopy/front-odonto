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
    contribuyentes:  Array,
    personas:        Array,
    tiposDocumento:  Array,
});

const confirm = useConfirm();
const toast = useToast();

const showCreate = ref(false);
const showEdit = ref(false);
const selected = ref(null);

const tipoSeverity = {
    IVA_GENERAL:  "info",
    IRP_RSP:      "warn",
    IRE_RESIMPLE: "success",
};
const tipoLabel = {
    IVA_GENERAL:  "IVA General",
    IRP_RSP:      "IRP-RSP",
    IRE_RESIMPLE: "IRE RESIMPLE",
};

const openEdit = (item) => {
    selected.value = { ...item };
    showEdit.value = true;
};

const confirmDelete = (item) => {
    confirm.require({
        message: `¿Eliminar a "${item.razon_social}"? Esta acción es reversible (soft delete).`,
        header: "Confirmar eliminación",
        icon: "pi pi-exclamation-triangle",
        rejectLabel: "Cancelar",
        acceptLabel: "Sí, eliminar",
        acceptClass: "p-button-danger",
        rejectClass: "p-button-secondary p-button-outlined",
        accept: () => {
            router.delete(route("negocio.contribuyentes.destroy", item.id), {
                onSuccess: () =>
                    toast.add({ severity: "success", summary: "Eliminado", detail: `${item.razon_social} eliminado.`, life: 3000 }),
                onError: (errors) =>
                    toast.add({ severity: "error", summary: "Error", detail: errors.api_error ?? "No se pudo eliminar.", life: 5000 }),
            });
        },
    });
};
</script>

<template>
    <Head title="Contribuyentes" />

    <AuthenticatedLayout>
        <div class="p-6 md:p-8">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-xl font-bold text-slate-800 dark:text-slate-100">Contribuyentes</h1>
                    <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">
                        Empresas y personas físicas con RUC registradas en el sistema
                    </p>
                </div>
                <Button
                    label="Nuevo Contribuyente"
                    icon="pi pi-plus"
                    @click="showCreate = true"
                    class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-500 !font-semibold shrink-0"
                />
            </div>

            <!-- Table -->
            <div class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] overflow-hidden transition-colors duration-200">
                <DataTable
                    :value="contribuyentes"
                    :rows="15"
                    paginator
                    paginator-template="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink RowsPerPageDropdown"
                    :rows-per-page-options="[10, 15, 25]"
                    striped-rows
                    size="small"
                    table-style="min-width: 50rem"
                >
                    <template #empty>
                        <div class="py-12 flex flex-col items-center text-center">
                            <i class="pi pi-building text-4xl text-slate-200 dark:text-slate-700 mb-3"></i>
                            <p class="text-slate-500 dark:text-slate-400 font-medium">Sin contribuyentes</p>
                            <p class="text-slate-400 dark:text-slate-600 text-sm mt-1">Creá el primero usando el botón de arriba.</p>
                        </div>
                    </template>

                    <Column field="razon_social" header="Razón Social" sortable style="min-width: 14rem;">
                        <template #body="{ data }">
                            <span class="font-medium text-slate-800 dark:text-slate-200">{{ data.razon_social }}</span>
                        </template>
                    </Column>

                    <Column header="RUC" style="width: 10rem;">
                        <template #body="{ data }">
                            <code class="text-xs bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 px-2 py-0.5 rounded font-mono">
                                {{ data.ruc }}-{{ data.dv }}
                            </code>
                        </template>
                    </Column>

                    <Column header="Tipo Impuesto" style="width: 11rem;">
                        <template #body="{ data }">
                            <Tag
                                :value="tipoLabel[data.tipo_impuesto] ?? data.tipo_impuesto"
                                :severity="tipoSeverity[data.tipo_impuesto] ?? 'secondary'"
                            />
                        </template>
                    </Column>

                    <Column header="Persona Vinculada" style="min-width: 12rem;">
                        <template #body="{ data }">
                            <span v-if="data.persona" class="text-slate-600 dark:text-slate-400">
                                {{ data.persona.nombre }} {{ data.persona.apellido }}
                            </span>
                            <span v-else class="text-slate-300 dark:text-slate-600 italic text-xs">Sin persona</span>
                        </template>
                    </Column>

                    <Column header="Acciones" style="width: 8rem; text-align: center;">
                        <template #body="{ data }">
                            <div class="flex justify-center gap-1">
                                <Button
                                    @click="openEdit(data)"
                                    icon="pi pi-pencil"
                                    severity="info"
                                    text rounded size="small"
                                    v-tooltip.top="'Editar'"
                                />
                                <Button
                                    @click="confirmDelete(data)"
                                    icon="pi pi-trash"
                                    severity="danger"
                                    text rounded size="small"
                                    v-tooltip.top="'Eliminar'"
                                />
                            </div>
                        </template>
                    </Column>
                </DataTable>
            </div>
        </div>

        <!-- Dialogs -->
        <Dialog v-model:visible="showCreate" modal header="Nuevo Contribuyente" :style="{ width: '40rem' }" :draggable="false">
            <CreateForm :personas="personas" :tipos-documento="tiposDocumento" @close="showCreate = false" />
        </Dialog>

        <Dialog v-model:visible="showEdit" modal header="Editar Contribuyente" :style="{ width: '34rem' }" :draggable="false">
            <EditForm v-if="selected" :contribuyente="selected" @close="showEdit = false" />
        </Dialog>
    </AuthenticatedLayout>
</template>

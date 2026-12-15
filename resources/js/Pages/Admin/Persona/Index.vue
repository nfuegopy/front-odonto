<script setup>
import { route } from "ziggy-js";
import { ref } from "vue";
import { Head, router } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import CreateForm from "./Partials/CreateForm.vue";
import EditForm from "./Partials/EditForm.vue";

import DataTable from "primevue/datatable";
import Column from "primevue/column";
import Message from "primevue/message";
import Button from "primevue/button";
import Dialog from "primevue/dialog";
import { useConfirm } from "primevue/useconfirm";
import { useToast } from "primevue/usetoast";

const props = defineProps({
    personas:       Array,
    tiposDocumento: Array,
    error:          { type: String, default: null },
});

const confirm  = useConfirm();
const toast    = useToast();
const showCreate = ref(false);
const showEdit   = ref(false);
const selected   = ref(null);

const openEdit = (item) => { selected.value = { ...item }; showEdit.value = true; };

const confirmDelete = (item) => {
    confirm.require({
        message: `¿Eliminar a "${item.nombre} ${item.apellido}"?`,
        header: "Confirmar eliminación",
        icon: "pi pi-exclamation-triangle",
        rejectLabel: "Cancelar",
        acceptLabel: "Sí, eliminar",
        acceptClass: "p-button-danger",
        rejectClass: "p-button-secondary p-button-outlined",
        accept: () => {
            router.delete(route("admin.persona.destroy", item.id), {
                onSuccess: () => toast.add({ severity: "success", summary: "Eliminado", detail: `${item.nombre} ${item.apellido} eliminado.`, life: 3000 }),
                onError: (e) => toast.add({ severity: "error", summary: "Error", detail: e.api_error ?? "No se pudo eliminar.", life: 5000 }),
            });
        },
    });
};
</script>

<template>
    <Head title="Personas" />
    <AuthenticatedLayout>
        <div class="p-6 md:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-xl font-bold text-slate-800 dark:text-slate-100">Personas</h1>
                    <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">
                        Personas físicas o jurídicas — pueden o no tener acceso al sistema
                    </p>
                </div>
                <Button
                    label="Nueva Persona"
                    icon="pi pi-plus"
                    @click="showCreate = true"
                    class="!bg-teal-600 !border-teal-600 hover:!bg-teal-500 !font-semibold shrink-0"
                />
            </div>

            <Message v-if="error" severity="error" :closable="false" class="mb-4">{{ error }}</Message>
            <div v-else class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] overflow-hidden">
                <DataTable
                    :value="personas"
                    :rows="15"
                    paginator
                    size="small"
                    striped-rows
                    table-style="min-width: 40rem"
                >
                    <template #empty>
                        <div class="py-12 flex flex-col items-center">
                            <i class="pi pi-user text-4xl text-slate-200 dark:text-slate-700 mb-3"></i>
                            <p class="text-slate-500 dark:text-slate-400 font-medium">Sin personas registradas</p>
                        </div>
                    </template>

                    <Column header="Nombre" style="min-width: 12rem;">
                        <template #body="{ data }">
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-full bg-teal-100 dark:bg-teal-950/50 flex items-center justify-center text-teal-600 dark:text-teal-400 text-xs font-bold flex-shrink-0">
                                    {{ (data.nombre[0] + data.apellido[0]).toUpperCase() }}
                                </div>
                                <span class="font-medium text-slate-800 dark:text-slate-200">{{ data.nombre }} {{ data.apellido }}</span>
                            </div>
                        </template>
                    </Column>

                    <Column header="Teléfono" style="width: 10rem;">
                        <template #body="{ data }">
                            <span class="text-slate-500 dark:text-slate-400 text-sm">{{ data.telefono ?? '—' }}</span>
                        </template>
                    </Column>

                    <Column header="Documentos" style="min-width: 12rem;">
                        <template #body="{ data }">
                            <div v-if="data.documentos?.length" class="flex flex-wrap gap-1">
                                <code
                                    v-for="doc in data.documentos"
                                    :key="doc.id"
                                    class="text-xs bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 px-2 py-0.5 rounded font-mono"
                                >
                                    {{ doc.numero }}
                                </code>
                            </div>
                            <span v-else class="text-slate-300 dark:text-slate-600 text-xs italic">Sin documentos</span>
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

        <Dialog v-model:visible="showCreate" modal header="Nueva Persona" :style="{ width: '38rem' }" :draggable="false">
            <CreateForm :tipos-documento="tiposDocumento" @close="showCreate = false" />
        </Dialog>
        <Dialog v-model:visible="showEdit" modal header="Editar Persona" :style="{ width: '36rem' }" :draggable="false">
            <EditForm v-if="selected" :persona="selected" @close="showEdit = false" />
        </Dialog>
    </AuthenticatedLayout>
</template>

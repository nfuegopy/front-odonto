<script setup>
import { route } from "ziggy-js";
import { ref, computed } from "vue";
import { Head, router, useForm } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";

import DataTable from "primevue/datatable";
import Column from "primevue/column";
import Button from "primevue/button";
import Dialog from "primevue/dialog";
import Select from "primevue/select";
import Message from "primevue/message";
import Tag from "primevue/tag";
import { useConfirm } from "primevue/useconfirm";
import { useToast } from "primevue/usetoast";

const props = defineProps({
    asignaciones:   Array,
    usuarios:       Array,
    contribuyentes: Array,
});

const confirm = useConfirm();
const toast   = useToast();
const showCreate = ref(false);

// Helper: nombre de usuario
const nombreUsuario = (u) => {
    if (!u) return "—";
    const p = u.persona;
    return p ? `${p.nombre} ${p.apellido}` : u.email;
};

// Form de creación
const form = useForm({ usuario_id: null, contribuyente_id: null });

const usuarioOpciones = computed(() =>
    props.usuarios.map((u) => ({
        value: u.id,
        label: `${nombreUsuario(u)} — ${u.email}`,
    }))
);
const contribuyenteOpciones = computed(() =>
    props.contribuyentes.map((c) => ({
        value: c.id,
        label: `${c.razon_social} (${c.ruc}-${c.dv})`,
    }))
);

const submit = () => {
    form.post(route("negocio.asignaciones-contables.store"), {
        onSuccess: () => { showCreate.value = false; form.reset(); },
    });
};

const confirmDelete = (item) => {
    const usuarioNombre = nombreUsuario(item.usuario);
    const contribNombre = item.contribuyente?.razon_social ?? "—";
    confirm.require({
        message: `¿Eliminar asignación de "${usuarioNombre}" sobre "${contribNombre}"?`,
        header: "Confirmar eliminación",
        icon: "pi pi-exclamation-triangle",
        rejectLabel: "Cancelar",
        acceptLabel: "Sí, eliminar",
        acceptClass: "p-button-danger",
        rejectClass: "p-button-secondary p-button-outlined",
        accept: () => {
            router.delete(route("negocio.asignaciones-contables.destroy", item.id), {
                onSuccess: () => toast.add({ severity: "success", summary: "Eliminado", detail: "Asignación eliminada.", life: 3000 }),
                onError: (e) => toast.add({ severity: "error", summary: "Error", detail: e.api_error ?? "No se pudo eliminar.", life: 5000 }),
            });
        },
    });
};
</script>

<template>
    <Head title="Asignaciones Contables" />
    <AuthenticatedLayout>
        <div class="p-6 md:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-xl font-bold text-slate-800 dark:text-slate-100">Asignaciones Contables</h1>
                    <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">
                        Vincula contadores con los contribuyentes que atienden — requerido para usar el OCR
                    </p>
                </div>
                <Button label="Nueva Asignación" icon="pi pi-plus" @click="showCreate = true"
                    class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-500 !font-semibold shrink-0" />
            </div>

            <div class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] overflow-hidden">
                <DataTable :value="asignaciones" :rows="15" paginator size="small" striped-rows table-style="min-width: 40rem">
                    <template #empty>
                        <div class="py-12 flex flex-col items-center">
                            <i class="pi pi-link text-4xl text-slate-200 dark:text-slate-700 mb-3"></i>
                            <p class="text-slate-500 dark:text-slate-400 font-medium">Sin asignaciones</p>
                            <p class="text-slate-400 dark:text-slate-600 text-sm mt-1">Sin asignaciones no se puede usar el OCR para un contribuyente.</p>
                        </div>
                    </template>

                    <Column header="Contador / Usuario" style="min-width: 14rem;">
                        <template #body="{ data }">
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-full bg-indigo-100 dark:bg-indigo-950/50 flex items-center justify-center text-indigo-600 dark:text-indigo-400 text-xs font-bold flex-shrink-0">
                                    {{ (nombreUsuario(data.usuario)?.[0] ?? '?').toUpperCase() }}
                                </div>
                                <div>
                                    <p class="font-medium text-slate-800 dark:text-slate-200 text-sm">{{ nombreUsuario(data.usuario) }}</p>
                                    <p class="text-xs text-slate-400">{{ data.usuario?.email }}</p>
                                </div>
                            </div>
                        </template>
                    </Column>

                    <Column header="Contribuyente" style="min-width: 14rem;">
                        <template #body="{ data }">
                            <div v-if="data.contribuyente">
                                <p class="font-medium text-slate-700 dark:text-slate-300 text-sm">{{ data.contribuyente.razon_social }}</p>
                                <code class="text-xs bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 px-1.5 py-0.5 rounded font-mono">
                                    {{ data.contribuyente.ruc }}-{{ data.contribuyente.dv }}
                                </code>
                            </div>
                        </template>
                    </Column>

                    <Column header="Desde" style="width: 10rem;">
                        <template #body="{ data }">
                            <span class="text-slate-500 dark:text-slate-400 text-sm">
                                {{ data.created_at ? new Date(data.created_at).toLocaleDateString('es-PY') : '—' }}
                            </span>
                        </template>
                    </Column>

                    <Column header="Acciones" style="width: 7rem; text-align: center;">
                        <template #body="{ data }">
                            <Button @click="confirmDelete(data)" icon="pi pi-trash" severity="danger" text rounded size="small" v-tooltip.top="'Quitar asignación'" />
                        </template>
                    </Column>
                </DataTable>
            </div>
        </div>

        <!-- Dialog crear -->
        <Dialog v-model:visible="showCreate" modal header="Nueva Asignación Contable" :style="{ width: '36rem' }" :draggable="false">
            <form @submit.prevent="submit" class="space-y-4 pt-2">
                <Message v-if="form.errors.api_error" severity="error" :closable="false">{{ form.errors.api_error }}</Message>

                <div class="p-3 rounded-lg bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-100 dark:border-indigo-900/50 text-sm text-indigo-700 dark:text-indigo-300">
                    <i class="pi pi-info-circle mr-2"></i>
                    El contador seleccionado podrá procesar comprobantes vía OCR para el contribuyente asignado.
                </div>

                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Contador (Usuario) *</label>
                    <Select v-model="form.usuario_id" :options="usuarioOpciones" option-label="label" option-value="value"
                        placeholder="Seleccionar usuario..." filter filter-placeholder="Buscar..." :invalid="!!form.errors.usuario_id" class="w-full" />
                </div>

                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Contribuyente *</label>
                    <Select v-model="form.contribuyente_id" :options="contribuyenteOpciones" option-label="label" option-value="value"
                        placeholder="Seleccionar contribuyente..." filter filter-placeholder="Buscar por razón social..." :invalid="!!form.errors.contribuyente_id" class="w-full" />
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <Button type="button" label="Cancelar" severity="secondary" outlined @click="showCreate = false" :disabled="form.processing" />
                    <Button type="submit" label="Crear Asignación" icon="pi pi-check" :loading="form.processing"
                        class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-500" />
                </div>
            </form>
        </Dialog>
    </AuthenticatedLayout>
</template>

<script setup>
import { computed, ref } from "vue";
import { Head, router, useForm } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import DataTable from "primevue/datatable";
import Column from "primevue/column";
import Button from "primevue/button";
import Dialog from "primevue/dialog";
import InputText from "primevue/inputtext";
import InputNumber from "primevue/inputnumber";
import Select from "primevue/select";
import Checkbox from "primevue/checkbox";
import Tag from "primevue/tag";
import Message from "primevue/message";
import { route } from "ziggy-js";

const props = defineProps({
    hallazgos: { type: Array, default: () => [] },
    error: { type: String, default: null },
});

const busqueda = ref("");
const hallazgosFiltrados = computed(() => {
    const q = busqueda.value.trim().toLowerCase();
    if (!q) return props.hallazgos;
    return props.hallazgos.filter(
        (h) =>
            String(h.name ?? "").toLowerCase().includes(q) ||
            String(h.code ?? "").toLowerCase().includes(q) ||
            String(h.category ?? "").toLowerCase().includes(q)
    );
});

const appliesOptions = [
    { label: "Pieza dental", value: "tooth" },
    { label: "Superficie", value: "surface" },
    { label: "Pieza o superficie", value: "both" },
];

const categoryOptions = [
    { label: "Condición", value: "condition" },
    { label: "Restauración", value: "restoration" },
    { label: "Ausencia", value: "absence" },
    { label: "Prótesis", value: "prosthesis" },
    { label: "Otro", value: "other" },
];

const appliesLabel = (val) => appliesOptions.find((o) => o.value === val)?.label ?? val;
const categoryLabel = (val) => categoryOptions.find((o) => o.value === val)?.label ?? val;

const dialogVisible = ref(false);
const editing = ref(null);

const form = useForm({
    code: "",
    name: "",
    applies_to: "surface",
    category: "condition",
    color: "#D32F2F",
    is_absence: false,
    sort_order: 100,
});

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.applies_to = "surface";
    form.category = "condition";
    form.color = "#D32F2F";
    form.is_absence = false;
    form.sort_order = 100;
    dialogVisible.value = true;
};

const openEdit = (row) => {
    editing.value = row;
    form.clearErrors();
    form.code = row.code;
    form.name = row.name;
    form.applies_to = row.applies_to;
    form.category = row.category;
    form.color = row.color;
    form.is_absence = Boolean(row.is_absence);
    form.sort_order = Number(row.sort_order ?? 100);
    dialogVisible.value = true;
};

const submit = () => {
    if (editing.value) {
        form.patch(route("plataforma.catalogos.hallazgos.update", editing.value.id), {
            preserveScroll: true,
            onSuccess: () => { dialogVisible.value = false; },
        });
    } else {
        form.post(route("plataforma.catalogos.hallazgos.store"), {
            preserveScroll: true,
            onSuccess: () => { dialogVisible.value = false; },
        });
    }
};

const toggleStatus = (row) => {
    router.post(
        route("plataforma.catalogos.hallazgos.estado", row.id),
        { active: !row.active },
        { preserveScroll: true }
    );
};
</script>

<template>
    <Head title="Hallazgos dentales" />
    <AuthenticatedLayout>
        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-odonto-deep dark:text-white">Hallazgos dentales</h1>
                    <p class="text-sm text-odonto-muted dark:text-[#9CB3C4]">
                        Catálogo global del odontograma. Los registros no se eliminan: se desactivan para preservar el historial clínico.
                    </p>
                </div>
                <Button v-if="!error" label="Nuevo hallazgo" icon="pi pi-plus" @click="openCreate" />
            </div>

            <Message v-if="error" severity="error" :closable="false">{{ error }}</Message>

            <div v-else class="bg-white dark:bg-[#12222F] rounded-2xl border border-[var(--odonto-border)] p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <InputText v-model="busqueda" placeholder="Buscar por código, nombre o categoría..." class="w-full sm:w-80" />
                    <span class="text-xs text-odonto-muted dark:text-[#9CB3C4]">
                        {{ hallazgosFiltrados.length }} hallazgo(s)
                    </span>
                </div>
                <DataTable
                    :value="hallazgosFiltrados"
                    data-key="id"
                    striped-rows
                    paginator
                    :rows="10"
                    :rows-per-page-options="[10, 25, 50]"
                    responsive-layout="scroll"
                    empty-message="Sin hallazgos cargados."
                >
                    <Column field="sort_order" header="Orden" style="width: 75px" />
                    <Column field="code" header="Código">
                        <template #body="{ data }">
                            <code class="text-xs px-2 py-0.5 rounded bg-slate-100 dark:bg-[#1B3142]">{{ data.code }}</code>
                        </template>
                    </Column>
                    <Column field="name" header="Nombre" />
                    <Column header="Alcance">
                        <template #body="{ data }">{{ appliesLabel(data.applies_to) }}</template>
                    </Column>
                    <Column header="Categoría">
                        <template #body="{ data }">{{ categoryLabel(data.category) }}</template>
                    </Column>
                    <Column header="Color" style="width: 120px">
                        <template #body="{ data }">
                            <div class="flex items-center gap-2">
                                <span class="w-4 h-4 rounded-full border border-slate-300" :style="{ backgroundColor: data.color }"></span>
                                <span class="text-xs font-mono">{{ data.color }}</span>
                            </div>
                        </template>
                    </Column>
                    <Column header="Estado" style="width: 110px">
                        <template #body="{ data }">
                            <Tag :value="data.active ? 'Activo' : 'Inactivo'" :severity="data.active ? 'success' : 'secondary'" />
                        </template>
                    </Column>
                    <Column header="Acciones" style="width: 190px">
                        <template #body="{ data }">
                            <div class="flex items-center gap-1">
                                <Button icon="pi pi-pencil" text rounded size="small" aria-label="Editar" @click="openEdit(data)" />
                                <Button
                                    :label="data.active ? 'Desactivar' : 'Activar'"
                                    :severity="data.active ? 'warning' : 'success'"
                                    text
                                    size="small"
                                    @click="toggleStatus(data)"
                                />
                            </div>
                        </template>
                    </Column>
                </DataTable>
            </div>
        </div>

        <Dialog v-model:visible="dialogVisible" modal :header="editing ? 'Editar hallazgo' : 'Nuevo hallazgo'" :style="{ width: '30rem' }">
            <form @submit.prevent="submit" novalidate class="space-y-4 pt-2">
                <Message v-if="form.errors.api_error" severity="error" :closable="false">{{ form.errors.api_error }}</Message>

                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Código *</label>
                    <InputText v-model="form.code" :disabled="!!editing" placeholder="ej: caries_incipiente" :invalid="!!form.errors.code" class="w-full" />
                    <small v-if="editing" class="text-xs text-slate-400">El código es estable y no se modifica para preservar registros históricos.</small>
                    <p v-if="form.errors.code" class="text-xs text-red-500">{{ form.errors.code }}</p>
                </div>

                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nombre *</label>
                    <InputText v-model="form.name" :invalid="!!form.errors.name" class="w-full" />
                    <p v-if="form.errors.name" class="text-xs text-red-500">{{ form.errors.name }}</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Alcance *</label>
                        <Select v-model="form.applies_to" :options="appliesOptions" option-label="label" option-value="value" class="w-full" />
                        <p v-if="form.errors.applies_to" class="text-xs text-red-500">{{ form.errors.applies_to }}</p>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Categoría *</label>
                        <Select v-model="form.category" :options="categoryOptions" option-label="label" option-value="value" class="w-full" />
                        <p v-if="form.errors.category" class="text-xs text-red-500">{{ form.errors.category }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Color (#RRGGBB) *</label>
                        <div class="flex items-center gap-2">
                            <input type="color" v-model="form.color" class="h-10 w-12 rounded border border-slate-300 cursor-pointer" />
                            <InputText v-model="form.color" :invalid="!!form.errors.color" class="w-full font-mono" />
                        </div>
                        <p v-if="form.errors.color" class="text-xs text-red-500">{{ form.errors.color }}</p>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Orden</label>
                        <InputNumber v-model="form.sort_order" :min="0" :max="65535" class="w-full" />
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <Checkbox v-model="form.is_absence" input-id="is_absence" binary />
                    <label for="is_absence" class="text-sm text-odonto-deep dark:text-slate-200">Representa ausencia de pieza dental</label>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-[var(--odonto-border)]">
                    <Button type="button" label="Cancelar" severity="secondary" outlined @click="dialogVisible = false" :disabled="form.processing" />
                    <Button type="submit" :label="editing ? 'Guardar cambios' : 'Crear hallazgo'" icon="pi pi-check" :loading="form.processing" />
                </div>
            </form>
        </Dialog>
    </AuthenticatedLayout>
</template>

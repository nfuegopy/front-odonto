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
import Tag from "primevue/tag";
import Message from "primevue/message";
import { route } from "ziggy-js";

const props = defineProps({
    procedimientos: { type: Array, default: () => [] },
    hallazgos: { type: Array, default: () => [] },
    error: { type: String, default: null },
});

const busqueda = ref("");
const procedimientosFiltrados = computed(() => {
    const q = busqueda.value.trim().toLowerCase();
    if (!q) return props.procedimientos;
    return props.procedimientos.filter(
        (p) =>
            String(p.name ?? "").toLowerCase().includes(q) ||
            String(p.code ?? "").toLowerCase().includes(q) ||
            String(p.result_finding_type_name ?? "").toLowerCase().includes(q)
    );
});

const requiresOptions = [
    { label: "Sin pieza ni superficie", value: "none" },
    { label: "Pieza dental", value: "tooth" },
    { label: "Pieza y superficie", value: "surface" },
];

const requiresLabel = (val) => requiresOptions.find((o) => o.value === val)?.label ?? val;

const findingOptions = computed(() => [
    { label: "Ninguno", value: null },
    ...props.hallazgos.map((h) => ({
        label: h.active ? `${h.name} (${h.code})` : `${h.name} (${h.code}) [inactivo]`,
        value: h.id,
    })),
]);

const formatPyg = (val) => `₲ ${Number(val ?? 0).toLocaleString("es-PY")}`;

const dialogVisible = ref(false);
const editing = ref(null);

const form = useForm({
    code: "",
    name: "",
    requires: "tooth",
    default_price: 0,
    result_finding_type_id: null,
    sort_order: 100,
});

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.requires = "tooth";
    form.default_price = 0;
    form.result_finding_type_id = null;
    form.sort_order = 100;
    dialogVisible.value = true;
};

const openEdit = (row) => {
    editing.value = row;
    form.clearErrors();
    form.code = row.code;
    form.name = row.name;
    form.requires = row.requires;
    form.default_price = Number(row.default_price ?? 0);
    form.result_finding_type_id = row.result_finding_type_id ?? null;
    form.sort_order = Number(row.sort_order ?? 100);
    dialogVisible.value = true;
};

const submit = () => {
    if (editing.value) {
        form.patch(route("plataforma.catalogos.procedimientos.update", editing.value.id), {
            preserveScroll: true,
            onSuccess: () => { dialogVisible.value = false; },
        });
    } else {
        form.post(route("plataforma.catalogos.procedimientos.store"), {
            preserveScroll: true,
            onSuccess: () => { dialogVisible.value = false; },
        });
    }
};

const toggleStatus = (row) => {
    router.post(
        route("plataforma.catalogos.procedimientos.estado", row.id),
        { active: !row.active },
        { preserveScroll: true }
    );
};
</script>

<template>
    <Head title="Procedimientos odontológicos" />
    <AuthenticatedLayout>
        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-odonto-deep dark:text-white">Procedimientos odontológicos</h1>
                    <p class="text-sm text-odonto-muted dark:text-[#9CB3C4]">
                        Catálogo global con precio sugerido en PYG. Cambiar el precio sugerido no altera presupuestos históricos.
                    </p>
                </div>
                <Button v-if="!error" label="Nuevo procedimiento" icon="pi pi-plus" @click="openCreate" />
            </div>

            <Message v-if="error" severity="error" :closable="false">{{ error }}</Message>

            <div v-else class="bg-white dark:bg-[#12222F] rounded-2xl border border-[var(--odonto-border)] p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <InputText v-model="busqueda" placeholder="Buscar por código, nombre o hallazgo..." class="w-full sm:w-80" />
                    <span class="text-xs text-odonto-muted dark:text-[#9CB3C4]">
                        {{ procedimientosFiltrados.length }} procedimiento(s)
                    </span>
                </div>
                <DataTable
                    :value="procedimientosFiltrados"
                    data-key="id"
                    striped-rows
                    paginator
                    :rows="10"
                    :rows-per-page-options="[10, 25, 50]"
                    responsive-layout="scroll"
                    empty-message="Sin procedimientos cargados."
                >
                    <Column field="sort_order" header="Orden" style="width: 75px" />
                    <Column field="code" header="Código">
                        <template #body="{ data }">
                            <code class="text-xs px-2 py-0.5 rounded bg-slate-100 dark:bg-[#1B3142]">{{ data.code }}</code>
                        </template>
                    </Column>
                    <Column field="name" header="Procedimiento" />
                    <Column header="Requiere">
                        <template #body="{ data }">{{ requiresLabel(data.requires) }}</template>
                    </Column>
                    <Column header="Precio sugerido" style="width: 145px">
                        <template #body="{ data }">
                            <span class="font-medium tabular-nums">{{ formatPyg(data.default_price) }}</span>
                        </template>
                    </Column>
                    <Column header="Hallazgo resultante">
                        <template #body="{ data }">{{ data.result_finding_type_name ?? "—" }}</template>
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

        <Dialog v-model:visible="dialogVisible" modal :header="editing ? 'Editar procedimiento' : 'Nuevo procedimiento'" :style="{ width: '32rem' }">
            <form @submit.prevent="submit" novalidate class="space-y-4 pt-2">
                <Message v-if="form.errors.api_error" severity="error" :closable="false">{{ form.errors.api_error }}</Message>

                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Código *</label>
                    <InputText v-model="form.code" :disabled="!!editing" placeholder="ej: limpieza_profunda" :invalid="!!form.errors.code" class="w-full" />
                    <small v-if="editing" class="text-xs text-slate-400">El código es estable y no se modifica para preservar planes históricos.</small>
                    <p v-if="form.errors.code" class="text-xs text-red-500">{{ form.errors.code }}</p>
                </div>

                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nombre *</label>
                    <InputText v-model="form.name" :invalid="!!form.errors.name" class="w-full" />
                    <p v-if="form.errors.name" class="text-xs text-red-500">{{ form.errors.name }}</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Requiere *</label>
                        <Select v-model="form.requires" :options="requiresOptions" option-label="label" option-value="value" class="w-full" />
                        <p v-if="form.errors.requires" class="text-xs text-red-500">{{ form.errors.requires }}</p>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Precio sugerido (PYG) *</label>
                        <InputNumber v-model="form.default_price" :min="0" :max="999999999" :use-grouping="true" locale="es-PY" class="w-full" />
                        <p v-if="form.errors.default_price" class="text-xs text-red-500">{{ form.errors.default_price }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Hallazgo resultante</label>
                        <Select v-model="form.result_finding_type_id" :options="findingOptions" option-label="label" option-value="value" filter class="w-full" />
                        <p v-if="form.errors.result_finding_type_id" class="text-xs text-red-500">{{ form.errors.result_finding_type_id }}</p>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Orden</label>
                        <InputNumber v-model="form.sort_order" :min="0" :max="65535" class="w-full" />
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-[var(--odonto-border)]">
                    <Button type="button" label="Cancelar" severity="secondary" outlined @click="dialogVisible = false" :disabled="form.processing" />
                    <Button type="submit" :label="editing ? 'Guardar cambios' : 'Crear procedimiento'" icon="pi pi-check" :loading="form.processing" />
                </div>
            </form>
        </Dialog>
    </AuthenticatedLayout>
</template>

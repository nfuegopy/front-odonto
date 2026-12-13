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
    puedeEditar: { type: Boolean, default: false },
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
            String(p.source ?? "").toLowerCase().includes(q)
    );
});

const requiresOptions = [
    { label: "Sin pieza ni superficie", value: "none" },
    { label: "Pieza dental", value: "tooth" },
    { label: "Pieza y superficie", value: "surface" },
];
const requiresLabel = (v) => requiresOptions.find((o) => o.value === v)?.label ?? v;

const sourceTag = (source) => {
    if (source === "custom") return { label: "Propio", severity: "info" };
    if (source === "override") return { label: "Personalizado", severity: "warn" };
    return { label: "Global", severity: "secondary" };
};

const findingOptions = computed(() => [
    { label: "Ninguno", value: null },
    ...props.hallazgos.map((h) => ({ label: `${h.name} (${h.code})`, value: h.id })),
]);

const formatPyg = (val) => `₲ ${Number(val ?? 0).toLocaleString("es-PY")}`;

const customDialog = ref(false);
const editingCustom = ref(null);
const customForm = useForm({
    code: "",
    name: "",
    requires: "tooth",
    default_price: 0,
    result_finding_type_id: null,
    sort_order: 100,
});

const overrideDialog = ref(false);
const editingGlobal = ref(null);
const overrideForm = useForm({
    name: "",
    default_price: 0,
    active: true,
    sort_order: 100,
});

const openCreateCustom = () => {
    editingCustom.value = null;
    customForm.reset();
    customForm.clearErrors();
    customForm.requires = "tooth";
    customForm.default_price = 0;
    customForm.result_finding_type_id = null;
    customForm.sort_order = 100;
    customDialog.value = true;
};

const openEdit = (row) => {
    if (row.source === "custom") {
        editingCustom.value = row;
        customForm.clearErrors();
        customForm.code = row.code;
        customForm.name = row.name;
        customForm.requires = row.requires;
        customForm.default_price = Number(row.default_price ?? 0);
        customForm.result_finding_type_id = row.result_finding_type_id ?? null;
        customForm.sort_order = Number(row.sort_order ?? 100);
        customDialog.value = true;
    } else {
        editingGlobal.value = row;
        overrideForm.clearErrors();
        overrideForm.name = row.name;
        overrideForm.default_price = Number(row.default_price ?? 0);
        overrideForm.active = Boolean(row.active);
        overrideForm.sort_order = Number(row.sort_order ?? 100);
        overrideDialog.value = true;
    }
};

const submitCustom = () => {
    if (editingCustom.value) {
        customForm.patch(route("clinica.procedimientos.update", editingCustom.value.clinic_procedure_id), {
            preserveScroll: true,
            onSuccess: () => { customDialog.value = false; },
        });
    } else {
        customForm.post(route("clinica.procedimientos.store"), {
            preserveScroll: true,
            onSuccess: () => { customDialog.value = false; },
        });
    }
};

const submitOverride = () => {
    overrideForm.put(route("clinica.procedimientos.override", editingGlobal.value.procedure_id), {
        preserveScroll: true,
        onSuccess: () => { overrideDialog.value = false; },
    });
};

const toggleStatus = (row) => {
    if (row.clinic_procedure_id) {
        router.post(
            route("clinica.procedimientos.estado", row.clinic_procedure_id),
            { active: !row.active },
            { preserveScroll: true }
        );
    } else {
        router.put(
            route("clinica.procedimientos.override", row.procedure_id),
            { default_price: Number(row.default_price ?? 0), name: row.name, active: !row.active, sort_order: Number(row.sort_order ?? 100) },
            { preserveScroll: true }
        );
    }
};
</script>

<template>
    <Head title="Procedimientos de la clínica" />
    <AuthenticatedLayout>
        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-odonto-deep dark:text-white">Procedimientos de la clínica</h1>
                    <p class="text-sm text-odonto-muted dark:text-[#9CB3C4]">
                        Catálogo efectivo de esta clínica. Personalizar un precio no altera el catálogo global ni los presupuestos históricos.
                    </p>
                </div>
                <Button v-if="!error && props.puedeEditar" label="Nuevo procedimiento propio" icon="pi pi-plus" @click="openCreateCustom" />
            </div>

            <Message v-if="error" severity="error" :closable="false">{{ error }}</Message>

            <div v-else class="bg-white dark:bg-[#12222F] rounded-2xl border border-[var(--odonto-border)] p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <InputText v-model="busqueda" placeholder="Buscar por código, nombre u origen..." class="w-full sm:w-80" />
                    <span class="text-xs text-odonto-muted dark:text-[#9CB3C4]">
                        {{ procedimientosFiltrados.length }} procedimiento(s)
                    </span>
                </div>

                <DataTable
                    :value="procedimientosFiltrados"
                    data-key="code"
                    striped-rows
                    paginator
                    :rows="10"
                    :rows-per-page-options="[10, 25, 50]"
                    responsive-layout="scroll"
                    empty-message="Sin procedimientos disponibles."
                >
                    <Column field="sort_order" header="Orden" style="width: 75px" />
                    <Column field="code" header="Código">
                        <template #body="{ data }">
                            <code class="text-xs px-2 py-0.5 rounded bg-slate-100 dark:bg-[#1B3142]">{{ data.code }}</code>
                        </template>
                    </Column>
                    <Column field="name" header="Procedimiento" />
                    <Column header="Origen" style="width: 130px">
                        <template #body="{ data }">
                            <Tag :value="sourceTag(data.source).label" :severity="sourceTag(data.source).severity" />
                        </template>
                    </Column>
                    <Column header="Requiere">
                        <template #body="{ data }">{{ requiresLabel(data.requires) }}</template>
                    </Column>
                    <Column header="Precio clínica" style="width: 165px">
                        <template #body="{ data }">
                            <div class="flex flex-col">
                                <span class="font-medium tabular-nums">{{ formatPyg(data.default_price) }}</span>
                                <small v-if="data.source === 'override' && data.global_default_price !== data.default_price" class="text-[11px] text-slate-400">
                                    Global: {{ formatPyg(data.global_default_price) }}
                                </small>
                            </div>
                        </template>
                    </Column>
                    <Column header="Estado" style="width: 110px">
                        <template #body="{ data }">
                            <Tag :value="data.active ? 'Activo' : 'Inactivo'" :severity="data.active ? 'success' : 'secondary'" />
                        </template>
                    </Column>
                    <Column v-if="props.puedeEditar" header="Acciones" style="width: 200px">
                        <template #body="{ data }">
                            <div class="flex items-center gap-1">
                                <Button icon="pi pi-pencil" text rounded size="small" :aria-label="data.source === 'custom' ? 'Editar' : 'Personalizar precio'" @click="openEdit(data)" />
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

        <!-- Diálogo: procedimiento propio -->
        <Dialog v-model:visible="customDialog" modal :header="editingCustom ? 'Editar procedimiento propio' : 'Nuevo procedimiento propio'" :style="{ width: '32rem' }">
            <form @submit.prevent="submitCustom" novalidate class="space-y-4 pt-2">
                <Message v-if="customForm.errors.api_error" severity="error" :closable="false">{{ customForm.errors.api_error }}</Message>
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Código *</label>
                    <InputText v-model="customForm.code" :disabled="!!editingCustom" placeholder="ej: blanqueamiento_laser" :invalid="!!customForm.errors.code" class="w-full" />
                    <p v-if="customForm.errors.code" class="text-xs text-red-500">{{ customForm.errors.code }}</p>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nombre *</label>
                    <InputText v-model="customForm.name" :invalid="!!customForm.errors.name" class="w-full" />
                    <p v-if="customForm.errors.name" class="text-xs text-red-500">{{ customForm.errors.name }}</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Requiere *</label>
                        <Select v-model="customForm.requires" :options="requiresOptions" option-label="label" option-value="value" class="w-full" />
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Precio (PYG) *</label>
                        <InputNumber v-model="customForm.default_price" :min="0" :max="999999999" :use-grouping="true" locale="es-PY" class="w-full" />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Hallazgo resultante (global)</label>
                        <Select v-model="customForm.result_finding_type_id" :options="findingOptions" option-label="label" option-value="value" filter class="w-full" />
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Orden</label>
                        <InputNumber v-model="customForm.sort_order" :min="0" :max="65535" class="w-full" />
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-[var(--odonto-border)]">
                    <Button type="button" label="Cancelar" severity="secondary" outlined @click="customDialog = false" :disabled="customForm.processing" />
                    <Button type="submit" :label="editingCustom ? 'Guardar cambios' : 'Crear procedimiento'" icon="pi pi-check" :loading="customForm.processing" />
                </div>
            </form>
        </Dialog>

        <!-- Diálogo: personalizar precio global para esta clínica -->
        <Dialog v-model:visible="overrideDialog" modal header="Personalizar procedimiento global" :style="{ width: '30rem' }">
            <form @submit.prevent="submitOverride" novalidate class="space-y-4 pt-2">
                <Message v-if="overrideForm.errors.api_error" severity="error" :closable="false">{{ overrideForm.errors.api_error }}</Message>
                <p v-if="editingGlobal" class="text-xs text-odonto-muted dark:text-[#9CB3C4]">
                    Código: <code>{{ editingGlobal.code }}</code> · Precio global de referencia: <strong>{{ formatPyg(editingGlobal.global_default_price) }}</strong>.
                </p>
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nombre en esta clínica</label>
                    <InputText v-model="overrideForm.name" class="w-full" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Precio en esta clínica (PYG) *</label>
                        <InputNumber v-model="overrideForm.default_price" :min="0" :max="999999999" :use-grouping="true" locale="es-PY" class="w-full" />
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Orden</label>
                        <InputNumber v-model="overrideForm.sort_order" :min="0" :max="65535" class="w-full" />
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-[var(--odonto-border)]">
                    <Button type="button" label="Cancelar" severity="secondary" outlined @click="overrideDialog = false" :disabled="overrideForm.processing" />
                    <Button type="submit" label="Guardar para esta clínica" icon="pi pi-check" :loading="overrideForm.processing" />
                </div>
            </form>
        </Dialog>
    </AuthenticatedLayout>
</template>

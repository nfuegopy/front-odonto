<script setup>
import { route } from "ziggy-js";
import { ref, watch, computed } from "vue";
import { useForm } from "@inertiajs/vue3";
import InputText from "primevue/inputtext";
import InputNumber from "primevue/inputnumber";
import Select from "primevue/select";
import Checkbox from "primevue/checkbox";
import Button from "primevue/button";
import Message from "primevue/message";

const props = defineProps({
    contribuyentes: { type: Array, default: () => [] },
});
const emit = defineEmits(["close"]);

const form = useForm({
    contribuyente_id:    null,
    nro_comprobante:     "",
    timbrado:            "",
    ruc_emisor:          "",
    razon_social_emisor: "",
    fecha_emision:       "",
    tipo_comprobante_set: null,
    condicion_operacion:  null,
    gravada_10:          0,
    gravada_5:           0,
    exenta:              0,
    monto_total:         0,
    iva_10:              0,
    iva_5:               0,
    imputa_iva:          "N",
    imputa_ire:          "N",
    imputa_irp:          "N",
    no_imputa:           "N",
    moneda_extranjera:   "N",
    tipo_gasto:          null,
    comprobante_asociado: "",
    timbrado_asociado:   "",
});

// Checkboxes UI state
const cbIVA      = ref(false);
const cbIRE      = ref(false);
const cbIRP      = ref(false);
const cbNoImputa = ref(false);
const cbMoneda   = ref(false);

// Auto-compute monto_total e IVA
watch([() => form.gravada_10, () => form.gravada_5, () => form.exenta], () => {
    form.monto_total = (form.gravada_10 || 0) + (form.gravada_5 || 0) + (form.exenta || 0);
    form.iva_10      = Math.round((form.gravada_10 || 0) / 11);
    form.iva_5       = Math.round((form.gravada_5  || 0) / 21);
});

const contribuyenteOpciones = computed(() =>
    props.contribuyentes.map((c) => ({ value: c.id, label: `${c.razon_social} (${c.ruc}-${c.dv})` }))
);

const tiposComprobante = [
    { value: 101, label: "101 — Factura" },
    { value: 102, label: "102 — Factura de Exportación" },
    { value: 103, label: "103 — Nota de Crédito" },
    { value: 104, label: "104 — Nota de Débito" },
    { value: 105, label: "105 — Autofactura" },
    { value: 121, label: "121 — Comprobante de Retención" },
];

const condicionOpciones = [
    { value: 1, label: "1 — Contado" },
    { value: 2, label: "2 — Crédito" },
];

const tipoGastoOpciones = [
    { value: "ALIMENTACION",  label: "Alimentación" },
    { value: "SALUD",         label: "Salud" },
    { value: "EDUCACION",     label: "Educación" },
    { value: "VIVIENDA",      label: "Vivienda" },
    { value: "VESTIMENTA",    label: "Vestimenta" },
    { value: "ESPARCIMIENTO", label: "Esparcimiento" },
    { value: "CAPACITACION",  label: "Capacitación" },
    { value: "OTROS",         label: "Otros" },
];

const submit = () => {
    form.imputa_iva        = cbIVA.value      ? "S" : "N";
    form.imputa_ire        = cbIRE.value      ? "S" : "N";
    form.imputa_irp        = cbIRP.value      ? "S" : "N";
    form.no_imputa         = cbNoImputa.value ? "S" : "N";
    form.moneda_extranjera = cbMoneda.value   ? "S" : "N";
    form.post(route("negocio.comprobantes.store"), { onSuccess: () => emit("close") });
};
</script>

<template>
    <form @submit.prevent="submit" class="pt-2 space-y-5">
        <Message v-if="form.errors.api_error" severity="error" :closable="false" class="mb-1">
            {{ form.errors.api_error }}
        </Message>

        <!-- Sección 1: Identificación -->
        <div class="space-y-3">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-400 dark:text-slate-600">Identificación</p>

            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Contribuyente *</label>
                <Select
                    v-model="form.contribuyente_id"
                    :options="contribuyenteOpciones"
                    option-label="label"
                    option-value="value"
                    placeholder="Seleccionar contribuyente..."
                    filter
                    :invalid="!!form.errors.contribuyente_id"
                    class="w-full"
                />
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Nro. Comprobante *</label>
                    <InputText v-model="form.nro_comprobante" placeholder="001-001-0000001" maxlength="15" :invalid="!!form.errors.nro_comprobante" class="w-full font-mono" />
                    <p class="text-xs text-slate-400 dark:text-slate-500">Formato: 001-001-0000001</p>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Timbrado *</label>
                    <InputText v-model="form.timbrado" placeholder="12345678" maxlength="8" :invalid="!!form.errors.timbrado" class="w-full font-mono" />
                    <p class="text-xs text-slate-400 dark:text-slate-500">8 dígitos exactos</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Tipo Comprobante SET</label>
                    <Select v-model="form.tipo_comprobante_set" :options="tiposComprobante" option-label="label" option-value="value" placeholder="Seleccionar..." show-clear class="w-full" />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Condición</label>
                    <Select v-model="form.condicion_operacion" :options="condicionOpciones" option-label="label" option-value="value" placeholder="Seleccionar..." show-clear class="w-full" />
                </div>
            </div>
        </div>

        <!-- Sección 2: Datos del Emisor -->
        <div class="space-y-3 pt-2 border-t border-slate-100 dark:border-slate-800">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-400 dark:text-slate-600 pt-1">Datos del Emisor</p>

            <div class="grid grid-cols-2 gap-3">
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">RUC Emisor *</label>
                    <InputText v-model="form.ruc_emisor" placeholder="80123456-7" maxlength="20" :invalid="!!form.errors.ruc_emisor" class="w-full font-mono" />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Fecha Emisión *</label>
                    <InputText v-model="form.fecha_emision" type="date" :invalid="!!form.errors.fecha_emision" class="w-full" />
                </div>
            </div>

            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Razón Social Emisor *</label>
                <InputText v-model="form.razon_social_emisor" placeholder="Mi Empresa SA" maxlength="255" :invalid="!!form.errors.razon_social_emisor" class="w-full" />
            </div>
        </div>

        <!-- Sección 3: Montos -->
        <div class="space-y-3 pt-2 border-t border-slate-100 dark:border-slate-800">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-400 dark:text-slate-600 pt-1">Montos (Gs.)</p>

            <div class="grid grid-cols-3 gap-3">
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Gravada 10%</label>
                    <InputNumber v-model="form.gravada_10" :min="0" :use-grouping="true" class="w-full" input-class="font-mono" />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Gravada 5%</label>
                    <InputNumber v-model="form.gravada_5" :min="0" :use-grouping="true" class="w-full" input-class="font-mono" />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Exenta</label>
                    <InputNumber v-model="form.exenta" :min="0" :use-grouping="true" class="w-full" input-class="font-mono" />
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">IVA 10% (auto)</label>
                    <div class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono text-sm text-slate-600 dark:text-slate-300">
                        {{ form.iva_10.toLocaleString("es-PY") }}
                    </div>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">IVA 5% (auto)</label>
                    <div class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono text-sm text-slate-600 dark:text-slate-300">
                        {{ form.iva_5.toLocaleString("es-PY") }}
                    </div>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Total (auto)</label>
                    <div class="px-3 py-2 rounded-lg border border-indigo-200 dark:border-indigo-800 bg-indigo-50 dark:bg-indigo-950 font-mono text-sm font-bold text-indigo-700 dark:text-indigo-300">
                        {{ form.monto_total.toLocaleString("es-PY") }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Sección 4: Imputaciones -->
        <div class="space-y-3 pt-2 border-t border-slate-100 dark:border-slate-800">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-400 dark:text-slate-600 pt-1">Imputaciones fiscales</p>
            <div class="flex flex-wrap gap-5">
                <div class="flex items-center gap-2">
                    <Checkbox v-model="cbIVA" binary input-id="cbIVA" />
                    <label for="cbIVA" class="text-sm text-slate-700 dark:text-slate-300 cursor-pointer">Imputa IVA</label>
                </div>
                <div class="flex items-center gap-2">
                    <Checkbox v-model="cbIRE" binary input-id="cbIRE" />
                    <label for="cbIRE" class="text-sm text-slate-700 dark:text-slate-300 cursor-pointer">Imputa IRE</label>
                </div>
                <div class="flex items-center gap-2">
                    <Checkbox v-model="cbIRP" binary input-id="cbIRP" />
                    <label for="cbIRP" class="text-sm text-slate-700 dark:text-slate-300 cursor-pointer">Imputa IRP</label>
                </div>
                <div class="flex items-center gap-2">
                    <Checkbox v-model="cbNoImputa" binary input-id="cbNoImputa" />
                    <label for="cbNoImputa" class="text-sm text-slate-700 dark:text-slate-300 cursor-pointer">No Imputa</label>
                </div>
                <div class="flex items-center gap-2">
                    <Checkbox v-model="cbMoneda" binary input-id="cbMoneda" />
                    <label for="cbMoneda" class="text-sm text-slate-700 dark:text-slate-300 cursor-pointer">Moneda Extranjera</label>
                </div>
            </div>
        </div>

        <!-- Sección 5: Opcionales -->
        <div class="space-y-3 pt-2 border-t border-slate-100 dark:border-slate-800">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-400 dark:text-slate-600 pt-1">Datos opcionales</p>

            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Tipo de Gasto (IRP)</label>
                <Select v-model="form.tipo_gasto" :options="tipoGastoOpciones" option-label="label" option-value="value" placeholder="Sin tipo de gasto" show-clear class="w-full" />
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Comp. Asociado (Nro.)</label>
                    <InputText v-model="form.comprobante_asociado" placeholder="001-001-0000001" maxlength="15" class="w-full font-mono" />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Timbrado Asociado</label>
                    <InputText v-model="form.timbrado_asociado" placeholder="12345678" maxlength="8" class="w-full font-mono" />
                </div>
            </div>
        </div>

        <!-- Acciones -->
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
            <Button type="button" label="Cancelar" severity="secondary" outlined @click="emit('close')" :disabled="form.processing" />
            <Button type="submit" label="Registrar Comprobante" icon="pi pi-check" :loading="form.processing"
                class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-500" />
        </div>
    </form>
</template>

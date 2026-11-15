<script setup>
import { route } from "ziggy-js";
import { ref, watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import InputText from "primevue/inputtext";
import InputNumber from "primevue/inputnumber";
import Select from "primevue/select";
import Checkbox from "primevue/checkbox";
import Button from "primevue/button";
import Message from "primevue/message";

const props = defineProps({
    comprobante: { type: Object, required: true },
});
const emit = defineEmits(["close"]);

const c = props.comprobante;

const form = useForm({
    nro_comprobante:     c.nro_comprobante     ?? "",
    timbrado:            c.timbrado            ?? "",
    ruc_emisor:          c.ruc_emisor          ?? "",
    razon_social_emisor: c.razon_social_emisor ?? "",
    fecha_emision:       c.fecha_emision?.slice(0, 10) ?? "",
    tipo_comprobante_set: c.tipo_comprobante_set ?? null,
    condicion_operacion:  c.condicion_operacion  ?? null,
    gravada_10:          c.gravada_10 ?? 0,
    gravada_5:           c.gravada_5  ?? 0,
    exenta:              c.exenta     ?? 0,
    monto_total:         c.monto_total ?? 0,
    iva_10:              c.iva_10 ?? 0,
    iva_5:               c.iva_5  ?? 0,
    imputa_iva:          c.imputa_iva          ?? "N",
    imputa_ire:          c.imputa_ire          ?? "N",
    imputa_irp:          c.imputa_irp          ?? "N",
    no_imputa:           c.no_imputa           ?? "N",
    moneda_extranjera:   c.moneda_extranjera   ?? "N",
    tipo_gasto:          c.tipo_gasto          ?? null,
    estado_ocr:          c.estado_ocr          ?? null,
});

// Checkboxes inicializados desde el registro
const cbIVA      = ref(c.imputa_iva        === "S");
const cbIRE      = ref(c.imputa_ire        === "S");
const cbIRP      = ref(c.imputa_irp        === "S");
const cbNoImputa = ref(c.no_imputa         === "S");
const cbMoneda   = ref(c.moneda_extranjera === "S");

watch([() => form.gravada_10, () => form.gravada_5, () => form.exenta], () => {
    form.monto_total = (form.gravada_10 || 0) + (form.gravada_5 || 0) + (form.exenta || 0);
    form.iva_10      = Math.round((form.gravada_10 || 0) / 11);
    form.iva_5       = Math.round((form.gravada_5  || 0) / 21);
});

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

const estadoOcrOpciones = [
    { value: "EN_COLA",              label: "En Cola" },
    { value: "PROCESANDO",           label: "Procesando" },
    { value: "AUTO_PROCESADO",       label: "Auto Procesado" },
    { value: "REQUIERE_REVISION",    label: "Requiere Revisión" },
    { value: "VERIFICADO_HUMANO",    label: "Verificado (Humano)" },
    { value: "ERROR_PROCESAMIENTO",  label: "Error de Procesamiento" },
];

const submit = () => {
    form.imputa_iva        = cbIVA.value      ? "S" : "N";
    form.imputa_ire        = cbIRE.value      ? "S" : "N";
    form.imputa_irp        = cbIRP.value      ? "S" : "N";
    form.no_imputa         = cbNoImputa.value ? "S" : "N";
    form.moneda_extranjera = cbMoneda.value   ? "S" : "N";
    form.patch(route("negocio.comprobantes.update", props.comprobante.id), {
        onSuccess: () => emit("close"),
    });
};
</script>

<template>
    <form @submit.prevent="submit" class="pt-2 space-y-5">
        <Message v-if="form.errors.api_error" severity="error" :closable="false">
            {{ form.errors.api_error }}
        </Message>

        <!-- Info de contribuyente (readonly) -->
        <div class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm">
            <i class="pi pi-building text-slate-400 text-sm"></i>
            <span class="text-slate-600 dark:text-slate-300">
                {{ comprobante.contribuyente?.razon_social ?? "Contribuyente #" + comprobante.contribuyente_id }}
            </span>
            <span class="ml-auto text-xs text-slate-400 italic">No editable</span>
        </div>

        <!-- Sección 1: Comprobante -->
        <div class="space-y-3">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-400 dark:text-slate-600">Comprobante</p>

            <div class="grid grid-cols-2 gap-3">
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Nro. Comprobante</label>
                    <InputText v-model="form.nro_comprobante" placeholder="001-001-0000001" maxlength="15" class="w-full font-mono" />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Timbrado</label>
                    <InputText v-model="form.timbrado" placeholder="12345678" maxlength="8" class="w-full font-mono" />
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

            <div class="grid grid-cols-2 gap-3">
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">RUC Emisor</label>
                    <InputText v-model="form.ruc_emisor" maxlength="20" class="w-full font-mono" />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Fecha Emisión</label>
                    <InputText v-model="form.fecha_emision" type="date" class="w-full" />
                </div>
            </div>

            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Razón Social Emisor</label>
                <InputText v-model="form.razon_social_emisor" maxlength="255" class="w-full" />
            </div>
        </div>

        <!-- Sección 2: Montos -->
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

        <!-- Sección 3: Imputaciones -->
        <div class="space-y-3 pt-2 border-t border-slate-100 dark:border-slate-800">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-400 dark:text-slate-600 pt-1">Imputaciones fiscales</p>
            <div class="flex flex-wrap gap-5">
                <div class="flex items-center gap-2">
                    <Checkbox v-model="cbIVA" binary input-id="eIVA" />
                    <label for="eIVA" class="text-sm text-slate-700 dark:text-slate-300 cursor-pointer">Imputa IVA</label>
                </div>
                <div class="flex items-center gap-2">
                    <Checkbox v-model="cbIRE" binary input-id="eIRE" />
                    <label for="eIRE" class="text-sm text-slate-700 dark:text-slate-300 cursor-pointer">Imputa IRE</label>
                </div>
                <div class="flex items-center gap-2">
                    <Checkbox v-model="cbIRP" binary input-id="eIRP" />
                    <label for="eIRP" class="text-sm text-slate-700 dark:text-slate-300 cursor-pointer">Imputa IRP</label>
                </div>
                <div class="flex items-center gap-2">
                    <Checkbox v-model="cbNoImputa" binary input-id="eNoImputa" />
                    <label for="eNoImputa" class="text-sm text-slate-700 dark:text-slate-300 cursor-pointer">No Imputa</label>
                </div>
                <div class="flex items-center gap-2">
                    <Checkbox v-model="cbMoneda" binary input-id="eMoneda" />
                    <label for="eMoneda" class="text-sm text-slate-700 dark:text-slate-300 cursor-pointer">Moneda Extranjera</label>
                </div>
            </div>
        </div>

        <!-- Sección 4: Estado OCR + Tipo Gasto -->
        <div class="space-y-3 pt-2 border-t border-slate-100 dark:border-slate-800">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-400 dark:text-slate-600 pt-1">Estado y clasificación</p>
            <div class="grid grid-cols-2 gap-3">
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Estado OCR</label>
                    <Select v-model="form.estado_ocr" :options="estadoOcrOpciones" option-label="label" option-value="value" placeholder="Sin cambio" show-clear class="w-full" />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Tipo de Gasto (IRP)</label>
                    <Select v-model="form.tipo_gasto" :options="tipoGastoOpciones" option-label="label" option-value="value" placeholder="Sin tipo" show-clear class="w-full" />
                </div>
            </div>
        </div>

        <!-- Acciones -->
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
            <Button type="button" label="Cancelar" severity="secondary" outlined @click="emit('close')" :disabled="form.processing" />
            <Button type="submit" label="Guardar cambios" icon="pi pi-check" :loading="form.processing"
                class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-500" />
        </div>
    </form>
</template>

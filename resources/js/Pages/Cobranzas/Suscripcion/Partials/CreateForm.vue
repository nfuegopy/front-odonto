<script setup>
import { route } from "ziggy-js";
import { ref, computed } from "vue";
import { useForm } from "@inertiajs/vue3";
import InputText from "primevue/inputtext";
import Select from "primevue/select";
import DatePicker from "primevue/datepicker";
import ToggleSwitch from "primevue/toggleswitch";
import Button from "primevue/button";
import Message from "primevue/message";

const props = defineProps({ contribuyentes: { type: Array, default: () => [] } });
const emit = defineEmits(["close"]);

const form = useForm({
    contribuyente_id: null,
    estado:           "ACTIVO",
    fecha_inicio:     new Date().toISOString().split("T")[0],
    es_trial:         false,
    trial_hasta:      null,
});

const contribuyenteOpciones = computed(() =>
    props.contribuyentes.map((c) => ({ value: c.id, label: `${c.razon_social} (${c.ruc}-${c.dv})` }))
);

const estadoOpciones = [
    { value: "ACTIVO",   label: "Activo" },
    { value: "MOROSO",   label: "Moroso" },
    { value: "CANCELADO",label: "Cancelado" },
];

const submit = () => {
    form.post(route("cobranzas.suscripciones.store"), { onSuccess: () => emit("close") });
};
</script>

<template>
    <form @submit.prevent="submit" class="space-y-4 pt-2">
        <Message v-if="form.errors.api_error" severity="error" :closable="false">{{ form.errors.api_error }}</Message>

        <div class="flex flex-col gap-1">
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Contribuyente *</label>
            <Select v-model="form.contribuyente_id" :options="contribuyenteOpciones" option-label="label" option-value="value"
                placeholder="Seleccionar..." filter :invalid="!!form.errors.contribuyente_id" class="w-full" />
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Estado *</label>
                <Select v-model="form.estado" :options="estadoOpciones" option-label="label" option-value="value" class="w-full" />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Fecha inicio *</label>
                <InputText v-model="form.fecha_inicio" type="date" class="w-full" />
            </div>
        </div>

        <div class="flex items-center gap-3 p-3 rounded-lg border border-slate-100 dark:border-slate-800">
            <ToggleSwitch v-model="form.es_trial" />
            <div>
                <p class="text-sm font-medium text-slate-700 dark:text-slate-300">Free trial</p>
                <p class="text-xs text-slate-400">Si está activo, el contribuyente opera aunque el estado sea Cancelado.</p>
            </div>
        </div>

        <div v-if="form.es_trial" class="flex flex-col gap-1">
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Trial válido hasta *</label>
            <InputText v-model="form.trial_hasta" type="date" class="w-full" :invalid="!!form.errors.trial_hasta" />
            <p v-if="form.errors.trial_hasta" class="text-red-400 text-xs">{{ form.errors.trial_hasta }}</p>
        </div>

        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
            <Button type="button" label="Cancelar" severity="secondary" outlined @click="emit('close')" :disabled="form.processing" />
            <Button type="submit" label="Crear Suscripción" icon="pi pi-check" :loading="form.processing"
                class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-500" />
        </div>
    </form>
</template>

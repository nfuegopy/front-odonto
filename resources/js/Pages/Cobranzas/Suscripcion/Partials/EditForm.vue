<script setup>
import { route } from "ziggy-js";
import { useForm } from "@inertiajs/vue3";
import InputText from "primevue/inputtext";
import Select from "primevue/select";
import ToggleSwitch from "primevue/toggleswitch";
import Button from "primevue/button";
import Message from "primevue/message";

const props = defineProps({ suscripcion: { type: Object, required: true } });
const emit = defineEmits(["close"]);

const form = useForm({
    estado:      props.suscripcion.estado ?? "ACTIVO",
    es_trial:    props.suscripcion.es_trial ?? false,
    trial_hasta: props.suscripcion.trial_hasta ?? null,
});

const estadoOpciones = [
    { value: "ACTIVO",    label: "Activo" },
    { value: "MOROSO",    label: "Moroso" },
    { value: "CANCELADO", label: "Cancelado" },
];

const contribuyenteNombre = props.suscripcion.contribuyente
    ? `${props.suscripcion.contribuyente.razon_social} (${props.suscripcion.contribuyente.ruc})`
    : "—";

const submit = () => {
    form.patch(route("cobranzas.suscripciones.update", props.suscripcion.id), { onSuccess: () => emit("close") });
};
</script>

<template>
    <form @submit.prevent="submit" class="space-y-4 pt-2">
        <Message v-if="form.errors.api_error" severity="error" :closable="false">{{ form.errors.api_error }}</Message>

        <div class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
            <i class="pi pi-building text-slate-400 text-sm"></i>
            <span class="text-sm text-slate-600 dark:text-slate-300">{{ contribuyenteNombre }}</span>
        </div>

        <div class="flex flex-col gap-1">
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Estado *</label>
            <Select v-model="form.estado" :options="estadoOpciones" option-label="label" option-value="value" class="w-full" />
        </div>

        <div class="flex items-center gap-3 p-3 rounded-lg border border-slate-100 dark:border-slate-800">
            <ToggleSwitch v-model="form.es_trial" />
            <div>
                <p class="text-sm font-medium text-slate-700 dark:text-slate-300">Free trial activo</p>
                <p class="text-xs text-slate-400">Permite operar aunque el estado sea Cancelado.</p>
            </div>
        </div>

        <div v-if="form.es_trial" class="flex flex-col gap-1">
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Trial válido hasta</label>
            <InputText v-model="form.trial_hasta" type="date" class="w-full" />
        </div>

        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
            <Button type="button" label="Cancelar" severity="secondary" outlined @click="emit('close')" :disabled="form.processing" />
            <Button type="submit" label="Guardar cambios" icon="pi pi-check" :loading="form.processing"
                class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-500" />
        </div>
    </form>
</template>

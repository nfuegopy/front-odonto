<script setup>
import { route } from "ziggy-js";
import { useForm } from "@inertiajs/vue3";
import InputText from "primevue/inputtext";
import InputNumber from "primevue/inputnumber";
import Select from "primevue/select";
import Button from "primevue/button";
import Message from "primevue/message";

const props = defineProps({ cuota: { type: Object, required: true } });
const emit = defineEmits(["close"]);

const form = useForm({
    monto:              props.cuota.monto ?? null,
    fecha_vencimiento:  props.cuota.fecha_vencimiento ?? "",
    fecha_pago:         props.cuota.fecha_pago ?? "",
    estado:             props.cuota.estado ?? "PENDIENTE",
});

const estadoOpciones = [
    { value: "PENDIENTE", label: "Pendiente" },
    { value: "PAGADO",    label: "Pagado" },
    { value: "VENCIDO",   label: "Vencido" },
];

const contribuyenteNombre = props.cuota.suscripcion?.contribuyente?.razon_social ?? `Suscripción #${props.cuota.suscripcion_id}`;

const submit = () => {
    form.transform((data) => ({ ...data, fecha_pago: data.fecha_pago || null }))
        .patch(route("cobranzas.cuotas-pagos.update", props.cuota.id), { onSuccess: () => emit("close") });
};
</script>

<template>
    <form @submit.prevent="submit" class="space-y-4 pt-2">
        <Message v-if="form.errors.api_error" severity="error" :closable="false">{{ form.errors.api_error }}</Message>

        <div class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
            <i class="pi pi-building text-slate-400 text-sm"></i>
            <span class="text-sm text-slate-600 dark:text-slate-300">{{ contribuyenteNombre }}</span>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Monto (Gs.)</label>
                <InputNumber v-model="form.monto" :min="1" :use-grouping="true" locale="es-PY" class="w-full" />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Estado</label>
                <Select v-model="form.estado" :options="estadoOpciones" option-label="label" option-value="value" class="w-full" />
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Vencimiento</label>
                <InputText v-model="form.fecha_vencimiento" type="date" class="w-full" />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Fecha pago</label>
                <InputText v-model="form.fecha_pago" type="date" class="w-full" />
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
            <Button type="button" label="Cancelar" severity="secondary" outlined @click="emit('close')" :disabled="form.processing" />
            <Button type="submit" label="Guardar cambios" icon="pi pi-check" :loading="form.processing"
                class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-500" />
        </div>
    </form>
</template>

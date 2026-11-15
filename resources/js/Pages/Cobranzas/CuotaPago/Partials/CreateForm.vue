<script setup>
import { route } from "ziggy-js";
import { computed } from "vue";
import { useForm } from "@inertiajs/vue3";
import InputText from "primevue/inputtext";
import InputNumber from "primevue/inputnumber";
import Select from "primevue/select";
import Button from "primevue/button";
import Message from "primevue/message";

const props = defineProps({ suscripciones: { type: Array, default: () => [] } });
const emit = defineEmits(["close"]);

const form = useForm({
    suscripcion_id:     null,
    monto:              null,
    fecha_vencimiento:  "",
    fecha_pago:         "",
    estado:             "PENDIENTE",
});

const suscripcionOpciones = computed(() =>
    props.suscripciones.map((s) => ({
        value: s.id,
        label: s.contribuyente ? `${s.contribuyente.razon_social} — ${s.estado}` : `Suscripción #${s.id}`,
    }))
);

const estadoOpciones = [
    { value: "PENDIENTE", label: "Pendiente" },
    { value: "PAGADO",    label: "Pagado" },
    { value: "VENCIDO",   label: "Vencido" },
];

const submit = () => {
    const payload = {
        ...form.data(),
        monto: form.monto ?? 0,
        fecha_pago: form.fecha_pago || null,
    };
    form.transform(() => payload).post(route("cobranzas.cuotas-pagos.store"), { onSuccess: () => emit("close") });
};
</script>

<template>
    <form @submit.prevent="submit" class="space-y-4 pt-2">
        <Message v-if="form.errors.api_error" severity="error" :closable="false">{{ form.errors.api_error }}</Message>

        <div class="flex flex-col gap-1">
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Suscripción *</label>
            <Select v-model="form.suscripcion_id" :options="suscripcionOpciones" option-label="label" option-value="value"
                placeholder="Seleccionar suscripción..." filter :invalid="!!form.errors.suscripcion_id" class="w-full" />
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Monto (Gs.) *</label>
                <InputNumber v-model="form.monto" placeholder="150000" :min="1" :use-grouping="true" locale="es-PY"
                    :invalid="!!form.errors.monto" class="w-full" />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Estado</label>
                <Select v-model="form.estado" :options="estadoOpciones" option-label="label" option-value="value" class="w-full" />
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Vencimiento *</label>
                <InputText v-model="form.fecha_vencimiento" type="date" :invalid="!!form.errors.fecha_vencimiento" class="w-full" />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Fecha pago</label>
                <InputText v-model="form.fecha_pago" type="date" class="w-full" />
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
            <Button type="button" label="Cancelar" severity="secondary" outlined @click="emit('close')" :disabled="form.processing" />
            <Button type="submit" label="Registrar Cuota" icon="pi pi-check" :loading="form.processing"
                class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-500" />
        </div>
    </form>
</template>

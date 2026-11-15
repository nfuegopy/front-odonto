<script setup>
import { route } from "ziggy-js";
import { useForm } from "@inertiajs/vue3";
import InputText from "primevue/inputtext";
import Select from "primevue/select";
import Button from "primevue/button";
import Message from "primevue/message";

const props = defineProps({
    contribuyente: { type: Object, required: true },
});

const emit = defineEmits(["close"]);

const form = useForm({
    ruc:           props.contribuyente.ruc ?? "",
    dv:            String(props.contribuyente.dv ?? ""),
    razon_social:  props.contribuyente.razon_social ?? "",
    tipo_impuesto: props.contribuyente.tipo_impuesto ?? null,
});

const tipoOpciones = [
    { value: "IVA_GENERAL",  label: "IVA General" },
    { value: "IRP_RSP",      label: "IRP-RSP — Renta Personal" },
    { value: "IRE_RESIMPLE", label: "IRE RESIMPLE — Rentas Empresariales" },
];

const personaNombre = props.contribuyente.persona
    ? `${props.contribuyente.persona.nombre} ${props.contribuyente.persona.apellido}`
    : "Sin persona vinculada";

const submit = () => {
    form.patch(route("negocio.contribuyentes.update", props.contribuyente.id), {
        onSuccess: () => emit("close"),
    });
};
</script>

<template>
    <form @submit.prevent="submit" class="space-y-4 pt-2">
        <Message v-if="form.errors.api_error" severity="error" :closable="false">
            {{ form.errors.api_error }}
        </Message>

        <!-- Persona (readonly) -->
        <div class="flex flex-col gap-1">
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                Persona vinculada
            </label>
            <div class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                <i class="pi pi-user text-slate-400 text-sm"></i>
                <span class="text-sm text-slate-600 dark:text-slate-300">{{ personaNombre }}</span>
                <span class="ml-auto text-xs text-slate-400 dark:text-slate-500 italic">No editable</span>
            </div>
        </div>

        <!-- RUC + DV -->
        <div class="grid grid-cols-4 gap-3">
            <div class="col-span-3 flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">RUC *</label>
                <InputText
                    v-model="form.ruc"
                    maxlength="20"
                    :invalid="!!form.errors.ruc"
                    class="w-full"
                />
                <p v-if="form.errors.ruc" class="text-red-400 text-xs">{{ form.errors.ruc }}</p>
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">DV *</label>
                <InputText
                    v-model="form.dv"
                    maxlength="1"
                    :invalid="!!form.errors.dv"
                    class="w-full text-center"
                />
                <p v-if="form.errors.dv" class="text-red-400 text-xs">{{ form.errors.dv }}</p>
            </div>
        </div>

        <!-- Razón social -->
        <div class="flex flex-col gap-1">
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Razón Social *</label>
            <InputText
                v-model="form.razon_social"
                :invalid="!!form.errors.razon_social"
                class="w-full"
            />
            <p v-if="form.errors.razon_social" class="text-red-400 text-xs">{{ form.errors.razon_social }}</p>
        </div>

        <!-- Tipo impuesto -->
        <div class="flex flex-col gap-1">
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Tipo Impuesto *</label>
            <Select
                v-model="form.tipo_impuesto"
                :options="tipoOpciones"
                option-label="label"
                option-value="value"
                :invalid="!!form.errors.tipo_impuesto"
                class="w-full"
            />
            <p v-if="form.errors.tipo_impuesto" class="text-red-400 text-xs">{{ form.errors.tipo_impuesto }}</p>
        </div>

        <!-- Actions -->
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
            <Button
                type="button"
                label="Cancelar"
                severity="secondary"
                outlined
                @click="emit('close')"
                :disabled="form.processing"
            />
            <Button
                type="submit"
                label="Guardar cambios"
                icon="pi pi-check"
                :loading="form.processing"
                class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-500"
            />
        </div>
    </form>
</template>

<script setup>
import CityFields from "@/Components/CityFields.vue";
import { route } from "ziggy-js";
import { useForm } from "@inertiajs/vue3";
import InputText from "primevue/inputtext";
import Button from "primevue/button";
import Message from "primevue/message";

const props = defineProps({ persona: { type: Object, required: true } });
const emit = defineEmits(["close"]);

const form = useForm({
    ciudad_id: props.persona.ciudad_id ?? props.persona.ciudad?.id ?? null, departamento_id: null,
    nombre:    props.persona.nombre ?? "",
    apellido:  props.persona.apellido ?? "",
    telefono:  props.persona.telefono ?? "",
    direccion: props.persona.direccion ?? "",
});

const submit = () => {
    form.patch(route("admin.persona.update", props.persona.id), { onSuccess: () => emit("close") });
};
</script>

<template>
    <form @submit.prevent="submit" class="space-y-4 pt-2">
        <Message v-if="form.errors.api_error" severity="error" :closable="false">{{ form.errors.api_error }}</Message>

        <div class="grid grid-cols-2 gap-3">
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Nombre *</label>
                <InputText v-model="form.nombre" :invalid="!!form.errors.nombre" class="w-full" />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Apellido *</label>
                <InputText v-model="form.apellido" :invalid="!!form.errors.apellido" class="w-full" />
            </div>
        </div>

        <div class="flex flex-col gap-1">
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Teléfono</label>
            <InputText v-model="form.telefono" class="w-full" />
        </div>

        <div class="flex flex-col gap-1">
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Dirección</label>
            <InputText v-model="form.direccion" class="w-full" />
        </div>
        <CityFields :persona="form" />

        <p class="text-xs text-slate-400 dark:text-slate-500 bg-slate-50 dark:bg-slate-900 rounded-lg px-3 py-2">
            <i class="pi pi-info-circle mr-1"></i>
            Para editar los documentos de identidad, usá el módulo Gestión → Documentos.
        </p>

        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
            <Button type="button" label="Cancelar" severity="secondary" outlined @click="emit('close')" :disabled="form.processing" />
            <Button type="submit" label="Guardar cambios" icon="pi pi-check" :loading="form.processing"
                class="!bg-teal-600 !border-teal-600 hover:!bg-teal-500" />
        </div>
    </form>
</template>

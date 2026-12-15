<script setup>
import CityFields from "@/Components/CityFields.vue";
import InputError from "@/Components/InputError.vue";
import { sinUbicacionIntacta } from "@/Composables/useUbicacion";
import { route } from "ziggy-js";
import { useForm } from "@inertiajs/vue3";
import InputText from "primevue/inputtext";
import Button from "primevue/button";
import Message from "primevue/message";

const props = defineProps({ persona: { type: Object, required: true } });
const emit = defineEmits(["close"]);

const ciudadGuardada = props.persona.ciudad_id ?? props.persona.ciudad?.id ?? null;
const form = useForm({
    ciudad_id: ciudadGuardada, departamento_id: null,
    nombre:    props.persona.nombre ?? "",
    apellido:  props.persona.apellido ?? "",
    telefono:  props.persona.telefono ?? "",
    direccion: props.persona.direccion ?? "",
});

const submit = () => {
    form.transform((d) => sinUbicacionIntacta(d, ciudadGuardada)).patch(route("admin.persona.update", props.persona.id), { onSuccess: () => emit("close") });
};
</script>

<template>
    <form @submit.prevent="submit" class="space-y-4 pt-2">
        <Message v-if="form.errors.api_error" severity="error" :closable="false">{{ form.errors.api_error }}</Message>

        <div class="grid grid-cols-2 gap-3">
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Nombre *</label>
                <InputText v-model="form.nombre" :invalid="!!form.errors.nombre" class="w-full" />
                <InputError :message="form.errors.nombre" />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Apellido *</label>
                <InputText v-model="form.apellido" :invalid="!!form.errors.apellido" class="w-full" />
                <InputError :message="form.errors.apellido" />
            </div>
        </div>

        <div class="flex flex-col gap-1">
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Teléfono</label>
            <InputText v-model="form.telefono" :invalid="!!form.errors.telefono" class="w-full" />
            <InputError :message="form.errors.telefono" />
        </div>

        <div class="flex flex-col gap-1">
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Dirección</label>
            <InputText v-model="form.direccion" :invalid="!!form.errors.direccion" class="w-full" />
            <InputError :message="form.errors.direccion" />
        </div>
        <CityFields :persona="form" :message="form.errors.ciudad_id || form.errors.departamento_id" />

        <p class="text-xs text-slate-400 dark:text-slate-500 bg-slate-50 dark:bg-slate-900 rounded-lg px-3 py-2">
            <i class="pi pi-info-circle mr-1"></i>
            Los documentos de identidad se cargan al crear la persona y no se modifican desde esta pantalla.
        </p>

        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
            <Button type="button" label="Cancelar" severity="secondary" outlined @click="emit('close')" :disabled="form.processing" />
            <Button type="submit" label="Guardar cambios" icon="pi pi-check" :loading="form.processing"
                class="!bg-teal-600 !border-teal-600 hover:!bg-teal-500" />
        </div>
    </form>
</template>

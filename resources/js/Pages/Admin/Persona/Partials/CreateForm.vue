<script setup>
import CityFields from "@/Components/CityFields.vue";
import InputError from "@/Components/InputError.vue";
import { route } from "ziggy-js";
import { ref } from "vue";
import { useForm } from "@inertiajs/vue3";
import InputText from "primevue/inputtext";
import Select from "primevue/select";
import Button from "primevue/button";
import Message from "primevue/message";

const props = defineProps({
    tiposDocumento: { type: Array, default: () => [] },
});
const emit = defineEmits(["close"]);

const form = useForm({
    ciudad_id: null, departamento_id: null,
    nombre:    "",
    apellido:  "",
    telefono:  "",
    direccion: "",
    documentos: [{ tipo_documento_id: null, numero: "", fecha_vencimiento: "" }],
});

const tipoOpciones = props.tiposDocumento.map((t) => ({ value: t.id, label: `${t.nombre} (${t.codigo})` }));

const agregarDocumento = () => form.documentos.push({ tipo_documento_id: null, numero: "", fecha_vencimiento: "" });
const quitarDocumento  = (i) => { if (form.documentos.length > 1) form.documentos.splice(i, 1); };

const submit = () => {
    form.post(route("admin.persona.store"), { onSuccess: () => emit("close") });
};
</script>

<template>
    <form @submit.prevent="submit" class="space-y-4 pt-2">
        <Message v-if="form.errors.api_error" severity="error" :closable="false">{{ form.errors.api_error }}</Message>

        <div class="grid grid-cols-2 gap-3">
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Nombre *</label>
                <InputText v-model="form.nombre" placeholder="Juan" :invalid="!!form.errors.nombre" class="w-full" />
                <p v-if="form.errors.nombre" class="text-red-400 text-xs">{{ form.errors.nombre }}</p>
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Apellido *</label>
                <InputText v-model="form.apellido" placeholder="García" :invalid="!!form.errors.apellido" class="w-full" />
                <p v-if="form.errors.apellido" class="text-red-400 text-xs">{{ form.errors.apellido }}</p>
            </div>
        </div>

        <div class="flex flex-col gap-1">
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Teléfono</label>
            <InputText v-model="form.telefono" placeholder="0981 234 567" :invalid="!!form.errors.telefono" class="w-full" />
            <InputError :message="form.errors.telefono" />
        </div>

        <div class="flex flex-col gap-1">
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Dirección</label>
            <InputText v-model="form.direccion" placeholder="Av. Mariscal López 1234, Asunción" :invalid="!!form.errors.direccion" class="w-full" />
            <InputError :message="form.errors.direccion" />
        </div>
        <CityFields :persona="form" :message="form.errors.ciudad_id || form.errors.departamento_id" />

        <!-- Documentos -->
        <div class="space-y-2">
            <div class="flex items-center justify-between">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                    Documentos de identidad *
                </label>
                <Button type="button" icon="pi pi-plus" label="Agregar" size="small" severity="secondary" outlined @click="agregarDocumento" />
            </div>

            <div
                v-for="(doc, i) in form.documentos"
                :key="i"
                class="flex gap-2 items-start p-3 rounded-lg border border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-[#0D1117]"
            >
                <div class="flex-1 grid grid-cols-2 gap-2">
                    <div class="flex flex-col gap-1">
                        <label class="text-xs text-slate-400">Tipo *</label>
                        <Select
                            v-model="doc.tipo_documento_id"
                            :options="tipoOpciones"
                            option-label="label"
                            option-value="value"
                            placeholder="Tipo..."
                            :invalid="!!form.errors[`documentos.${i}.tipo_documento_id`]"
                            class="w-full"
                        />
                        <InputError :message="form.errors[`documentos.${i}.tipo_documento_id`]" />
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-xs text-slate-400">Número *</label>
                        <InputText v-model="doc.numero" placeholder="5123456" :invalid="!!form.errors[`documentos.${i}.numero`]" class="w-full" />
                        <InputError :message="form.errors[`documentos.${i}.numero`]" />
                    </div>
                </div>
                <Button
                    v-if="form.documentos.length > 1"
                    type="button"
                    icon="pi pi-times"
                    severity="danger"
                    text rounded size="small"
                    class="mt-5 flex-shrink-0"
                    @click="quitarDocumento(i)"
                />
            </div>
        </div>

        <InputError :message="form.errors.documentos" />

        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
            <Button type="button" label="Cancelar" severity="secondary" outlined @click="emit('close')" :disabled="form.processing" />
            <Button type="submit" label="Crear Persona" icon="pi pi-check" :loading="form.processing"
                class="!bg-teal-600 !border-teal-600 hover:!bg-teal-500" />
        </div>
    </form>
</template>

<script setup>
import CityFields from "@/Components/CityFields.vue";
import InputText from "primevue/inputtext";
import Select from "primevue/select";
import InputError from "@/Components/InputError.vue";
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import { DOCUMENT_TYPES } from "@/Composables/useClinic";
import { hoyParaguay } from "@/Composables/useValidacion";

// V2 — Campos de identidad y contacto de una persona de clínica (sin datos clínicos).
// `modelValue` es el objeto persona del formulario; `errors` usa claves "persona.campo".
const persona = defineModel({ type: Object, required: true });
defineProps({
    errors: { type: Object, default: () => ({}) },
    completa: { type: Boolean, default: true }, // nacimiento y domicilio (pacientes)
    disabled: { type: Boolean, default: false },
});
const id = (k) => `persona-${k}`;
// El selector de fecha no ofrece días futuros (hoy en Paraguay, calculado por el servidor).
const page = usePage();
const hoy = computed(() => hoyParaguay(page.props.hoy));
</script>

<template>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label :for="id('nombre')" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Nombre *</label>
            <InputText :id="id('nombre')" v-model="persona.nombre" class="w-full" maxlength="100" :disabled="disabled" autocomplete="off" />
            <InputError :message="errors['persona.nombre']" class="mt-1" />
        </div>
        <div>
            <label :for="id('apellido')" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Apellido *</label>
            <InputText :id="id('apellido')" v-model="persona.apellido" class="w-full" maxlength="100" :disabled="disabled" autocomplete="off" />
            <InputError :message="errors['persona.apellido']" class="mt-1" />
        </div>
        <div>
            <label :for="id('documento_tipo')" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Tipo de documento</label>
            <Select :input-id="id('documento_tipo')" v-model="persona.documento_tipo" :options="DOCUMENT_TYPES" option-label="label" option-value="value" class="w-full" :disabled="disabled" />
            <InputError :message="errors['persona.documento_tipo']" class="mt-1" />
        </div>
        <div>
            <label :for="id('documento_numero')" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Número de documento</label>
            <InputText :id="id('documento_numero')" v-model="persona.documento_numero" class="w-full" maxlength="60" :disabled="disabled" placeholder="Opcional" autocomplete="off" />
            <InputError :message="errors['persona.documento_numero']" class="mt-1" />
        </div>
        <div v-if="completa">
            <label :for="id('fecha_nacimiento')" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Fecha de nacimiento</label>
            <input :id="id('fecha_nacimiento')" v-model="persona.fecha_nacimiento" type="date" :max="hoy" :disabled="disabled"
                class="w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 px-3 py-2 text-sm" />
            <InputError :message="errors['persona.fecha_nacimiento']" class="mt-1" />
        </div>
        <div>
            <label :for="id('telefono')" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Teléfono</label>
            <InputText :id="id('telefono')" v-model="persona.telefono" class="w-full" maxlength="30" :disabled="disabled" placeholder="0981 123456" autocomplete="off" />
            <InputError :message="errors['persona.telefono']" class="mt-1" />
        </div>
        <div>
            <label :for="id('email')" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Correo de contacto</label>
            <InputText :id="id('email')" v-model="persona.email" type="email" class="w-full" maxlength="255" :disabled="disabled" autocomplete="off" />
            <InputError :message="errors['persona.email']" class="mt-1" />
        </div>
        <template v-if="completa">
            <div>
                <label :for="id('direccion')" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Dirección</label>
                <InputText :id="id('direccion')" v-model="persona.direccion" class="w-full" maxlength="255" :disabled="disabled" autocomplete="off" />
                <InputError :message="errors['persona.direccion']" class="mt-1" />
            </div>
            <CityFields :persona="persona" :disabled="disabled" :message="errors['persona.ciudad_id'] || errors['persona.departamento_id']" />
        </template>
    </div>
</template>

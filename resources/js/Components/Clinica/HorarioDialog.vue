<script setup>
import { computed, ref, watch } from "vue";
import { route } from "ziggy-js";
import { useForm } from "@inertiajs/vue3";
import axios from "axios";
import Button from "primevue/button";
import Dialog from "primevue/dialog";
import Message from "primevue/message";
import Select from "primevue/select";

// V3b — Horario semanal de atención de un profesional (hora local de la clínica).
// Sin bloques = sin restricción horaria. La API valida superposiciones y permisos.
const visible = defineModel("visible", { type: Boolean, default: false });
const props = defineProps({
    profesional: { type: Object, default: null },
    editable: { type: Boolean, default: false },
});

const DIAS = [
    { value: 1, label: "Lunes" }, { value: 2, label: "Martes" }, { value: 3, label: "Miércoles" },
    { value: 4, label: "Jueves" }, { value: 5, label: "Viernes" }, { value: 6, label: "Sábado" }, { value: 7, label: "Domingo" },
];
const form = useForm({ bloques: [] });
const estado = ref("cargando"); // cargando | ok | no_disponible
const nombre = computed(() => (props.profesional ? `${props.profesional.persona.nombre} ${props.profesional.persona.apellido}` : ""));

watch(visible, async (v) => {
    if (!v || !props.profesional) return;
    form.clearErrors();
    estado.value = "cargando";
    try {
        const { data } = await axios.get(route("clinica.profesionales.horario", props.profesional.id));
        form.bloques = data.bloques.map((b) => ({ ...b }));
        estado.value = data.disponible ? "ok" : "no_disponible";
    } catch {
        form.bloques = [];
        estado.value = "no_disponible";
    }
});

const agregar = (dia = 1) => form.bloques.push({ dia_semana: dia, hora_inicio: "08:00", hora_fin: "12:00" });
const quitar = (i) => form.bloques.splice(i, 1);
const ordenados = computed(() => form.bloques.map((b, i) => ({ ...b, i })).sort((a, b) => a.dia_semana - b.dia_semana || a.hora_inicio.localeCompare(b.hora_inicio)));
const guardar = () => form.post(route("clinica.profesionales.horario.guardar", props.profesional.id), { preserveScroll: true, preserveState: true, onSuccess: () => (visible.value = false) });
const input = "rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 px-2 py-1.5 text-sm";
</script>

<template>
    <Dialog v-model:visible="visible" modal :header="`Horario de atención · ${nombre}`" class="w-full max-w-2xl" :draggable="false">
        <p v-if="estado === 'cargando'" class="text-sm text-slate-400">Cargando…</p>
        <Message v-else-if="estado === 'no_disponible'" severity="warn" :closable="false">
            Los horarios de atención todavía no están habilitados en el servidor (migración pendiente). Mientras tanto, la agenda acepta cualquier horario.
        </Message>
        <form v-else class="space-y-4" @submit.prevent="guardar">
            <Message v-if="form.errors.general" severity="error">{{ form.errors.general }}</Message>
            <p class="text-xs text-slate-400">Hora de la clínica (Paraguay). Podés cargar varios bloques por día (mañana y tarde). Sin bloques, el profesional no tiene restricción de horario.</p>
            <p v-if="!form.bloques.length" class="text-sm text-slate-500 dark:text-slate-400">Sin horario cargado.</p>
            <ul class="space-y-2">
                <li v-for="b in ordenados" :key="b.i" class="flex flex-wrap items-center gap-2">
                    <Select v-model="form.bloques[b.i].dia_semana" :options="DIAS" option-label="label" option-value="value" class="w-36" :disabled="!editable" aria-label="Día" />
                    <input v-model="form.bloques[b.i].hora_inicio" type="time" step="300" :class="input" :disabled="!editable" aria-label="Desde" />
                    <span class="text-slate-400 text-sm">a</span>
                    <input v-model="form.bloques[b.i].hora_fin" type="time" step="300" :class="input" :disabled="!editable" aria-label="Hasta" />
                    <Button v-if="editable" icon="pi pi-trash" text rounded severity="secondary" aria-label="Quitar bloque" @click="quitar(b.i)" />
                </li>
            </ul>
            <p v-if="Object.keys(form.errors).some((k) => k.startsWith('bloques'))" class="text-sm text-red-500">Revisá los días y las horas de cada bloque.</p>
            <div v-if="editable" class="flex flex-wrap gap-2">
                <Button label="Agregar bloque" icon="pi pi-plus" text size="small" @click="agregar()" />
                <Button label="Lunes a viernes 08–12 y 14–18" text size="small" severity="secondary"
                    @click="form.bloques = [1, 2, 3, 4, 5].flatMap((d) => [{ dia_semana: d, hora_inicio: '08:00', hora_fin: '12:00' }, { dia_semana: d, hora_inicio: '14:00', hora_fin: '18:00' }])" />
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <Button label="Cerrar" severity="secondary" text @click="visible = false" />
                <Button v-if="editable" type="submit" label="Guardar horario" icon="pi pi-check" :loading="form.processing" />
            </div>
        </form>
    </Dialog>
</template>

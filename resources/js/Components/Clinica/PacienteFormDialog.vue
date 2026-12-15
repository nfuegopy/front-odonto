<script setup>
import { computed, ref, watch } from "vue";
import { route } from "ziggy-js";
import { useForm, usePage } from "@inertiajs/vue3";
import axios from "axios";
import Button from "primevue/button";
import Dialog from "primevue/dialog";
import Message from "primevue/message";
import Select from "primevue/select";
import Tag from "primevue/tag";
import InputError from "@/Components/InputError.vue";
import PersonaFields from "@/Components/Clinica/PersonaFields.vue";
import PersonaPicker from "@/Components/Clinica/PersonaPicker.vue";
import { sinUbicacionIntacta } from "@/Composables/useUbicacion";
import { RELACIONES } from "@/Composables/useClinic";
import { hoyParaguay, reglasPersona, validarFormulario } from "@/Composables/useValidacion";

// V2 — Alta y edición de paciente (lista y detalle). Antes de crear se buscan posibles
// duplicados EN ESTA CLÍNICA para reutilizar a la persona (RN-01). El estado (activo/
// inactivo) NO se edita aquí: es una operación aparte con su propio permiso.
const visible = defineModel("visible", { type: Boolean, default: false });
const props = defineProps({ paciente: { type: Object, default: null } });
const emit = defineEmits(["saved"]);

const vacia = () => ({ nombre: "", apellido: "", documento_tipo: "ci", documento_numero: "", fecha_nacimiento: "", telefono: "", email: "", direccion: "", ciudad_id: null, departamento_id: null });
const form = useForm({ persona: vacia(), persona_id: null, responsable_persona_id: null, responsable_relacion: null });
const candidatos = ref([]);
const responsableOpciones = ref([]);
const buscandoResp = ref(false);
const editando = computed(() => props.paciente);
const page = usePage();
const hoy = computed(() => hoyParaguay(page.props.hoy));
// Al corregir un campo se quita su error (del navegador o del servidor).
for (const k of ["nombre", "apellido", "documento_numero", "documento_tipo", "fecha_nacimiento", "telefono", "email"])
    watch(() => form.persona[k], () => form.errors[`persona.${k === "documento_tipo" ? "documento_numero" : k}`] && form.clearErrors(`persona.${k === "documento_tipo" ? "documento_numero" : k}`));

watch(visible, (v) => {
    if (!v) return;
    form.clearErrors();
    candidatos.value = [];
    const p = props.paciente;
    if (p) {
        form.persona = { ...vacia(), ...Object.fromEntries(Object.entries(p.persona).map(([k, val]) => [k, val ?? ""])) };
        if (!form.persona.documento_tipo) form.persona.documento_tipo = "ci";
        form.persona_id = null;
        form.responsable_persona_id = p.responsable?.persona.id ?? null;
        form.responsable_relacion = p.responsable?.relacion ?? null;
        responsableOpciones.value = p.responsable ? [{ id: p.responsable.persona.id, etiqueta: `${p.responsable.persona.nombre} ${p.responsable.persona.apellido}` }] : [];
    } else {
        Object.assign(form, { persona: vacia(), persona_id: null, responsable_persona_id: null, responsable_relacion: null });
        responsableOpciones.value = [];
    }
});

// RN-01: candidatos mientras se escribe el alta (mismo documento, nombre o nacimiento).
let candTimer = null;
watch(() => [form.persona.nombre, form.persona.apellido, form.persona.documento_numero, form.persona.fecha_nacimiento], () => {
    if (editando.value || form.persona_id || !visible.value) return;
    clearTimeout(candTimer);
    candTimer = setTimeout(async () => {
        const p = form.persona;
        const params = Object.fromEntries(Object.entries({ nombre: p.nombre?.trim(), apellido: p.apellido?.trim(), documento_numero: p.documento_numero?.trim(), fecha_nacimiento: p.fecha_nacimiento }).filter(([, v]) => v));
        if (!(params.documento_numero || (params.nombre && params.apellido) || (params.apellido && params.fecha_nacimiento))) { candidatos.value = []; return; }
        try { candidatos.value = (await axios.get(route("clinica.pacientes.candidatos"), { params })).data; } catch { candidatos.value = []; }
    }, 400);
});
const elegida = computed(() => candidatos.value.find((c) => c.id === form.persona_id));

// Responsable legal: entre los pacientes ACTIVOS de esta clínica (su persona).
let respTimer = null;
const buscarResponsable = (event) => {
    const term = (event?.value ?? "").trim();
    clearTimeout(respTimer);
    if (term.length < 2) return;
    respTimer = setTimeout(async () => {
        buscandoResp.value = true;
        try {
            const { data } = await axios.get(route("clinica.agenda.pacientes"), { params: { q: term } });
            const propia = props.paciente?.persona.id;
            responsableOpciones.value = data.filter((p) => p.persona_id !== propia).map((p) => ({ id: p.persona_id, etiqueta: `${p.nombre} · ficha #${p.numero_ficha}` }));
        } catch { responsableOpciones.value = []; } finally { buscandoResp.value = false; }
    }, 300);
};

const guardar = () => {
    clearTimeout(candTimer); // la búsqueda de coincidencias pendiente ya no hace falta
    // Primera capa (UX): datos claramente inválidos no se envían; Laravel y la API validan igual.
    if (!form.persona_id && !validarFormulario(form, reglasPersona(form.persona, hoy.value))) return;
    const opts = { preserveScroll: true, preserveState: true, onSuccess: () => { visible.value = false; emit("saved"); } };
    const responsable = (d) => ({ responsable_persona_id: d.responsable_persona_id, responsable_relacion: d.responsable_persona_id ? d.responsable_relacion : null });
    if (editando.value) {
        form.transform((d) => ({ persona: sinUbicacionIntacta(d.persona, editando.value.persona.ciudad_id), ...responsable(d) })).patch(route("clinica.pacientes.update", editando.value.id), opts);
    } else {
        form.transform((d) => ({ ...(d.persona_id ? { persona_id: d.persona_id } : { persona: d.persona }), ...responsable(d) }))
            .post(route("clinica.pacientes.store"), opts);
    }
};
</script>

<template>
    <Dialog v-model:visible="visible" modal :header="editando ? `Ficha N.º ${editando.numero_ficha}` : 'Nuevo paciente'" class="w-full max-w-3xl" :draggable="false">
        <form class="space-y-5" novalidate @submit.prevent="guardar">
            <Message v-if="form.errors.general" severity="error">{{ form.errors.general }}</Message>

            <PersonaPicker
                v-if="!editando"
                v-model="form.persona_id"
                exclude-role-field="paciente_id"
                exclude-role-label="Ya es paciente"
                :nombre="form.persona.nombre"
                :apellido="form.persona.apellido"
                :documento-numero="form.persona.documento_numero"
                :fecha-nacimiento="form.persona.fecha_nacimiento"
            />
            <PersonaFields v-if="!form.persona_id" v-model="form.persona" :errors="form.errors" />

            <fieldset class="border-t border-slate-100 dark:border-[#1E2633] pt-4">
                <legend class="text-sm font-semibold text-slate-600 dark:text-slate-300 pr-2">Responsable legal (opcional)</legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-2">
                    <div>
                        <label for="responsable" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Persona responsable</label>
                        <Select input-id="responsable" v-model="form.responsable_persona_id" :options="responsableOpciones" option-label="etiqueta" option-value="id"
                            filter :loading="buscandoResp" show-clear class="w-full" placeholder="Buscar paciente por nombre" empty-filter-message="Escribí al menos 2 letras" @filter="buscarResponsable" />
                        <p class="text-xs text-slate-400 mt-1">Debe estar registrado como paciente en esta clínica.</p>
                    </div>
                    <div v-if="form.responsable_persona_id">
                        <label for="relacion" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Relación *</label>
                        <Select input-id="relacion" v-model="form.responsable_relacion" :options="RELACIONES" option-label="label" option-value="value" class="w-full" />
                        <InputError :message="form.errors.responsable_relacion" class="mt-1" />
                    </div>
                </div>
            </fieldset>

            <div class="flex justify-end gap-2 pt-2">
                <Button label="Cancelar" severity="secondary" text @click="visible = false" />
                <Button type="submit" :label="editando ? 'Guardar cambios' : 'Registrar paciente'" icon="pi pi-check" :loading="form.processing" />
            </div>
        </form>
    </Dialog>
</template>

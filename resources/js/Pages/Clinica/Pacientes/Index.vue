<script setup>
import { computed, ref, watch } from "vue";
import { route } from "ziggy-js";
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import axios from "axios";
import Button from "primevue/button";
import Column from "primevue/column";
import DataTable from "primevue/datatable";
import Dialog from "primevue/dialog";
import InputText from "primevue/inputtext";
import Message from "primevue/message";
import Paginator from "primevue/paginator";
import Select from "primevue/select";
import Tag from "primevue/tag";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppEmptyState from "@/Components/App/AppEmptyState.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";
import InputError from "@/Components/InputError.vue";
import PersonaFields from "@/Components/Clinica/PersonaFields.vue";
import { RELACIONES, useClinic } from "@/Composables/useClinic";

// V2 — Pacientes de la clínica elegida. Sin cuenta de acceso. Antes de crear se buscan
// posibles duplicados EN ESTA CLÍNICA para reutilizar a la persona (RN-01).
const props = defineProps({
    pacientes: { type: Array, default: () => [] },
    meta: { type: Object, default: () => ({ total: 0, page: 1, limit: 20, totalPages: 0 }) },
    filters: { type: Object, default: () => ({ q: null, status: null, page: 1 }) },
    puedeEditar: { type: Boolean, default: false },
    error: { type: String, default: null },
});

const page = usePage();
const { current } = useClinic();
const flashSuccess = computed(() => page.props.flash?.success ?? null);

// --- Búsqueda y paginación del lado del servidor ---------------------------------
const q = ref(props.filters.q ?? "");
const status = ref(props.filters.status ?? null);
const loading = ref(false);
const reload = (p = 1) =>
    router.get(route("clinica.pacientes.index"), { q: q.value?.trim() || undefined, status: status.value || undefined, page: p > 1 ? p : undefined }, {
        preserveState: true, preserveScroll: true, replace: true,
        onStart: () => (loading.value = true), onFinish: () => (loading.value = false),
    });
let timer = null;
watch(q, () => { clearTimeout(timer); timer = setTimeout(() => reload(1), 350); });
watch(status, () => reload(1));

// --- Alta / edición ----------------------------------------------------------------
const vacia = () => ({ nombre: "", apellido: "", documento_tipo: "ci", documento_numero: "", fecha_nacimiento: "", telefono: "", email: "", direccion: "", ciudad: "" });
const dialog = ref(false);
const editando = ref(null); // paciente en edición o null (alta)
const form = useForm({ persona: vacia(), persona_id: null, status: "active", responsable_persona_id: null, responsable_relacion: null });
const candidatos = ref([]);
const responsableOpciones = ref([]);
const buscandoResp = ref(false);

const abrirAlta = () => {
    editando.value = null;
    form.reset(); form.clearErrors();
    form.persona = vacia(); form.persona_id = null; form.responsable_persona_id = null; form.responsable_relacion = null;
    candidatos.value = []; responsableOpciones.value = [];
    dialog.value = true;
};
const abrirEdicion = (p) => {
    editando.value = p;
    form.clearErrors();
    form.persona = { ...vacia(), ...Object.fromEntries(Object.entries(p.persona).map(([k, v]) => [k, v ?? ""])) };
    if (!form.persona.documento_tipo) form.persona.documento_tipo = "ci";
    form.persona_id = null;
    form.status = p.status;
    form.responsable_persona_id = p.responsable?.persona.id ?? null;
    form.responsable_relacion = p.responsable?.relacion ?? null;
    responsableOpciones.value = p.responsable ? [{ id: p.responsable.persona.id, etiqueta: `${p.responsable.persona.nombre} ${p.responsable.persona.apellido}` }] : [];
    candidatos.value = [];
    dialog.value = true;
};

// RN-01: candidatos mientras se escribe el alta (mismo documento, nombre o nacimiento).
let candTimer = null;
watch(() => [form.persona.nombre, form.persona.apellido, form.persona.documento_numero, form.persona.fecha_nacimiento], () => {
    if (editando.value || form.persona_id) return;
    clearTimeout(candTimer);
    candTimer = setTimeout(async () => {
        const p = form.persona;
        const params = Object.fromEntries(Object.entries({ nombre: p.nombre?.trim(), apellido: p.apellido?.trim(), documento_numero: p.documento_numero?.trim(), fecha_nacimiento: p.fecha_nacimiento }).filter(([, v]) => v));
        if (!(params.documento_numero || (params.nombre && params.apellido) || (params.apellido && params.fecha_nacimiento))) { candidatos.value = []; return; }
        try { candidatos.value = (await axios.get(route("clinica.pacientes.candidatos"), { params })).data; } catch { candidatos.value = []; }
    }, 400);
});
const usarPersona = (c) => { form.persona_id = c.id; };
const nombrePersonaElegida = computed(() => {
    const c = candidatos.value.find((x) => x.id === form.persona_id);
    return c ? `${c.nombre} ${c.apellido}` : "";
});

// Responsable legal: se elige entre los pacientes ACTIVOS de esta clínica (su persona).
let respTimer = null;
const buscarResponsable = (event) => {
    const term = (event?.value ?? "").trim();
    clearTimeout(respTimer);
    if (term.length < 2) return;
    respTimer = setTimeout(async () => {
        buscandoResp.value = true;
        try {
            const { data } = await axios.get(route("clinica.agenda.pacientes"), { params: { q: term } });
            const propia = editando.value?.persona.id;
            responsableOpciones.value = data
                .filter((p) => p.persona_id !== propia)
                .map((p) => ({ id: p.persona_id, etiqueta: `${p.nombre} · ficha #${p.numero_ficha}` }));
        } catch {
            responsableOpciones.value = [];
        } finally {
            buscandoResp.value = false;
        }
    }, 300);
};

const guardar = () => {
    const opts = { preserveScroll: true, onSuccess: () => { dialog.value = false; } };
    const data = (d) => ({
        ...d,
        persona: d.persona_id ? undefined : d.persona,
        responsable_relacion: d.responsable_persona_id ? d.responsable_relacion : null,
    });
    if (editando.value) {
        form.transform((d) => ({ persona: d.persona, status: d.status, responsable_persona_id: d.responsable_persona_id, responsable_relacion: d.responsable_persona_id ? d.responsable_relacion : null }))
            .patch(route("clinica.pacientes.update", editando.value.id), opts);
    } else {
        form.transform((d) => { const x = data(d); delete x.status; if (!x.persona_id) delete x.persona_id; return x; })
            .post(route("clinica.pacientes.store"), opts);
    }
};

const edad = (fecha) => {
    if (!fecha) return null;
    const [y, m, d] = fecha.split("-").map(Number);
    const hoy = new Date();
    let e = hoy.getFullYear() - y;
    if (hoy.getMonth() + 1 < m || (hoy.getMonth() + 1 === m && hoy.getDate() < d)) e--;
    return e;
};
const STATUS_OPTIONS = [
    { label: "Todos", value: null },
    { label: "Activos", value: "active" },
    { label: "Inactivos", value: "inactive" },
];
</script>

<template>
    <Head title="Pacientes" />

    <AuthenticatedLayout>
        <div class="p-8 max-w-6xl">
            <AppPageHeader title="Pacientes" :subtitle="current ? current.name : ''" icon="pi pi-user">
                <template #actions>
                    <AppHomeButton />
                    <Button v-if="puedeEditar && !error" label="Nuevo paciente" icon="pi pi-plus" @click="abrirAlta" />
                </template>
            </AppPageHeader>

            <Message v-if="flashSuccess" severity="success" class="mb-4">{{ flashSuccess }}</Message>

            <div class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633]">
                <AppErrorState v-if="error" :kind="error" :message="error === 'forbidden' ? 'Tu rol en esta clínica no permite ver pacientes.' : ''" />
                <template v-else>
                    <div class="p-4 flex flex-col sm:flex-row gap-3 border-b border-slate-100 dark:border-[#1E2633]">
                        <span class="relative flex-1">
                            <i class="pi pi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                            <InputText v-model="q" class="w-full !pl-9" placeholder="Buscar por nombre, documento o N.º de ficha" aria-label="Buscar pacientes" />
                        </span>
                        <Select v-model="status" :options="STATUS_OPTIONS" option-label="label" option-value="value" class="sm:w-44" aria-label="Estado" />
                    </div>

                    <AppEmptyState v-if="!pacientes.length && !loading" icon="pi pi-user"
                        :title="filters.q || filters.status ? 'Sin resultados' : 'Todavía no hay pacientes'"
                        :message="filters.q || filters.status ? 'Probá con otro nombre o documento.' : 'Registrá el primer paciente de la clínica.'">
                        <Button v-if="puedeEditar && !filters.q" label="Registrar paciente" icon="pi pi-plus" @click="abrirAlta" />
                    </AppEmptyState>

                    <DataTable v-else :value="pacientes" data-key="id" :loading="loading" size="small" row-hover>
                        <Column header="Ficha" style="width: 6rem">
                            <template #body="{ data }"><span class="font-mono text-sm text-slate-500">#{{ data.numero_ficha }}</span></template>
                        </Column>
                        <Column header="Paciente">
                            <template #body="{ data }">
                                <p class="font-medium text-slate-700 dark:text-slate-200">{{ data.persona.apellido }}, {{ data.persona.nombre }}</p>
                                <p class="text-xs text-slate-400">
                                    <span v-if="data.persona.documento_numero">{{ data.persona.documento_tipo?.toUpperCase() }} {{ data.persona.documento_numero }}</span>
                                    <span v-if="edad(data.persona.fecha_nacimiento) !== null"> · {{ edad(data.persona.fecha_nacimiento) }} años</span>
                                    <span v-if="data.responsable"> · Responsable: {{ data.responsable.persona.nombre }} {{ data.responsable.persona.apellido }}</span>
                                </p>
                            </template>
                        </Column>
                        <Column header="Contacto">
                            <template #body="{ data }">
                                <span class="text-sm text-slate-600 dark:text-slate-300">{{ data.persona.telefono || data.persona.email || "—" }}</span>
                            </template>
                        </Column>
                        <Column header="Estado" style="width: 7rem">
                            <template #body="{ data }"><Tag :value="data.status === 'active' ? 'Activo' : 'Inactivo'" :severity="data.status === 'active' ? 'success' : 'secondary'" /></template>
                        </Column>
                        <Column v-if="puedeEditar" header="" style="width: 4rem">
                            <template #body="{ data }">
                                <Button icon="pi pi-pencil" text rounded :aria-label="`Editar ${data.persona.nombre}`" @click="abrirEdicion(data)" />
                            </template>
                        </Column>
                    </DataTable>
                    <Paginator v-if="meta.totalPages > 1" :rows="meta.limit" :total-records="meta.total" :first="(meta.page - 1) * meta.limit" @page="(e) => reload(e.page + 1)" />
                </template>
            </div>
        </div>

        <Dialog v-model:visible="dialog" modal :header="editando ? `Ficha N.º ${editando.numero_ficha}` : 'Nuevo paciente'" class="w-full max-w-3xl" :draggable="false">
            <form class="space-y-5" @submit.prevent="guardar">
                <Message v-if="form.errors.general" severity="error">{{ form.errors.general }}</Message>

                <div v-if="form.persona_id" class="rounded-lg border border-teal-200 dark:border-teal-900 bg-teal-50 dark:bg-teal-950/30 p-3 flex items-center gap-3">
                    <i class="pi pi-link text-teal-600" aria-hidden="true"></i>
                    <p class="text-sm flex-1 text-slate-700 dark:text-slate-200">Se usará la persona ya registrada en la clínica: <strong>{{ nombrePersonaElegida }}</strong>.</p>
                    <Button label="Cancelar" text size="small" @click="form.persona_id = null" />
                </div>
                <PersonaFields v-else v-model="form.persona" :errors="form.errors" />

                <div v-if="!editando && !form.persona_id && candidatos.length" class="rounded-lg border border-amber-200 dark:border-amber-900 bg-amber-50 dark:bg-amber-950/30 p-3">
                    <p class="text-sm font-medium text-amber-800 dark:text-amber-300 mb-2">Posibles coincidencias en esta clínica</p>
                    <ul class="space-y-1">
                        <li v-for="c in candidatos" :key="c.id" class="flex items-center gap-2 text-sm">
                            <span class="flex-1 text-slate-700 dark:text-slate-200">
                                {{ c.nombre }} {{ c.apellido }}<span v-if="c.documento_numero"> · {{ c.documento_numero }}</span><span v-if="c.fecha_nacimiento"> · {{ c.fecha_nacimiento }}</span>
                                <Tag v-if="c.paciente_id" value="Ya es paciente" severity="warn" class="ml-1" />
                                <Tag v-if="c.profesional_id" value="Profesional" severity="info" class="ml-1" />
                            </span>
                            <Button v-if="!c.paciente_id" label="Usar esta persona" size="small" text @click="usarPersona(c)" />
                        </li>
                    </ul>
                </div>

                <fieldset class="border-t border-slate-100 dark:border-[#1E2633] pt-4">
                    <legend class="text-sm font-semibold text-slate-600 dark:text-slate-300 pr-2">Responsable legal (opcional)</legend>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-2">
                        <div>
                            <label for="responsable" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Persona responsable</label>
                            <Select input-id="responsable" v-model="form.responsable_persona_id" :options="responsableOpciones" option-label="etiqueta" option-value="id"
                                filter :loading="buscandoResp" show-clear class="w-full" placeholder="Buscar por nombre y apellido" @filter="buscarResponsable" />
                            <p class="text-xs text-slate-400 mt-1">Debe estar registrada en esta clínica.</p>
                        </div>
                        <div v-if="form.responsable_persona_id">
                            <label for="relacion" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Relación *</label>
                            <Select input-id="relacion" v-model="form.responsable_relacion" :options="RELACIONES" option-label="label" option-value="value" class="w-full" />
                            <InputError :message="form.errors.responsable_relacion" class="mt-1" />
                        </div>
                    </div>
                </fieldset>

                <div v-if="editando" class="flex items-center gap-3">
                    <label for="estado" class="text-sm font-medium text-slate-600 dark:text-slate-300">Estado</label>
                    <Select input-id="estado" v-model="form.status" :options="[{ label: 'Activo', value: 'active' }, { label: 'Inactivo', value: 'inactive' }]" option-label="label" option-value="value" />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <Button label="Cancelar" severity="secondary" text @click="dialog = false" />
                    <Button type="submit" :label="editando ? 'Guardar cambios' : 'Registrar paciente'" icon="pi pi-check" :loading="form.processing" />
                </div>
            </form>
        </Dialog>
    </AuthenticatedLayout>
</template>

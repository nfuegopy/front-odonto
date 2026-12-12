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
import Select from "primevue/select";
import Tag from "primevue/tag";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppEmptyState from "@/Components/App/AppEmptyState.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";
import InputError from "@/Components/InputError.vue";
import PersonaFields from "@/Components/Clinica/PersonaFields.vue";
import HorarioDialog from "@/Components/Clinica/HorarioDialog.vue";
import { ESPECIALIDADES, especialidadLabel, useClinic } from "@/Composables/useClinic";
import { reglasPersona, validarFormulario } from "@/Composables/useValidacion";

// V2 — Profesionales de la clínica. Pueden existir sin cuenta; vincular una cuenta
// (miembro activo de ESTA clínica) es opcional y no cambia sus permisos.
const props = defineProps({
    profesionales: { type: Array, default: () => [] },
    miembros: { type: Array, default: () => [] },
    puedeEditar: { type: Boolean, default: false },
    error: { type: String, default: null },
});

const page = usePage();
const { current } = useClinic();
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const accionError = computed(() => page.props.errors?.general ?? null);
const dlgHorario = ref(false);
const profHorario = ref(null);
const abrirHorario = (p) => { profHorario.value = p; dlgHorario.value = true; };
const cambiarEstado = (p) =>
    router.post(route("clinica.profesionales.estado", p.id), { status: p.status === "active" ? "inactive" : "active" }, { preserveScroll: true, preserveState: true });
const filtro = ref("");
const visibles = computed(() => {
    const t = filtro.value.trim().toLowerCase();
    if (!t) return props.profesionales;
    return props.profesionales.filter((p) =>
        `${p.persona.nombre} ${p.persona.apellido} ${p.matricula ?? ""} ${especialidadLabel(p.especialidad)}`.toLowerCase().includes(t));
});
const cuenta = (id) => props.miembros.find((m) => m.membership_id === id);
// PrimeVue Select no muestra una opción con valor null: "sin cuenta" = placeholder + limpiar.
const opcionesCuenta = computed(() => props.miembros.map((m) => ({ ...m, etiqueta: `${m.nombre || m.email} · ${m.email}` })));

const vacia = () => ({ nombre: "", apellido: "", documento_tipo: "ci", documento_numero: "", telefono: "", email: "" });
const dialog = ref(false);
const editando = ref(null);
const form = useForm({ persona: vacia(), persona_id: null, matricula: "", especialidad: "odontologia_general", membership_id: null });
const candidatos = ref([]);

const abrirAlta = () => {
    editando.value = null;
    form.clearErrors();
    Object.assign(form, { persona: vacia(), persona_id: null, matricula: "", especialidad: "odontologia_general", membership_id: null });
    candidatos.value = [];
    dialog.value = true;
};
const abrirEdicion = (p) => {
    editando.value = p;
    form.clearErrors();
    Object.assign(form, {
        persona: { ...vacia(), ...Object.fromEntries(Object.entries(p.persona).map(([k, v]) => [k, v ?? ""])) },
        persona_id: null, matricula: p.matricula ?? "", especialidad: p.especialidad, membership_id: p.membership_id,
    });
    if (!form.persona.documento_tipo) form.persona.documento_tipo = "ci";
    dialog.value = true;
};

// Reutilizar a una persona ya registrada en la clínica (p. ej. un paciente que también atiende).
let t = null;
watch(() => [form.persona.nombre, form.persona.apellido, form.persona.documento_numero], () => {
    if (editando.value || form.persona_id) return;
    clearTimeout(t);
    t = setTimeout(async () => {
        const p = form.persona;
        const params = Object.fromEntries(Object.entries({ nombre: p.nombre?.trim(), apellido: p.apellido?.trim(), documento_numero: p.documento_numero?.trim() }).filter(([, v]) => v));
        if (!(params.documento_numero || (params.nombre && params.apellido))) { candidatos.value = []; return; }
        try { candidatos.value = (await axios.get(route("clinica.pacientes.candidatos"), { params })).data; } catch { candidatos.value = []; }
    }, 400);
});
const elegida = computed(() => candidatos.value.find((c) => c.id === form.persona_id));
// Al corregir un campo se quita su error.
for (const k of ["nombre", "apellido", "documento_numero", "telefono", "email"])
    watch(() => form.persona[k], () => form.errors[`persona.${k}`] && form.clearErrors(`persona.${k}`));

const guardar = () => {
    clearTimeout(t); // la búsqueda de coincidencias pendiente ya no hace falta
    // Primera capa (UX): datos claramente inválidos no se envían; Laravel y la API validan igual.
    if (!form.persona_id && !validarFormulario(form, reglasPersona(form.persona, null, { completa: false }))) return;
    const opts = { preserveScroll: true, preserveState: true, onSuccess: () => { dialog.value = false; } };
    if (editando.value) {
        // Solo los campos del formulario: la API conserva nacimiento y domicilio.
        form.transform((d) => ({ persona: d.persona, matricula: d.matricula, especialidad: d.especialidad, membership_id: d.membership_id }))
            .patch(route("clinica.profesionales.update", editando.value.id), opts);
    } else {
        form.transform((d) => {
            const x = { matricula: d.matricula, especialidad: d.especialidad, membership_id: d.membership_id };
            return d.persona_id ? { ...x, persona_id: d.persona_id } : { ...x, persona: d.persona };
        }).post(route("clinica.profesionales.store"), opts);
    }
};
</script>

<template>
    <Head title="Profesionales" />

    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-6xl">
            <AppPageHeader title="Profesionales" :subtitle="current ? current.name : ''" icon="pi pi-id-card">
                <template #actions>
                    <AppHomeButton />
                    <Button v-if="puedeEditar && !error" label="Nuevo profesional" icon="pi pi-plus" @click="abrirAlta" />
                </template>
            </AppPageHeader>

            <Message v-if="flashSuccess" severity="success" class="mb-4">{{ flashSuccess }}</Message>
            <Message v-if="accionError && !dialog" severity="error" class="mb-4">{{ accionError }}</Message>

            <div class="odonto-card overflow-hidden">
                <AppErrorState v-if="error" :kind="error" :message="error === 'forbidden' ? 'Tu rol en esta clínica no permite ver profesionales.' : ''" />
                <template v-else>
                    <div class="p-4 border-b border-[var(--odonto-border)] bg-odonto-bg/40 dark:bg-[#12222F]">
                        <InputText v-model="filtro" class="w-full sm:w-80" placeholder="Filtrar por nombre, matrícula o especialidad" aria-label="Filtrar profesionales" />
                    </div>
                    <AppEmptyState v-if="!visibles.length" icon="pi pi-id-card"
                        :title="filtro ? 'Sin resultados' : 'Todavía no hay profesionales'"
                        :message="filtro ? '' : (puedeEditar ? 'Registrá a los odontólogos que atienden en la clínica para poder agendar turnos.' : 'El administrador de la clínica todavía no registró profesionales.')">
                        <Button v-if="puedeEditar && !filtro" label="Registrar profesional" icon="pi pi-plus" @click="abrirAlta" />
                    </AppEmptyState>
                    <DataTable v-else :value="visibles" data-key="id" size="small" row-hover scrollable>
                        <Column header="Profesional">
                            <template #body="{ data }">
                                <p class="font-semibold text-odonto-deep dark:text-slate-100">{{ data.persona.apellido }}, {{ data.persona.nombre }}</p>
                                <p class="text-xs text-odonto-muted dark:text-slate-400 tabular-nums">{{ data.persona.telefono || data.persona.email || "" }}</p>
                            </template>
                        </Column>
                        <Column header="Especialidad"><template #body="{ data }"><span class="text-sm text-odonto-deep dark:text-slate-200">{{ especialidadLabel(data.especialidad) }}</span></template></Column>
                        <Column header="Matrícula"><template #body="{ data }"><span class="tabular-nums font-medium text-sm text-odonto-primary dark:text-[#74C8C5]">{{ data.matricula || "—" }}</span></template></Column>
                        <Column header="Cuenta">
                            <template #body="{ data }">
                                <span v-if="data.membership_id" class="text-sm text-odonto-muted dark:text-slate-300"><i class="pi pi-link text-xs mr-1 text-odonto-primary dark:text-[#74C8C5]" aria-hidden="true"></i>{{ cuenta(data.membership_id)?.email || "Vinculada" }}</span>
                                <span v-else class="text-sm text-odonto-muted/70 dark:text-slate-500">Sin cuenta</span>
                            </template>
                        </Column>
                        <Column header="Estado" style="width: 7rem">
                            <template #body="{ data }"><Tag :value="data.status === 'active' ? 'Activo' : 'Inactivo'" :severity="data.status === 'active' ? 'success' : 'secondary'" /></template>
                        </Column>
                        <Column header="" style="width: 9rem">
                            <template #body="{ data }">
                                <div class="flex justify-end">
                                    <Button icon="pi pi-clock" text rounded :aria-label="`Horario de ${data.persona.nombre}`" v-tooltip.top="'Horario de atención'" @click="abrirHorario(data)" />
                                    <template v-if="puedeEditar">
                                    <Button icon="pi pi-pencil" text rounded :aria-label="`Editar ${data.persona.nombre}`" v-tooltip.top="'Editar'" @click="abrirEdicion(data)" />
                                    <Button :icon="data.status === 'active' ? 'pi pi-ban' : 'pi pi-check-circle'" text rounded :severity="data.status === 'active' ? 'secondary' : 'success'"
                                        :aria-label="data.status === 'active' ? `Desactivar ${data.persona.nombre}` : `Activar ${data.persona.nombre}`"
                                        v-tooltip.top="data.status === 'active' ? 'Desactivar (no recibe turnos nuevos)' : 'Activar'" @click="cambiarEstado(data)" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>
            </div>
        </div>

        <Dialog v-model:visible="dialog" modal :header="editando ? 'Editar profesional' : 'Nuevo profesional'" class="w-full max-w-3xl" :draggable="false">
            <form class="space-y-5" novalidate @submit.prevent="guardar">
                <Message v-if="form.errors.general" severity="error">{{ form.errors.general }}</Message>

                <div v-if="elegida" class="rounded-xl border border-odonto-mint-border bg-odonto-mint dark:bg-[#137E81]/20 p-3 flex items-center gap-3">
                    <i class="pi pi-link text-odonto-primary dark:text-[#74C8C5]" aria-hidden="true"></i>
                    <p class="text-sm flex-1 text-slate-700 dark:text-slate-200">Se usará la persona ya registrada: <strong>{{ elegida.nombre }} {{ elegida.apellido }}</strong>.</p>
                    <Button label="Cancelar" text size="small" @click="form.persona_id = null" />
                </div>
                <PersonaFields v-else v-model="form.persona" :errors="form.errors" :completa="false" />

                <div v-if="!editando && !form.persona_id && candidatos.length" class="rounded-lg border border-amber-200 dark:border-amber-900 bg-amber-50 dark:bg-amber-950/30 p-3">
                    <p class="text-sm font-medium text-amber-800 dark:text-amber-300 mb-2">Ya registradas en esta clínica</p>
                    <ul class="space-y-1">
                        <li v-for="c in candidatos" :key="c.id" class="flex items-center gap-2 text-sm">
                            <span class="flex-1 text-slate-700 dark:text-slate-200">{{ c.nombre }} {{ c.apellido }}<span v-if="c.documento_numero"> · {{ c.documento_numero }}</span>
                                <Tag v-if="c.paciente_id" value="Paciente" severity="info" class="ml-1" />
                                <Tag v-if="c.profesional_id" value="Ya es profesional" severity="warn" class="ml-1" />
                            </span>
                            <Button v-if="!c.profesional_id" label="Usar esta persona" size="small" text @click="form.persona_id = c.id" />
                        </li>
                    </ul>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-[var(--odonto-border)] pt-4">
                    <div>
                        <label for="especialidad" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Especialidad *</label>
                        <Select input-id="especialidad" v-model="form.especialidad" :options="ESPECIALIDADES" option-label="label" option-value="value" class="w-full" />
                        <InputError :message="form.errors.especialidad" class="mt-1" />
                    </div>
                    <div>
                        <label for="matricula" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Matrícula profesional</label>
                        <InputText id="matricula" v-model="form.matricula" class="w-full" maxlength="50" placeholder="Opcional" />
                        <InputError :message="form.errors.matricula" class="mt-1" />
                    </div>
                    <div v-if="miembros.length">
                        <label for="cuenta" class="block text-sm font-medium text-slate-600 dark:text-slate-300 mb-1">Cuenta de acceso</label>
                        <Select input-id="cuenta" v-model="form.membership_id" :options="opcionesCuenta" option-label="etiqueta" option-value="membership_id" class="w-full" placeholder="Sin cuenta de acceso" show-clear />
                        <p class="text-xs text-slate-400 mt-1">Opcional. Los permisos los dan los roles de la cuenta, no la especialidad.</p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <Button label="Cancelar" severity="secondary" text @click="dialog = false" />
                    <Button type="submit" :label="editando ? 'Guardar cambios' : 'Registrar profesional'" icon="pi pi-check" :loading="form.processing" />
                </div>
            </form>
        </Dialog>
        <HorarioDialog v-model:visible="dlgHorario" :profesional="profHorario" :editable="puedeEditar" />
    </AuthenticatedLayout>
</template>

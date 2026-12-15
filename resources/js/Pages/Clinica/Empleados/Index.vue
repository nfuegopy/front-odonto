<script setup>
import { computed, ref, watch } from "vue";
import { route } from "ziggy-js";
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import Button from "primevue/button";
import Column from "primevue/column";
import DataTable from "primevue/datatable";
import Dialog from "primevue/dialog";
import InputText from "primevue/inputtext";
import Message from "primevue/message";
import Paginator from "primevue/paginator";
import RadioButton from "primevue/radiobutton";
import Select from "primevue/select";
import Tag from "primevue/tag";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppEmptyState from "@/Components/App/AppEmptyState.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";
import InputError from "@/Components/InputError.vue";
import PersonaFields from "@/Components/Clinica/PersonaFields.vue";
import PersonaPicker from "@/Components/Clinica/PersonaPicker.vue";
import { useClinic } from "@/Composables/useClinic";
import { reglasPersona, validarFormulario } from "@/Composables/useValidacion";

const props = defineProps({
    empleados: { type: Array, default: () => [] },
    meta: { type: Object, default: () => ({ total: 0, page: 1, limit: 20, totalPages: 0 }) },
    filters: { type: Object, default: () => ({ q: null, status: null, page: 1 }) },
    miembros: { type: Array, default: () => [] },
    puedeEditar: { type: Boolean, default: false },
    error: { type: String, default: null },
});

const page = usePage();
const { current } = useClinic();
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const accionError = computed(() => page.props.errors?.general ?? null);
const userIdActual = computed(() => page.props.auth?.userFromApi?.id ?? null);

const q = ref(props.filters.q ?? "");
const status = ref(props.filters.status ?? null);
const loading = ref(false);
const reload = (p = 1) =>
    router.get(
        route("clinica.empleados.index"),
        { q: q.value?.trim() || undefined, status: status.value || undefined, page: p > 1 ? p : undefined },
        { preserveState: true, preserveScroll: true, replace: true, onStart: () => (loading.value = true), onFinish: () => (loading.value = false) }
    );
let timer = null;
watch(q, () => { clearTimeout(timer); timer = setTimeout(() => reload(1), 350); });
watch(status, () => reload(1));

const STATUS_OPTIONS = [
    { label: "Activos", value: "active" },
    { label: "Inactivos", value: "inactive" },
];

const vacia = () => ({ nombre: "", apellido: "", documento_tipo: "ci", documento_numero: "", fecha_nacimiento: "", telefono: "", email: "", direccion: "", ciudad: "" });
const dialog = ref(false);
const editando = ref(null);
const form = useForm({
    persona: vacia(),
    persona_id: null,
    employee_code: "",
    display_name: "",
    membership_id: null,
});

const cuenta = (id) => props.miembros.find((m) => m.membership_id === id);
const miMembresia = computed(() => props.miembros.find((m) => m.user_id && m.user_id === userIdActual.value) ?? null);
const puedeVincularme = computed(() => {
    if (!miMembresia.value) return false;
    const ocupada = props.empleados.some(
        (e) => e.membership_id === miMembresia.value.membership_id && e.id !== editando.value?.id
    );
    return !ocupada && form.membership_id !== miMembresia.value.membership_id;
});

const abrirAlta = () => {
    editando.value = null;
    form.clearErrors();
    Object.assign(form, { persona: vacia(), persona_id: null, employee_code: "", display_name: "", membership_id: null });
    dialog.value = true;
};

const abrirEdicion = (e) => {
    editando.value = e;
    form.clearErrors();
    Object.assign(form, {
        persona: e.persona ? { ...vacia(), ...Object.fromEntries(Object.entries(e.persona).map(([k, v]) => [k, v ?? ""])) } : vacia(),
        persona_id: null,
        employee_code: e.employee_code,
        display_name: e.display_name,
        membership_id: e.membership_id,
    });
    if (!form.persona.documento_tipo) form.persona.documento_tipo = "ci";
    dialog.value = true;
};

const onPersonaSelected = (p) => {
    if (p && !form.display_name.trim()) {
        form.display_name = `${p.nombre} ${p.apellido}`.trim();
    }
};

const estadoDialog = ref(false);
const empleadoEstado = ref(null);
const decisionRevocar = ref(null);
const procesandoEstado = ref(false);

const cambiarEstado = (e) => {
    if (e.status === "inactive") {
        router.post(
            route("clinica.empleados.estado", e.id),
            { status: "active" },
            { preserveScroll: true, preserveState: true }
        );
        return;
    }
    empleadoEstado.value = e;
    decisionRevocar.value = e.membership_id ? null : false;
    estadoDialog.value = true;
};

const confirmarDesactivacion = () => {
    const e = empleadoEstado.value;
    if (!e) return;
    if (e.membership_id && decisionRevocar.value === null) return;
    procesandoEstado.value = true;
    const payload = { status: "inactive" };
    if (e.membership_id) {
        payload.revoke_membership = decisionRevocar.value;
    }
    router.post(route("clinica.empleados.estado", e.id), payload, {
        preserveScroll: true,
        preserveState: true,
        onFinish: () => {
            procesandoEstado.value = false;
            estadoDialog.value = false;
            empleadoEstado.value = null;
        },
    });
};

const guardar = () => {
    if (!editando.value && !form.persona_id) {
        if (!validarFormulario(form, reglasPersona(form.persona, null, { completa: false }))) return;
    }
    const opts = { preserveScroll: true, preserveState: true, onSuccess: () => { dialog.value = false; } };
    if (editando.value) {
        form.transform((d) => ({
            employee_code: d.employee_code,
            display_name: d.display_name,
            membership_id: d.membership_id,
            ...(!editando.value.persona_id && d.persona_id ? { persona_id: d.persona_id } : {}),
            ...(editando.value.persona_id ? { persona: d.persona } : {}),
        })).patch(route("clinica.empleados.update", editando.value.id), opts);
    } else {
        form.transform((d) => ({
            employee_code: d.employee_code,
            display_name: d.display_name || undefined,
            membership_id: d.membership_id,
            ...(d.persona_id ? { persona_id: d.persona_id } : { persona: d.persona }),
        })).post(route("clinica.empleados.store"), opts);
    }
};
</script>

<template>
    <Head title="Empleados" />

    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-6xl">
            <AppPageHeader title="Empleados" :subtitle="current ? `${current.name} · personal laboral` : ''" icon="pi pi-briefcase">
                <template #actions>
                    <AppHomeButton />
                    <Button v-if="puedeEditar && !error" label="Nuevo empleado" icon="pi pi-plus" @click="abrirAlta" />
                </template>
            </AppPageHeader>

            <Message v-if="flashSuccess" severity="success" class="mb-4">{{ flashSuccess }}</Message>
            <Message v-if="accionError && !dialog" severity="error" class="mb-4">{{ accionError }}</Message>

            <div class="odonto-card overflow-hidden">
                <AppErrorState v-if="error" :kind="error" :message="error === 'forbidden' ? 'Tu rol en esta clínica no permite ver empleados.' : ''" />
                <template v-else>
                    <div class="p-4 flex flex-col sm:flex-row gap-3 border-b border-[var(--odonto-border)] bg-odonto-bg/40 dark:bg-[#12222F]">
                        <span class="relative flex-1">
                            <i class="pi pi-search absolute left-3 top-1/2 -translate-y-1/2 text-odonto-muted" aria-hidden="true"></i>
                            <InputText v-model="q" class="w-full !pl-9" placeholder="Buscar por nombre o código de empleado" aria-label="Buscar empleados" />
                        </span>
                        <Select v-model="status" :options="STATUS_OPTIONS" option-label="label" option-value="value" class="sm:w-44" placeholder="Todos los estados" show-clear aria-label="Estado" />
                    </div>

                    <AppEmptyState
                        v-if="!empleados.length && !loading"
                        icon="pi pi-briefcase"
                        :title="filters.q || filters.status ? 'Sin resultados' : 'Todavía no hay empleados registrados'"
                        :message="filters.q || filters.status ? 'Probá con otro nombre o código.' : 'Registrá recepcionistas, asistentes o personal reutilizando una persona existente o creando una nueva.'"
                    >
                        <Button v-if="puedeEditar && !filters.q" label="Registrar empleado" icon="pi pi-plus" @click="abrirAlta" />
                    </AppEmptyState>

                    <DataTable v-else :value="empleados" data-key="id" :loading="loading" size="small" row-hover scrollable>
                        <Column header="Código" style="width: 8rem">
                            <template #body="{ data }">
                                <span class="tabular-nums font-semibold text-sm text-odonto-primary dark:text-[#74C8C5]">{{ data.employee_code }}</span>
                            </template>
                        </Column>
                        <Column header="Empleado">
                            <template #body="{ data }">
                                <p class="font-semibold text-odonto-deep dark:text-slate-100">{{ data.display_name }}</p>
                                <p class="text-xs text-odonto-muted dark:text-slate-400 tabular-nums">
                                    <span v-if="data.persona?.documento_numero">{{ data.persona.documento_tipo?.toUpperCase() }} {{ data.persona.documento_numero }}</span>
                                    <span v-else-if="data.persona">Sin documento</span>
                                    <span v-else>Sin persona vinculada</span>
                                </p>
                            </template>
                        </Column>
                        <Column header="Acceso al sistema">
                            <template #body="{ data }">
                                <span v-if="data.membership_id" class="inline-flex items-center gap-1.5 text-sm text-odonto-deep dark:text-slate-200">
                                    <i class="pi pi-user-check text-xs text-odonto-primary dark:text-[#74C8C5]" aria-hidden="true"></i>
                                    {{ cuenta(data.membership_id)?.email || "Miembro vinculado" }}
                                </span>
                                <span v-else class="text-xs text-odonto-muted dark:text-slate-400">Sin cuenta de acceso</span>
                            </template>
                        </Column>
                        <Column header="Estado" style="width: 7rem">
                            <template #body="{ data }">
                                <Tag :value="data.status === 'active' ? 'Activo' : 'Inactivo'" :severity="data.status === 'active' ? 'success' : 'secondary'" />
                            </template>
                        </Column>
                        <Column v-if="puedeEditar" header="" style="width: 7rem">
                            <template #body="{ data }">
                                <div class="flex justify-end">
                                    <Button icon="pi pi-pencil" text rounded :aria-label="`Editar ${data.display_name}`" v-tooltip.top="'Editar'" @click="abrirEdicion(data)" />
                                    <Button
                                        :icon="data.status === 'active' ? 'pi pi-ban' : 'pi pi-check-circle'"
                                        text
                                        rounded
                                        :severity="data.status === 'active' ? 'secondary' : 'success'"
                                        :aria-label="data.status === 'active' ? `Desactivar ${data.display_name}` : `Activar ${data.display_name}`"
                                        @click="cambiarEstado(data)"
                                    />
                                </div>
                            </template>
                        </Column>
                    </DataTable>

                    <Paginator
                        v-if="meta.totalPages > 1"
                        :rows="meta.limit"
                        :total-records="meta.total"
                        :first="(meta.page - 1) * meta.limit"
                        @page="(e) => reload(e.page + 1)"
                        class="border-t border-[var(--odonto-border)]"
                    />
                </template>
            </div>
        </div>

        <Dialog v-model:visible="dialog" modal :header="editando ? 'Editar empleado' : 'Nuevo empleado'" class="w-full max-w-3xl" :draggable="false">
            <form class="space-y-5" novalidate @submit.prevent="guardar">
                <Message v-if="form.errors.general" severity="error">{{ form.errors.general }}</Message>

                <PersonaPicker
                    v-if="!editando || !editando.persona_id"
                    v-model="form.persona_id"
                    exclude-role-field="empleado_id"
                    exclude-role-label="Ya es empleado"
                    :nombre="form.persona.nombre"
                    :apellido="form.persona.apellido"
                    :documento-numero="form.persona.documento_numero"
                    @selected="onPersonaSelected"
                />

                <p
                    v-if="editando && !editando.persona_id && !form.persona_id"
                    class="text-xs text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 rounded-lg px-3 py-2"
                >
                    Este empleado aún no tiene persona vinculada. Buscá y seleccioná la persona existente arriba para vincularlo sin duplicar su identidad.
                </p>

                <PersonaFields v-if="!form.persona_id && (!editando || editando.persona_id)" v-model="form.persona" :errors="form.errors" :completa="false" />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-[var(--odonto-border)] pt-4">
                    <div>
                        <label for="emp-code" class="block text-sm font-medium text-odonto-deep dark:text-slate-200 mb-1">Código laboral *</label>
                        <InputText id="emp-code" v-model="form.employee_code" class="w-full" placeholder="Ej.: REC-001" />
                        <InputError :message="form.errors.employee_code" />
                    </div>
                    <div>
                        <label for="emp-name" class="block text-sm font-medium text-odonto-deep dark:text-slate-200 mb-1">Nombre visible</label>
                        <InputText id="emp-name" v-model="form.display_name" class="w-full" placeholder="Se completa desde la persona" />
                        <InputError :message="form.errors.display_name" />
                    </div>
                    <div class="sm:col-span-2">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                            <label for="emp-mem" class="block text-sm font-medium text-odonto-deep dark:text-slate-200">Cuenta de acceso (opcional)</label>
                            <Button
                                v-if="puedeVincularme"
                                type="button"
                                label="Vincular mi cuenta"
                                icon="pi pi-user-plus"
                                text
                                size="small"
                                @click="form.membership_id = miMembresia.membership_id"
                            />
                        </div>
                        <Select
                            input-id="emp-mem"
                            v-model="form.membership_id"
                            :options="miembros"
                            option-label="email"
                            option-value="membership_id"
                            class="w-full"
                            placeholder="Sin cuenta de acceso"
                            show-clear
                        />
                        <p class="text-xs text-odonto-muted dark:text-slate-400 mt-1">
                            Registrar o vincular un empleado <strong>no</strong> crea usuarios ni otorga permisos automáticamente.
                        </p>
                        <InputError :message="form.errors.membership_id" />
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <Button type="button" label="Cancelar" text severity="secondary" @click="dialog = false" />
                    <Button type="submit" :label="editando ? 'Guardar cambios' : 'Registrar empleado'" icon="pi pi-check" :loading="form.processing" />
                </div>
            </form>
        </Dialog>

        <Dialog
            v-model:visible="estadoDialog"
            modal
            header="Desactivar empleado"
            class="w-full max-w-lg"
            :draggable="false"
        >
            <div v-if="empleadoEstado" class="space-y-4">
                <p class="text-sm text-odonto-deep dark:text-slate-200">
                    Vas a desactivar la ficha laboral de <strong>{{ empleadoEstado.display_name }}</strong>. No se eliminará su historial.
                </p>

                <fieldset
                    v-if="empleadoEstado.membership_id"
                    class="rounded-xl border border-amber-300 dark:border-amber-800 bg-amber-50/70 dark:bg-amber-950/30 p-3.5 space-y-3"
                >
                    <legend class="px-1 text-xs font-semibold uppercase tracking-wide text-amber-800 dark:text-amber-300">
                        Decisión requerida sobre acceso a esta clínica
                    </legend>
                    <p class="text-xs text-odonto-muted dark:text-slate-300">
                        Este empleado tiene una cuenta vinculada. Elegí qué hacer con su acceso <strong>únicamente en esta clínica</strong> (su cuenta global y otras clínicas no se ven afectadas). Desde Empleados solo se permite revocar acceso de personal administrativo (Recepción); profesionales, administradores y tu propia cuenta se gestionan desde Plataforma:
                    </p>
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <RadioButton v-model="decisionRevocar" input-id="emp-revoke-yes" name="emp-revoke" :value="true" />
                        <span class="text-sm text-odonto-deep dark:text-slate-100">
                            <strong>Revocar también su acceso al sistema</strong> (recomendado para bajas definitivas).
                        </span>
                    </label>
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <RadioButton v-model="decisionRevocar" input-id="emp-revoke-no" name="emp-revoke" :value="false" />
                        <span class="text-sm text-odonto-deep dark:text-slate-100">
                            Mantener su acceso activo en esta clínica (solo desactivar la ficha laboral).
                        </span>
                    </label>
                </fieldset>

                <div class="flex justify-end gap-2 pt-2">
                    <Button type="button" label="Cancelar" text severity="secondary" @click="estadoDialog = false" />
                    <Button
                        type="button"
                        label="Confirmar desactivación"
                        severity="danger"
                        icon="pi pi-ban"
                        :loading="procesandoEstado"
                        :disabled="Boolean(empleadoEstado.membership_id) && decisionRevocar === null"
                        @click="confirmarDesactivacion"
                    />
                </div>
            </div>
        </Dialog>
    </AuthenticatedLayout>
</template>

<script setup>
import { computed, ref } from "vue";
import { route } from "ziggy-js";
import { Head, Link, router, useForm, usePage } from "@inertiajs/vue3";
import { useConfirm } from "primevue/useconfirm";
import Button from "primevue/button";
import Checkbox from "primevue/checkbox";
import Column from "primevue/column";
import DataTable from "primevue/datatable";
import Dialog from "primevue/dialog";
import InputText from "primevue/inputtext";
import Menu from "primevue/menu";
import Message from "primevue/message";
import Tag from "primevue/tag";
import AppEmptyState from "@/Components/App/AppEmptyState.vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import ClinicStatusTag from "@/Components/App/ClinicStatusTag.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";
import { roleLabel } from "@/Composables/useClinic";
import { email as emailValido, nombrePersona, validarFormulario } from "@/Composables/useValidacion";

const props = defineProps({
    clinica: { type: Object, default: null },
    miembros: { type: Array, default: () => [] },
    invitaciones: { type: Array, default: () => [] },
    roles: { type: Array, default: () => [] },
    staffError: { type: String, default: null },
    error: { type: String, default: null },
});

const confirm = useConfirm();
const estado = useForm({ status: "" });
function cambiarEstado() {
    const activar = props.clinica.status !== "active";
    confirm.require({
        header: activar ? "Habilitar clínica" : "Deshabilitar clínica",
        message: activar ? "Se habilitará el acceso según las membresías vigentes. ¿Continuar?" : "Se bloquearán las operaciones clínicas, incluso en sesiones abiertas. Se conservarán los registros. ¿Continuar?",
        acceptLabel: "Confirmar", rejectLabel: "Cancelar",
        accept: () => {
            estado.status = activar ? "active" : "disabled";
            estado.post(route("plataforma.clinicas.estado", props.clinica.id), { preserveScroll: true });
        },
    });
}
// Catálogo de roles de Plataforma → Roles y permisos.
const nombreRol = (code) => props.roles.find((r) => r.code === code)?.name ?? roleLabel(code);
const INVITATION_STATUS = {
    pending: { label: "Pendiente", severity: "info" },
    accepted: { label: "Aceptada", severity: "success" },
    revoked: { label: "Revocada", severity: "secondary" },
    expired: { label: "Vencida", severity: "warn" },
};
const MEMBER_STATUS = {
    active: { label: "Activo", severity: "success" },
    suspended: { label: "Suspendido", severity: "warn" },
    revoked: { label: "Revocado", severity: "secondary" },
};
const staffErrors = computed(() => page.props.errors ?? {});

// --- Invitar --------------------------------------------------------------------
const showInvite = ref(false);
const invite = useForm({ email: "", nombre: "", apellido: "", role_codes: [] });
const openInvite = () => {
    invite.reset();
    invite.clearErrors();
    showInvite.value = true;
};
const submitInvite = () => {
    // Primera capa (UX). Nombre y apellido son opcionales aquí (obligatorios solo si la persona no tiene cuenta: lo decide la API).
    const ok = validarFormulario(invite, {
        email: () => emailValido(invite.email, { requerido: true }),
        nombre: () => nombrePersona(invite.nombre, { requerido: false }),
        apellido: () => nombrePersona(invite.apellido, { requerido: false }),
    });
    if (!invite.role_codes.length) {
        invite.setError("role_codes", "Elegí al menos un rol.");
        return;
    }
    if (!ok) return;
    invite.post(route("plataforma.clinicas.invitaciones.store", props.clinica.id), {
        errorBag: "invitar",
        preserveScroll: true,
        onSuccess: () => {
            showInvite.value = false;
            invite.reset();
        },
    });
};

const busy = ref(null);
const act = (name, params, key) => {
    busy.value = key;
    router.post(route(name, params), {}, {
        errorBag: "personal",
        preserveScroll: true,
        onFinish: () => (busy.value = null),
    });
};
const revokeMember = (m) =>
    confirm.require({
        header: "Revocar acceso",
        message: `${m.nombre || m.email} dejará de poder operar en esta clínica desde su próxima acción. No se borra su historial. ¿Continuar?`,
        icon: "pi pi-exclamation-triangle",
        rejectProps: { label: "Cancelar", severity: "secondary", text: true },
        acceptProps: { label: "Revocar acceso", severity: "danger" },
        accept: () => act("plataforma.clinicas.miembros.revocar", { clinica: props.clinica.id, miembro: m.membership_id }, `m${m.membership_id}`),
    });
// Multirrol: una cuenta puede tener varios roles en la misma clínica (unión de permisos).
const activeRoles = (m) => m.roles.filter((r) => r.status === "active");
const missingRoles = (m) => props.roles.filter((a) => !activeRoles(m).some((r) => r.code === a.code));
const roleBusy = ref(null);
const roleAct = (name, params, data, key) => {
    roleBusy.value = key;
    router.post(route(name, params), data, { errorBag: "personal", preserveScroll: true, preserveState: true, onFinish: () => (roleBusy.value = null) });
};
const addRole = (m, role) =>
    confirm.require({
        header: "Agregar rol",
        message: `${m.nombre || m.email} tendrá también el rol "${role.name}" en ${props.clinica.name}, con la misma cuenta. Sus permisos serán la suma de sus roles. ¿Continuar?`,
        rejectProps: { label: "Cancelar", severity: "secondary", text: true },
        acceptProps: { label: "Agregar rol" },
        accept: () => roleAct("plataforma.clinicas.miembros.roles.agregar", { clinica: props.clinica.id, miembro: m.membership_id }, { role_code: role.code }, `a${m.membership_id}-${role.code}`),
    });
const removeRole = (m, r) =>
    confirm.require({
        header: "Quitar rol",
        message: `${m.nombre || m.email} dejará de tener el rol "${r.name}". Sus otros roles se mantienen. ¿Continuar?`,
        icon: "pi pi-exclamation-triangle",
        rejectProps: { label: "Cancelar", severity: "secondary", text: true },
        acceptProps: { label: "Quitar rol", severity: "danger" },
        accept: () => roleAct("plataforma.clinicas.miembros.roles.quitar", { clinica: props.clinica.id, miembro: m.membership_id, rol: r.code }, {}, `q${m.membership_id}${r.code}`),
    });
const roleMenu = ref(null);
const roleMenuItems = ref([]);
const openRoleMenu = (event, m) => {
    roleMenuItems.value = missingRoles(m).map((role) => ({ label: role.name, command: () => addRole(m, role) }));
    roleMenu.value.toggle(event);
};
const revokeInvitation = (i) =>
    confirm.require({
        header: "Revocar invitación",
        message: `El enlace enviado a ${i.email} dejará de funcionar. ¿Continuar?`,
        rejectProps: { label: "Cancelar", severity: "secondary", text: true },
        acceptProps: { label: "Revocar", severity: "danger" },
        accept: () => act("plataforma.clinicas.invitaciones.revocar", { clinica: props.clinica.id, invitacion: i.id }, `r${i.id}`),
    });
const resendInvitation = (i) =>
    act("plataforma.clinicas.invitaciones.reenviar", { clinica: props.clinica.id, invitacion: i.id }, `s${i.id}`);

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success ?? null);

const formatDateTime = (iso) => {
    if (!iso) return "—";
    const d = new Date(iso);
    return Number.isNaN(d.getTime())
        ? "—"
        : d.toLocaleString("es-PY", { dateStyle: "long", timeStyle: "short" });
};
</script>

<template>
    <Head :title="clinica ? clinica.name : 'Clínica'" />

    <AuthenticatedLayout>
        <Menu ref="roleMenu" :model="roleMenuItems" popup />
        <div class="p-4 sm:p-8 max-w-5xl">
            <nav class="flex flex-wrap items-center gap-2 mb-4" aria-label="Navegación de la página">
                <AppHomeButton />
                <Link
                    :href="route('plataforma.clinicas.index')"
                    class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-odonto-muted hover:text-odonto-primary hover:bg-odonto-mint dark:text-slate-300 dark:hover:text-[#74C8C5] dark:hover:bg-[#137E81]/20 transition-colors"
                >
                    <i class="pi pi-arrow-left text-xs" aria-hidden="true"></i> Volver a clínicas
                </Link>
            </nav>

            <Message v-if="flashSuccess" severity="success" class="mb-4">{{ flashSuccess }}</Message>

            <section
                v-if="error || !clinica"
                class="odonto-card"
            >
                <AppErrorState :kind="error ?? 'not_found'" />
            </section>

            <template v-else>
                <AppPageHeader :title="clinica.name" subtitle="Detalle de la clínica" icon="pi pi-building">
                    <template #actions><ClinicStatusTag :status="clinica.status" />
                            <Button class="ml-3" size="small" outlined :severity="clinica.status === 'active' ? 'danger' : 'success'" :loading="estado.processing" :label="clinica.status === 'active' ? 'Deshabilitar' : 'Habilitar'" @click="cambiarEstado" />
                            <p v-if="estado.errors.estado" role="alert">{{ estado.errors.estado }}</p></template>
                </AppPageHeader>

                <section class="odonto-card p-6">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5">
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Nombre</dt>
                            <dd class="mt-1 text-slate-800 dark:text-slate-100 font-medium">{{ clinica.name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Código</dt>
                            <dd class="mt-1">
                                <code v-if="clinica.code" class="text-slate-700 dark:text-slate-200">{{ clinica.code }}</code>
                                <span v-else class="text-slate-400">Sin código</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Estado</dt>
                            <dd class="mt-1"><ClinicStatusTag :status="clinica.status" /></dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Identificador</dt>
                            <dd class="mt-1 text-slate-700 dark:text-slate-200">#{{ clinica.id }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Alta</dt>
                            <dd class="mt-1 text-slate-700 dark:text-slate-200">{{ formatDateTime(clinica.created_at) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Última modificación</dt>
                            <dd class="mt-1 text-slate-700 dark:text-slate-200">{{ formatDateTime(clinica.updated_at) }}</dd>
                        </div>
                    </dl>
                </section>

                <Message v-if="staffErrors.general" severity="error" class="mt-6">{{ staffErrors.general }}</Message>
                <Message v-if="staffError" severity="warn" class="mt-6" :closable="false">
                    No se pudo cargar el personal de la clínica ({{ staffError === "forbidden" ? "sin permiso" : "servicio no disponible" }}).
                </Message>

                <!-- Personal -->
                <section class="mt-6 odonto-card overflow-hidden">
                    <header class="flex flex-wrap items-center justify-between gap-3 p-4 border-b border-[var(--odonto-border)] bg-odonto-bg/40 dark:bg-[#12222F]">
                        <div>
                            <h2 class="font-semibold text-slate-800 dark:text-slate-100">Personal</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Cuentas con acceso a esta clínica y sus roles.</p>
                        </div>
                        <Button label="Invitar" icon="pi pi-user-plus" :disabled="clinica.status !== 'active'" @click="openInvite" />
                    </header>
                    <DataTable :value="miembros" data-key="membership_id" responsive-layout="stack" breakpoint="640px">
                        <template #empty>
                            <AppEmptyState icon="pi pi-users" title="Todavía no hay personal" message="Invitá a la primera persona que administrará la clínica." />
                        </template>
                        <Column header="Persona">
                            <template #body="{ data }">
                                <p class="font-medium text-slate-800 dark:text-slate-100">{{ data.nombre || "—" }}</p>
                                <p class="text-xs text-slate-500">{{ data.email }}</p>
                            </template>
                        </Column>
                        <Column header="Roles">
                            <template #body="{ data }">
                                <span class="flex flex-wrap items-center gap-1">
                                    <span v-for="r in activeRoles(data)" :key="r.code" class="inline-flex items-center gap-0.5">
                                        <Tag :value="r.name" severity="info" />
                                        <Button v-if="data.status === 'active' && activeRoles(data).length > 1" icon="pi pi-times" text rounded size="small" severity="secondary"
                                            class="!w-6 !h-6" :aria-label="`Quitar rol ${r.name}`" v-tooltip.top="'Quitar este rol'"
                                            :loading="roleBusy === `q${data.membership_id}${r.code}`" @click="removeRole(data, r)" />
                                    </span>
                                    <template v-if="data.status === 'active'">
                                        <Button v-if="missingRoles(data).length" label="Agregar rol" icon="pi pi-plus" text size="small" aria-haspopup="true"
                                            :aria-label="`Agregar rol a ${data.nombre || data.email}`"
                                            :loading="roleBusy?.startsWith(`a${data.membership_id}-`) ?? false" @click="openRoleMenu($event, data)" />
                                    </template>
                                </span>
                            </template>
                        </Column>
                        <Column header="Estado">
                            <template #body="{ data }">
                                <Tag :value="MEMBER_STATUS[data.status]?.label ?? data.status" :severity="MEMBER_STATUS[data.status]?.severity ?? 'secondary'" />
                            </template>
                        </Column>
                        <Column header="" style="width: 9rem">
                            <template #body="{ data }">
                                <Button v-if="data.status !== 'revoked'" label="Revocar acceso" size="small" severity="danger" text
                                    :loading="busy === `m${data.membership_id}`" @click="revokeMember(data)" />
                            </template>
                        </Column>
                    </DataTable>
                </section>

                <!-- Invitaciones -->
                <section class="mt-6 odonto-card overflow-hidden">
                    <header class="p-4 border-b border-[var(--odonto-border)] bg-odonto-bg/40 dark:bg-[#12222F]">
                        <h2 class="font-semibold text-slate-800 dark:text-slate-100">Invitaciones</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Vencen a las 48 horas. Se pueden reenviar hasta 5 veces.</p>
                    </header>
                    <DataTable :value="invitaciones" data-key="id" responsive-layout="stack" breakpoint="640px">
                        <template #empty>
                            <AppEmptyState icon="pi pi-envelope" title="Sin invitaciones" />
                        </template>
                        <Column field="email" header="Correo" />
                        <Column header="Roles">
                            <template #body="{ data }">{{ data.roles.map(nombreRol).join(", ") }}</template>
                        </Column>
                        <Column header="Estado">
                            <template #body="{ data }">
                                <Tag :value="INVITATION_STATUS[data.status]?.label ?? data.status" :severity="INVITATION_STATUS[data.status]?.severity ?? 'secondary'" />
                            </template>
                        </Column>
                        <Column header="Vence">
                            <template #body="{ data }">{{ formatDateTime(data.expires_at) }}</template>
                        </Column>
                        <Column header="" style="width: 12rem">
                            <template #body="{ data }">
                                <span v-if="data.status === 'pending' || data.status === 'expired'" class="flex gap-1">
                                    <Button label="Reenviar" size="small" text :loading="busy === `s${data.id}`" @click="resendInvitation(data)" />
                                    <Button label="Revocar" size="small" severity="danger" text :loading="busy === `r${data.id}`" @click="revokeInvitation(data)" />
                                </span>
                            </template>
                        </Column>
                    </DataTable>
                </section>

                <!-- Separación plataforma / datos de la clínica (los módulos clínicos ya existen). -->
                <section class="mt-6 rounded-xl border border-dashed border-slate-200 dark:border-[#30363D] p-5">
                    <h2 class="text-sm font-semibold text-slate-600 dark:text-slate-300">Datos de la clínica</h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Pacientes, agenda, fichas clínicas, odontograma y tratamientos los gestiona el personal de la clínica según sus roles. La administración de plataforma no accede a esos datos.</p>
                </section>

                <Dialog v-model:visible="showInvite" modal header="Invitar a la clínica" :style="{ width: '32rem' }" :breakpoints="{ '640px': '95vw' }">
                    <form class="space-y-4" novalidate @submit.prevent="submitInvite">
                        <Message v-if="invite.errors.general" severity="error" :closable="false">{{ invite.errors.general }}</Message>
                        <div>
                            <label for="inv-email" class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Correo <span class="text-red-500" aria-hidden="true">*</span></label>
                            <InputText id="inv-email" v-model="invite.email" type="email" class="w-full" autofocus :invalid="!!invite.errors.email" aria-describedby="inv-email-error" @input="invite.clearErrors('email')" />
                            <p v-if="invite.errors.email" id="inv-email-error" class="text-red-500 text-xs mt-1" role="alert">{{ invite.errors.email }}</p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="inv-nombre" class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Nombre</label>
                                <InputText id="inv-nombre" v-model="invite.nombre" class="w-full" maxlength="100" :invalid="!!invite.errors.nombre" aria-describedby="inv-nombre-error" @input="invite.clearErrors('nombre')" />
                                <p v-if="invite.errors.nombre" id="inv-nombre-error" class="text-red-500 text-xs mt-1" role="alert">{{ invite.errors.nombre }}</p>
                            </div>
                            <div>
                                <label for="inv-apellido" class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Apellido</label>
                                <InputText id="inv-apellido" v-model="invite.apellido" class="w-full" maxlength="100" :invalid="!!invite.errors.apellido" aria-describedby="inv-apellido-error" @input="invite.clearErrors('apellido')" />
                                <p v-if="invite.errors.apellido" id="inv-apellido-error" class="text-red-500 text-xs mt-1" role="alert">{{ invite.errors.apellido }}</p>
                            </div>
                            <p class="sm:col-span-2 text-xs text-slate-500 -mt-1">Obligatorios solo si la persona todavía no tiene cuenta.</p>
                        </div>
                        <fieldset>
                            <legend class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-2">Roles</legend>
                            <label v-for="r in roles" :key="r.code" class="flex items-center gap-2 mb-2 cursor-pointer">
                                <Checkbox v-model="invite.role_codes" :input-id="`rol-${r.code}`" :value="r.code" />
                                <span class="text-sm text-slate-700 dark:text-slate-200">{{ r.name }}</span>
                            </label>
                            <p v-if="invite.errors.role_codes" class="text-red-500 text-xs" role="alert">{{ invite.errors.role_codes }}</p>
                        </fieldset>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                            <AppHomeButton />
                            <span class="flex gap-2">
                                <Button type="button" label="Cancelar" severity="secondary" text @click="showInvite = false" />
                                <Button type="submit" label="Enviar invitación" icon="pi pi-send" :loading="invite.processing" :disabled="!invite.email || !invite.role_codes.length" />
                            </span>
                        </div>
                    </form>
                </Dialog>
            </template>
        </div>
    </AuthenticatedLayout>
</template>

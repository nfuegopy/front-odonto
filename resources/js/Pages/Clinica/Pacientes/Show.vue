<script setup>
import { computed, ref } from "vue";
import { route } from "ziggy-js";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import Button from "primevue/button";
import Message from "primevue/message";
import Tag from "primevue/tag";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";
import PacienteFormDialog from "@/Components/Clinica/PacienteFormDialog.vue";
import { APPOINTMENT_STATUS, documentoLabel, edad, relacionLabel, useClinic } from "@/Composables/useClinic";

// V2 — Ficha administrativa del paciente (sin datos clínicos) y sus próximos turnos.
const props = defineProps({
    paciente: { type: Object, default: null },
    turnos: { type: Array, default: null }, // null = no se pudo cargar
    verAgenda: { type: Boolean, default: false },
    puedeCrear: { type: Boolean, default: false },
    puedeEditar: { type: Boolean, default: false },
    puedeCambiarEstado: { type: Boolean, default: false },
    error: { type: String, default: null },
});

const page = usePage();
const { can } = useClinic();
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const accionError = computed(() => page.props.errors?.general ?? null);
const dialog = ref(false);
const p = computed(() => props.paciente?.persona ?? {});
const cambiarEstado = () =>
    router.post(route("clinica.pacientes.estado", props.paciente.id), { status: props.paciente.status === "active" ? "inactive" : "active" }, { preserveScroll: true, preserveState: true });

const datos = computed(() => [
    { label: "Documento", value: p.value.documento_numero ? `${documentoLabel(p.value.documento_tipo)} ${p.value.documento_numero}` : null },
    { label: "Fecha de nacimiento", value: p.value.fecha_nacimiento ? `${p.value.fecha_nacimiento.split("-").reverse().join("/")} (${edad(p.value.fecha_nacimiento)} años)` : null },
    { label: "Teléfono", value: p.value.telefono },
    { label: "Correo de contacto", value: p.value.email },
    { label: "Dirección", value: p.value.direccion },
    { label: "Ciudad", value: p.value.ciudad },
]);
</script>

<template>
    <Head :title="paciente ? `${p.nombre} ${p.apellido}` : 'Paciente'" />

    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-5xl">
            <div class="mb-3">
                <Link :href="route('clinica.pacientes.index')" class="text-sm text-teal-600 dark:text-teal-400 hover:underline"><i class="pi pi-arrow-left text-xs mr-1" aria-hidden="true"></i>Pacientes</Link>
            </div>

            <AppErrorState v-if="error" :kind="error" class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633]"
                :message="error === 'not_found' ? 'El paciente no existe en esta clínica.' : (error === 'forbidden' ? 'Tu rol en esta clínica no permite ver pacientes.' : '')" />

            <template v-else-if="paciente">
                <AppPageHeader :title="`${p.nombre} ${p.apellido}`" :subtitle="`Ficha N.º ${paciente.numero_ficha}`" icon="pi pi-user">
                    <template #actions>
                        <AppHomeButton />
                        <Link v-if="can('clinic.records.read')" :href="route('clinica.pacientes.ficha', paciente.id)"
                            class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium bg-teal-600 text-white hover:bg-teal-700">
                            <i class="pi pi-file-edit text-sm" aria-hidden="true"></i>Ficha clínica
                        </Link>
                        <Button v-if="puedeEditar" label="Editar" icon="pi pi-pencil" outlined @click="dialog = true" />
                        <Button v-if="puedeCambiarEstado" :label="paciente.status === 'active' ? 'Desactivar' : 'Activar'"
                            :icon="paciente.status === 'active' ? 'pi pi-ban' : 'pi pi-check-circle'" :severity="paciente.status === 'active' ? 'secondary' : 'success'" outlined @click="cambiarEstado" />
                    </template>
                </AppPageHeader>

                <Message v-if="flashSuccess" severity="success" class="mb-4">{{ flashSuccess }}</Message>
                <Message v-if="accionError && !dialog" severity="error" class="mb-4">{{ accionError }}</Message>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                    <section class="lg:col-span-2 bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] p-5">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-sm font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wide">Datos personales</h2>
                            <Tag :value="paciente.status === 'active' ? 'Activo' : 'Inactivo'" :severity="paciente.status === 'active' ? 'success' : 'secondary'" />
                        </div>
                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3">
                            <div v-for="d in datos" :key="d.label">
                                <dt class="text-xs text-slate-400">{{ d.label }}</dt>
                                <dd class="text-sm text-slate-700 dark:text-slate-200">{{ d.value || "—" }}</dd>
                            </div>
                        </dl>
                        <div class="mt-5 pt-4 border-t border-slate-100 dark:border-[#1E2633]">
                            <h3 class="text-xs text-slate-400 mb-1">Responsable legal</h3>
                            <p v-if="paciente.responsable" class="text-sm text-slate-700 dark:text-slate-200">
                                {{ paciente.responsable.persona.nombre }} {{ paciente.responsable.persona.apellido }} · {{ relacionLabel(paciente.responsable.relacion) }}
                                <span v-if="paciente.responsable.persona.telefono" class="text-slate-400"> · {{ paciente.responsable.persona.telefono }}</span>
                            </p>
                            <p v-else class="text-sm text-slate-400">Sin responsable registrado.</p>
                        </div>
                        <p class="mt-4 text-xs text-slate-400">Ficha administrativa. Los antecedentes y las consultas están en la Ficha clínica (solo profesionales con permiso clínico).</p>
                    </section>

                    <section v-if="verAgenda" class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] p-5">
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-sm font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wide">Próximos turnos</h2>
                            <Link :href="route('clinica.agenda.index')" class="text-xs text-teal-600 dark:text-teal-400 hover:underline">Agenda</Link>
                        </div>
                        <p v-if="turnos === null" class="text-sm text-slate-400">No se pudieron cargar los turnos.</p>
                        <p v-else-if="!turnos.length" class="text-sm text-slate-400">Sin turnos en las próximas 6 semanas.</p>
                        <ul v-else class="space-y-2">
                            <li v-for="t in turnos" :key="t.id" class="rounded-lg border border-slate-100 dark:border-[#263041] p-2.5 text-sm">
                                <div class="flex items-center justify-between gap-2">
                                    <Link :href="route('clinica.agenda.index', { fecha: t.fecha })" class="font-medium text-slate-700 dark:text-slate-200 hover:text-teal-600">
                                        {{ t.fecha.split("-").reverse().join("/") }} · {{ t.hora_inicio }}
                                    </Link>
                                    <Tag :value="APPOINTMENT_STATUS[t.status]?.label" :severity="APPOINTMENT_STATUS[t.status]?.severity" class="!text-[10px]" />
                                </div>
                                <p class="text-xs text-slate-400">{{ t.profesional?.nombre }}<span v-if="t.motivo"> · {{ t.motivo }}</span></p>
                            </li>
                        </ul>
                    </section>
                </div>
            </template>
        </div>

        <PacienteFormDialog v-if="paciente" v-model:visible="dialog" :paciente="paciente" />
    </AuthenticatedLayout>
</template>

<script setup>
import { computed, ref, watch } from "vue";
import { route } from "ziggy-js";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { useConfirm } from "primevue/useconfirm";
import Button from "primevue/button";
import Column from "primevue/column";
import DataTable from "primevue/datatable";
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
import PacienteFormDialog from "@/Components/Clinica/PacienteFormDialog.vue";
import { edad, useClinic } from "@/Composables/useClinic";

// V2 — Pacientes de la clínica elegida. Sin cuenta de acceso. Los botones dependen de
// los permisos que confirmó la API; la API vuelve a validar cada operación.
const props = defineProps({
    pacientes: { type: Array, default: () => [] },
    meta: { type: Object, default: () => ({ total: 0, page: 1, limit: 20, totalPages: 0 }) },
    filters: { type: Object, default: () => ({ q: null, status: null, page: 1 }) },
    puedeCrear: { type: Boolean, default: false },
    puedeEditar: { type: Boolean, default: false },
    puedeCambiarEstado: { type: Boolean, default: false },
    error: { type: String, default: null },
});

const page = usePage();
const confirm = useConfirm();
const { current } = useClinic();
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const accionError = computed(() => page.props.errors?.general ?? null);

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

const dialog = ref(false);
const editando = ref(null);
const abrirAlta = () => { editando.value = null; dialog.value = true; };
const abrirEdicion = (p) => { editando.value = p; dialog.value = true; };
const cambiarEstado = (p) => {
    const ejecutar = () =>
        router.post(
            route("clinica.pacientes.estado", p.id),
            { status: p.status === "active" ? "inactive" : "active" },
            { preserveScroll: true, preserveState: true }
        );
    if (p.status === "inactive") {
        ejecutar();
        return;
    }
    confirm.require({
        header: "Desactivar paciente",
        message: `¿Confirmás desactivar a ${p.persona.nombre} ${p.persona.apellido}? No se eliminará su historia clínica.`,
        icon: "pi pi-exclamation-triangle",
        rejectProps: { label: "Cancelar", severity: "secondary", text: true },
        acceptProps: { label: "Desactivar", severity: "danger" },
        accept: ejecutar,
    });
};

const STATUS_OPTIONS = [
    { label: "Activos", value: "active" },
    { label: "Inactivos", value: "inactive" },
];
</script>

<template>
    <Head title="Pacientes" />

    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-6xl">
            <AppPageHeader title="Pacientes" :subtitle="current ? current.name : ''" icon="pi pi-user">
                <template #actions>
                    <AppHomeButton />
                    <Button v-if="puedeCrear && !error" label="Nuevo paciente" icon="pi pi-plus" @click="abrirAlta" />
                </template>
            </AppPageHeader>

            <Message v-if="flashSuccess" severity="success" class="mb-4">{{ flashSuccess }}</Message>
            <Message v-if="accionError && !dialog" severity="error" class="mb-4">{{ accionError }}</Message>

            <div class="odonto-card overflow-hidden">
                <AppErrorState v-if="error" :kind="error" :message="error === 'forbidden' ? 'Tu rol en esta clínica no permite ver pacientes.' : ''" />
                <template v-else>
                    <div class="p-4 flex flex-col sm:flex-row gap-3 border-b border-[var(--odonto-border)] bg-odonto-bg/40 dark:bg-[#12222F]">
                        <span class="relative flex-1">
                            <i class="pi pi-search absolute left-3 top-1/2 -translate-y-1/2 text-odonto-muted" aria-hidden="true"></i>
                            <InputText v-model="q" class="w-full !pl-9" placeholder="Buscar por nombre, documento o N.º de ficha" aria-label="Buscar pacientes" />
                        </span>
                        <Select v-model="status" :options="STATUS_OPTIONS" option-label="label" option-value="value" class="sm:w-44" placeholder="Todos los estados" show-clear aria-label="Estado" />
                    </div>

                    <AppEmptyState v-if="!pacientes.length && !loading" icon="pi pi-user"
                        :title="filters.q || filters.status ? 'Sin resultados' : 'Todavía no hay pacientes'"
                        :message="filters.q || filters.status ? 'Probá con otro nombre o documento.' : (puedeCrear ? 'Registrá el primer paciente de la clínica.' : 'Todavía no se registraron pacientes en esta clínica.')">
                        <Button v-if="puedeCrear && !filters.q" label="Registrar paciente" icon="pi pi-plus" @click="abrirAlta" />
                    </AppEmptyState>

                    <DataTable v-else :value="pacientes" data-key="id" :loading="loading" size="small" row-hover scrollable>
                        <Column header="Ficha" style="width: 5.5rem">
                            <template #body="{ data }"><span class="tabular-nums font-semibold text-sm text-odonto-primary dark:text-[#74C8C5]">#{{ data.numero_ficha }}</span></template>
                        </Column>
                        <Column header="Paciente">
                            <template #body="{ data }">
                                <Link :href="route('clinica.pacientes.show', data.id)" class="font-semibold text-odonto-deep dark:text-slate-100 hover:text-odonto-primary dark:hover:text-[#74C8C5]">
                                    {{ data.persona.apellido }}, {{ data.persona.nombre }}
                                </Link>
                                <p class="text-xs text-odonto-muted dark:text-slate-400 tabular-nums">
                                    <span v-if="data.persona.documento_numero">{{ data.persona.documento_tipo?.toUpperCase() }} {{ data.persona.documento_numero }}</span>
                                    <span v-if="edad(data.persona.fecha_nacimiento) !== null"> · {{ edad(data.persona.fecha_nacimiento) }} años</span>
                                </p>
                            </template>
                        </Column>
                        <Column header="Contacto" class="hidden md:table-cell" header-class="hidden md:table-cell">
                            <template #body="{ data }"><span class="text-sm text-odonto-muted dark:text-slate-300 tabular-nums">{{ data.persona.telefono || data.persona.email || "—" }}</span></template>
                        </Column>
                        <Column header="Estado" style="width: 7rem">
                            <template #body="{ data }"><Tag :value="data.status === 'active' ? 'Activo' : 'Inactivo'" :severity="data.status === 'active' ? 'success' : 'secondary'" /></template>
                        </Column>
                        <Column header="" style="width: 7rem">
                            <template #body="{ data }">
                                <div class="flex justify-end">
                                    <Button v-if="puedeEditar" icon="pi pi-pencil" text rounded :aria-label="`Editar ${data.persona.nombre}`" v-tooltip.top="'Editar'" @click="abrirEdicion(data)" />
                                    <Button v-if="puedeCambiarEstado" :icon="data.status === 'active' ? 'pi pi-ban' : 'pi pi-check-circle'" text rounded
                                        :severity="data.status === 'active' ? 'secondary' : 'success'"
                                        :aria-label="data.status === 'active' ? `Desactivar ${data.persona.nombre}` : `Activar ${data.persona.nombre}`"
                                        v-tooltip.top="data.status === 'active' ? 'Desactivar' : 'Activar'" @click="cambiarEstado(data)" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                    <Paginator v-if="meta.totalPages > 1" :rows="meta.limit" :total-records="meta.total" :first="(meta.page - 1) * meta.limit" @page="(e) => reload(e.page + 1)" />
                </template>
            </div>
        </div>

        <PacienteFormDialog v-model:visible="dialog" :paciente="editando" />
    </AuthenticatedLayout>
</template>

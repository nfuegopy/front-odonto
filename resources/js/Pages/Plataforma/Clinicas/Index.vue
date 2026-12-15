<script setup>
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { route } from "ziggy-js";
import { Head, Link, router, useForm, usePage } from "@inertiajs/vue3";
import Button from "primevue/button";
import Column from "primevue/column";
import DataTable from "primevue/datatable";
import Dialog from "primevue/dialog";
import InputText from "primevue/inputtext";
import Message from "primevue/message";
import Paginator from "primevue/paginator";
import Select from "primevue/select";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppEmptyState from "@/Components/App/AppEmptyState.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import ClinicStatusTag from "@/Components/App/ClinicStatusTag.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";

const props = defineProps({
    clinicas: { type: Array, default: () => [] },
    meta: { type: Object, default: () => ({ total: 0, page: 1, limit: 10, totalPages: 0 }) },
    filters: { type: Object, default: () => ({ page: 1, search: null, status: null }) },
    error: { type: String, default: null },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success ?? null);

const STATUS_OPTIONS = [
    { label: "Todos los estados", value: null },
    { label: "Activa", value: "active" },
    { label: "Suspendida", value: "suspended" },
    { label: "Deshabilitada", value: "disabled" },
];

// --- Filtros y paginación del lado del servidor -------------------------------
const search = ref(props.filters.search ?? "");
const status = ref(props.filters.status ?? null);
const loading = ref(false);

const reload = (pageNumber = 1) => {
    router.get(
        route("plataforma.clinicas.index"),
        {
            page: pageNumber > 1 ? pageNumber : undefined,
            search: search.value?.trim() || undefined,
            status: status.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => (loading.value = true),
            onFinish: () => (loading.value = false),
        },
    );
};

let timer = null;
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(() => reload(1), 350);
});
watch(status, () => reload(1));
onBeforeUnmount(() => clearTimeout(timer));

const hasFilters = computed(() => !!(props.filters.search || props.filters.status));
const clearFilters = () => {
    search.value = "";
    status.value = null;
};

const onPage = (event) => reload(event.page + 1);

const formatDate = (iso) => {
    if (!iso) return "—";
    const d = new Date(iso);
    return Number.isNaN(d.getTime())
        ? "—"
        : d.toLocaleDateString("es-PY", { day: "2-digit", month: "short", year: "numeric" });
};

// --- Alta -----------------------------------------------------------------------
const showCreate = ref(false);
const form = useForm({ name: "", code: "", status: "suspended", area_codes: ["dentistry"] });
const CREATE_STATUS = [
    { label: "Activa", value: "active" },
    { label: "Suspendida", value: "suspended" },
];

const openCreate = () => {
    form.reset();
    form.clearErrors();
    showCreate.value = true;
};

const submitCreate = () => {
    form.post(route("plataforma.clinicas.store"), {
        preserveScroll: true,
        onSuccess: () => {
            showCreate.value = false;
            form.reset();
        },
    });
};
</script>

<template>
    <Head title="Clínicas" />

    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-6xl">
            <AppPageHeader
                title="Clínicas"
                subtitle="Plataforma · alta y consulta de clínicas"
                icon="pi pi-building"
            >
                <template #actions>
                    <AppHomeButton />
                    <Button
                        v-if="!error"
                        label="Nueva clínica"
                        icon="pi pi-plus"
                        @click="openCreate"
                    />
                </template>
            </AppPageHeader>

            <Message v-if="flashSuccess" severity="success" class="mb-4">{{ flashSuccess }}</Message>

            <section
                class="odonto-card overflow-hidden"
            >
                <AppErrorState v-if="error" :kind="error">
                    <Button
                        v-if="error === 'unavailable'"
                        label="Reintentar"
                        icon="pi pi-refresh"
                        severity="secondary"
                        @click="reload(filters.page)"
                    />
                </AppErrorState>

                <template v-else>
                    <!-- Filtros -->
                    <div class="flex flex-col sm:flex-row gap-3 p-4 border-b border-[var(--odonto-border)] bg-odonto-bg/40 dark:bg-[#12222F]">
                        <span class="relative flex-1">
                            <label for="buscar-clinica" class="sr-only">Buscar por nombre o código</label>
                            <i class="pi pi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                            <InputText
                                id="buscar-clinica"
                                v-model="search"
                                placeholder="Buscar por nombre o código"
                                class="w-full pl-9"
                                maxlength="100"
                            />
                        </span>
                        <label for="filtro-estado" class="sr-only">Estado</label>
                        <Select
                            v-model="status"
                            input-id="filtro-estado"
                            :options="STATUS_OPTIONS"
                            option-label="label"
                            option-value="value"
                            class="sm:w-56"
                        />
                    </div>

                    <DataTable
                        :value="clinicas"
                        :loading="loading"
                        data-key="id"
                        striped-rows
                        responsive-layout="stack"
                        breakpoint="640px"
                    >
                        <template #empty>
                            <AppEmptyState
                                v-if="hasFilters"
                                icon="pi pi-filter-slash"
                                title="Sin resultados"
                                message="Ninguna clínica coincide con los filtros."
                            >
                                <Button label="Limpiar filtros" severity="secondary" text @click="clearFilters" />
                            </AppEmptyState>
                            <AppEmptyState
                                v-else
                                icon="pi pi-building"
                                title="Todavía no hay clínicas"
                                message="Creá la primera clínica para empezar a incorporar personal."
                            >
                                <Button label="Nueva clínica" icon="pi pi-plus" @click="openCreate" />
                            </AppEmptyState>
                        </template>

                        <Column field="name" header="Nombre">
                            <template #body="{ data }">
                                <Link
                                    :href="route('plataforma.clinicas.show', data.id)"
                                    class="font-semibold text-odonto-deep dark:text-slate-100 hover:text-odonto-primary dark:hover:text-[#74C8C5]"
                                >
                                    {{ data.name }}
                                </Link>
                            </template>
                        </Column>
                        <Column field="code" header="Código">
                            <template #body="{ data }">
                                <code v-if="data.code" class="text-sm text-slate-600 dark:text-slate-300">{{ data.code }}</code>
                                <span v-else class="text-slate-400">—</span>
                            </template>
                        </Column>
                        <Column field="status" header="Estado">
                            <template #body="{ data }"><ClinicStatusTag :status="data.status" /></template>
                        </Column>
                        <Column field="created_at" header="Alta">
                            <template #body="{ data }">{{ formatDate(data.created_at) }}</template>
                        </Column>
                        <Column header="" style="width: 4rem">
                            <template #body="{ data }">
                                <Link
                                    :href="route('plataforma.clinicas.show', data.id)"
                                    class="p-2 rounded-lg text-odonto-muted hover:text-odonto-primary hover:bg-odonto-mint dark:hover:bg-[#137E81]/20 inline-flex transition-colors"
                                    :aria-label="`Ver ${data.name}`"
                                >
                                    <i class="pi pi-arrow-right" aria-hidden="true"></i>
                                </Link>
                            </template>
                        </Column>
                    </DataTable>

                    <Paginator
                        v-if="meta.total > meta.limit"
                        :rows="meta.limit"
                        :total-records="meta.total"
                        :first="(meta.page - 1) * meta.limit"
                        template="PrevPageLink PageLinks NextPageLink"
                        class="border-t border-[var(--odonto-border)]"
                        @page="onPage"
                    />
                    <p class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400" aria-live="polite">
                        {{ meta.total }} {{ meta.total === 1 ? "clínica" : "clínicas" }}
                    </p>
                </template>
            </section>
        </div>

        <!-- Alta de clínica -->
        <Dialog
            v-model:visible="showCreate"
            modal
            header="Nueva clínica"
            :style="{ width: '32rem' }"
            :breakpoints="{ '640px': '95vw' }"
        >
            <form class="space-y-4" novalidate @submit.prevent="submitCreate">
                <Message v-if="form.errors.general" severity="error" :closable="false">
                    {{ form.errors.general }}
                </Message>

                <div>
                    <label for="clinica-nombre" class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">
                        Nombre <span class="text-red-500" aria-hidden="true">*</span>
                    </label>
                    <InputText
                        id="clinica-nombre"
                        v-model="form.name"
                        class="w-full"
                        maxlength="150"
                        autofocus
                        :invalid="!!form.errors.name"
                        aria-describedby="clinica-nombre-error"
                    />
                    <p v-if="form.errors.name" id="clinica-nombre-error" class="text-red-500 text-xs mt-1" role="alert">
                        {{ form.errors.name }}
                    </p>
                </div>

                <div>
                    <label for="clinica-codigo" class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">
                        Código <span class="text-slate-400 font-normal">(opcional)</span>
                    </label>
                    <InputText
                        id="clinica-codigo"
                        v-model="form.code"
                        class="w-full"
                        maxlength="64"
                        placeholder="ej.: centro-asuncion"
                        :invalid="!!form.errors.code"
                        aria-describedby="clinica-codigo-help clinica-codigo-error"
                    />
                    <p id="clinica-codigo-help" class="text-slate-500 text-xs mt-1">
                        Único. Se guarda en minúsculas. Letras, números, guion y guion bajo.
                    </p>
                    <p v-if="form.errors.code" id="clinica-codigo-error" class="text-red-500 text-xs mt-1" role="alert">
                        {{ form.errors.code }}
                    </p>
                </div>

                <fieldset class="space-y-2">
                    <legend class="font-medium text-sm">Áreas habilitadas</legend>
                    <label v-for="(label, code) in { dentistry: 'Odontología', general_medicine: 'Medicina general', cranial_assessment: 'Evaluación craneal y plagiocefalia' }" :key="code" class="flex items-center gap-2 text-sm">
                        <input type="checkbox" v-model="form.area_codes" :value="code" /> {{ label }}
                    </label>
                    <small>Solo odontología dispone de módulo clínico propio.</small>
                    <p role="alert" v-if="form.errors.area_codes" class="text-red-600">Seleccione al menos un área.</p>
                </fieldset>
                <div>
                    <label for="clinica-estado" class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">
                        Estado inicial
                    </label>
                    <Select
                        v-model="form.status"
                        input-id="clinica-estado"
                        :options="CREATE_STATUS"
                        option-label="label"
                        option-value="value"
                        class="w-full"
                        :invalid="!!form.errors.status"
                    />
                    <p v-if="form.errors.status" class="text-red-500 text-xs mt-1" role="alert">{{ form.errors.status }}</p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                    <AppHomeButton />
                    <span class="flex gap-2">
                    <Button type="button" label="Cancelar" severity="secondary" text @click="showCreate = false" />
                    <Button type="submit" label="Crear clínica" icon="pi pi-check" :loading="form.processing" />
                    </span>
                </div>
            </form>
        </Dialog>
    </AuthenticatedLayout>
</template>

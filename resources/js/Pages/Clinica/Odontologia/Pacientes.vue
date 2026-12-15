<script setup>
import { computed, ref, watch } from "vue";
import { route } from "ziggy-js";
import { Head, Link, router } from "@inertiajs/vue3";
import InputText from "primevue/inputtext";
import Paginator from "primevue/paginator";
import Tag from "primevue/tag";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppEmptyState from "@/Components/App/AppEmptyState.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";

// Entrada de menú de Odontograma y de Periodontograma: elegir el paciente.
const props = defineProps({
    modulo: { type: String, required: true }, // odontograma | periodontograma
    pacientes: { type: Array, default: () => [] },
    meta: { type: Object, required: true },
    filters: { type: Object, required: true },
    error: { type: String, default: null },
});
const M = computed(() => ({
    odontograma: { titulo: "Odontograma", icono: "pi pi-th-large", destino: "clinica.pacientes.odontograma" },
    periodontograma: { titulo: "Periodontograma", icono: "pi pi-chart-bar", destino: "clinica.periodontograma.historial" },
})[props.modulo]);

const q = ref(props.filters.q ?? "");
const recargar = (p = 1) =>
    router.get(route(`clinica.${props.modulo}`), { q: q.value.trim() || undefined, page: p > 1 ? p : undefined }, { preserveState: true, preserveScroll: true, replace: true });
let timer = null;
watch(q, () => {
    clearTimeout(timer);
    timer = setTimeout(() => recargar(), 350);
});
</script>

<template>
    <Head :title="M.titulo" />
    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-4xl">
            <AppPageHeader :title="M.titulo" subtitle="Elegí el paciente" :icon="M.icono"><template #actions><AppHomeButton /></template></AppPageHeader>
            <div class="odonto-card overflow-hidden">
                <AppErrorState v-if="error" :kind="error" :message="error === 'forbidden' ? `Tu rol o esta clínica no tienen habilitado el ${modulo}.` : ''" />
                <template v-else>
                    <div class="relative p-4 border-b border-[var(--odonto-border)]">
                        <i class="pi pi-search absolute left-7 top-1/2 -translate-y-1/2 text-odonto-muted" aria-hidden="true"></i>
                        <InputText v-model="q" class="w-full !pl-9" placeholder="Buscar por nombre, documento o N.º de ficha" aria-label="Buscar pacientes" />
                    </div>
                    <AppEmptyState v-if="!pacientes.length" icon="pi pi-user" :title="filters.q ? 'Sin resultados' : 'Todavía no hay pacientes'" :message="filters.q ? 'Probá con otro nombre o documento.' : 'Primero hay que registrar al paciente.'" />
                    <ul v-else>
                        <li v-for="p in pacientes" :key="p.id" class="border-t first:border-t-0 border-[var(--odonto-border)]">
                            <Link :href="route(M.destino, p.id)" class="flex min-h-[3.5rem] items-center gap-3 px-4 py-2 hover:bg-odonto-bg dark:hover:bg-[#1B3142] outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-odonto-primary">
                                <span class="w-12 text-sm font-semibold tabular-nums text-odonto-primary dark:text-[#74C8C5]">#{{ p.numero_ficha }}</span>
                                <span class="min-w-0 flex-1"><span class="block truncate font-semibold text-odonto-deep dark:text-slate-100">{{ p.apellido }}, {{ p.nombre }}</span><span v-if="p.documento" class="text-xs text-odonto-muted dark:text-slate-400 tabular-nums">{{ p.documento }}</span></span>
                                <Tag v-if="p.status === 'inactive'" value="Inactivo" severity="secondary" />
                                <i class="pi pi-chevron-right text-xs text-odonto-muted" aria-hidden="true"></i>
                            </Link>
                        </li>
                    </ul>
                    <Paginator v-if="meta.totalPages > 1" :rows="meta.limit" :total-records="meta.total" :first="(meta.page - 1) * meta.limit" @page="(e) => recargar(e.page + 1)" />
                </template>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

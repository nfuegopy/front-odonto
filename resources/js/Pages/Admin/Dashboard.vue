<script setup>
import { computed } from "vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, usePage } from "@inertiajs/vue3";

const page = usePage();
const user = computed(() => page.props.auth.userFromApi);
const firstName = computed(() => user.value?.nombre ?? "");
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <div class="p-8">
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-slate-800 dark:text-slate-100">
                    Bienvenido, {{ firstName }}
                </h1>
                <p class="text-slate-400 dark:text-slate-500 text-sm mt-1">
                    Panel de administración · Sistema IVA Paraguay
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
                <div class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] p-5 flex items-center gap-4 transition-colors duration-200">
                    <div class="w-10 h-10 rounded-lg bg-indigo-50 dark:bg-indigo-950/50 flex items-center justify-center flex-shrink-0">
                        <i class="pi pi-file-check text-indigo-600 dark:text-indigo-400 text-lg"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 dark:text-slate-500 uppercase tracking-wide font-medium">Comprobantes</p>
                        <p class="text-slate-400 dark:text-slate-600 text-sm mt-0.5">Módulo en construcción</p>
                    </div>
                </div>
                <div class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] p-5 flex items-center gap-4 transition-colors duration-200">
                    <div class="w-10 h-10 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 flex items-center justify-center flex-shrink-0">
                        <i class="pi pi-building text-emerald-600 dark:text-emerald-400 text-lg"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 dark:text-slate-500 uppercase tracking-wide font-medium">Contribuyentes</p>
                        <p class="text-slate-400 dark:text-slate-600 text-sm mt-0.5">Módulo activo</p>
                    </div>
                </div>
                <div class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] p-5 flex items-center gap-4 transition-colors duration-200">
                    <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/50 flex items-center justify-center flex-shrink-0">
                        <i class="pi pi-download text-blue-600 dark:text-blue-400 text-lg"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 dark:text-slate-500 uppercase tracking-wide font-medium">Exportaciones RG90</p>
                        <p class="text-slate-400 dark:text-slate-600 text-sm mt-0.5">Módulo en construcción</p>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] p-12 flex flex-col items-center text-center transition-colors duration-200">
                <div class="w-14 h-14 rounded-2xl bg-slate-50 dark:bg-slate-800 flex items-center justify-center mb-4">
                    <i class="pi pi-chart-bar text-slate-300 dark:text-slate-600 text-2xl"></i>
                </div>
                <p class="text-slate-600 dark:text-slate-300 font-medium">Dashboard en construcción</p>
                <p class="text-slate-400 dark:text-slate-500 text-sm mt-1 max-w-xs">
                    Las métricas de comprobantes, OCR y contribuyentes se mostrarán aquí. Usá el menú lateral para navegar.
                </p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

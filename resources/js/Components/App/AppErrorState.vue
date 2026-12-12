<script setup>
import { computed } from "vue";

// Estado de error según la respuesta de la API (traducida por el controlador Laravel).
const props = defineProps({
    kind: { type: String, required: true }, // forbidden | not_found | unavailable | session
    message: { type: String, default: "" }, // reemplaza el texto por defecto si se indica
});

const MAP = {
    forbidden: {
        icon: "pi pi-lock",
        title: "Sin permiso",
        message: "Tu cuenta no tiene un rol de plataforma activo. Si te lo quitaron recientemente, cerrá sesión y volvé a ingresar.",
    },
    not_found: {
        icon: "pi pi-search",
        title: "No encontrada",
        message: "El registro solicitado no existe.",
    },
    session: {
        icon: "pi pi-clock",
        title: "Sesión expirada",
        message: "Iniciá sesión nuevamente para continuar.",
    },
    module_unavailable: {
        icon: "pi pi-wrench",
        title: "Módulo en preparación",
        message: "Este módulo ya está construido pero todavía no fue habilitado en el servidor de esta instalación.",
    },
    unavailable: {
        icon: "pi pi-exclamation-triangle",
        title: "Servicio no disponible",
        message: "No pudimos comunicarnos con el servidor. Intentá nuevamente en unos minutos.",
    },
};

const info = computed(() => {
    const base = MAP[props.kind] ?? MAP.unavailable;
    return props.message ? { ...base, message: props.message } : base;
});
</script>

<template>
    <div class="flex flex-col items-center justify-center text-center py-14 px-6" role="alert">
        <div class="w-14 h-14 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 flex items-center justify-center mb-4" aria-hidden="true">
            <i :class="info.icon" class="text-2xl text-rose-600 dark:text-rose-400"></i>
        </div>
        <h2 class="text-base font-bold text-odonto-deep dark:text-slate-100">{{ info.title }}</h2>
        <p class="text-sm text-odonto-muted dark:text-slate-400 mt-1 max-w-md">{{ info.message }}</p>
        <div class="mt-5"><slot /></div>
    </div>
</template>

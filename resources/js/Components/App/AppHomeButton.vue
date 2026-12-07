<script setup>
import { route } from "ziggy-js";
import { Link } from "@inertiajs/vue3";

// Acceso directo al panel principal (misma ruta que "Inicio" del menú lateral).
defineProps({ label: { type: String, default: "Volver al inicio" } });
</script>

<template>
    <Link
        :href="route('dashboard')"
        class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:text-teal-700 hover:bg-teal-50 dark:text-slate-300 dark:hover:text-teal-300 dark:hover:bg-teal-950/40 outline-none focus-visible:ring-2 focus-visible:ring-teal-400"
    >
        <i class="pi pi-home text-sm" aria-hidden="true"></i>
        <span>{{ label }}</span>
    </Link>
</template>

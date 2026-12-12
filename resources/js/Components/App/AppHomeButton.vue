<script setup>
import { route } from "ziggy-js";
import { Link } from "@inertiajs/vue3";

// Acceso directo al panel principal (misma ruta que "Inicio" del menú lateral).
defineProps({ label: { type: String, default: "Volver al inicio" } });
</script>

<template>
    <Link
        :href="route('dashboard')"
        class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-odonto-muted hover:text-odonto-primary hover:bg-odonto-mint dark:text-slate-300 dark:hover:text-[#74C8C5] dark:hover:bg-[#137E81]/20 transition-colors outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
    >
        <i class="pi pi-home text-sm" aria-hidden="true"></i>
        <span>{{ label }}</span>
    </Link>
</template>

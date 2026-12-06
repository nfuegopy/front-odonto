<script setup>
// Encabezado de página reutilizable: título, descripción y acciones (slot).
defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: "" },
    icon: { type: String, default: "" },
});
</script>

<template>
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mb-6">
        <div class="flex items-center gap-3 min-w-0">
            <div
                v-if="icon"
                class="w-10 h-10 rounded-lg bg-teal-50 dark:bg-teal-950/50 flex items-center justify-center flex-shrink-0"
                aria-hidden="true"
            >
                <i :class="icon" class="text-teal-600 dark:text-teal-400"></i>
            </div>
            <div class="min-w-0">
                <h1 class="text-xl font-bold text-slate-800 dark:text-slate-100 truncate">{{ title }}</h1>
                <p v-if="subtitle" class="text-sm text-slate-500 dark:text-slate-400">{{ subtitle }}</p>
            </div>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <slot name="actions" />
        </div>
    </header>
</template>

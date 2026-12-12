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
        <div class="flex items-center gap-3.5 min-w-0">
            <div
                v-if="icon"
                class="w-11 h-11 rounded-xl bg-odonto-mint dark:bg-[#137E81]/20 border border-odonto-mint-border dark:border-[#3caaa8]/30 flex items-center justify-center flex-shrink-0"
                aria-hidden="true"
            >
                <i :class="icon" class="text-odonto-primary dark:text-[#74C8C5] text-lg"></i>
            </div>
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-odonto-deep dark:text-slate-100 truncate">{{ title }}</h1>
                <p v-if="subtitle" class="text-sm text-odonto-muted dark:text-slate-400">{{ subtitle }}</p>
            </div>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <slot name="actions" />
        </div>
    </header>
</template>

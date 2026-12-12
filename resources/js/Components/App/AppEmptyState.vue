<script setup>
// Estado vacío: sin datos todavía o sin resultados para los filtros.
defineProps({
    icon: { type: String, default: "pi pi-inbox" },
    title: { type: String, required: true },
    message: { type: String, default: "" },
});
</script>

<template>
    <div class="flex flex-col items-center justify-center text-center py-14 px-6" role="status">
        <div class="w-14 h-14 rounded-2xl bg-odonto-mint dark:bg-[#137E81]/20 border border-odonto-mint-border flex items-center justify-center mb-4" aria-hidden="true">
            <i :class="icon" class="text-2xl text-odonto-primary dark:text-[#74C8C5]"></i>
        </div>
        <h2 class="text-base font-bold text-odonto-deep dark:text-slate-100">{{ title }}</h2>
        <p v-if="message" class="text-sm text-odonto-muted dark:text-slate-400 mt-1 max-w-md">{{ message }}</p>
        <div class="mt-5"><slot /></div>
    </div>
</template>

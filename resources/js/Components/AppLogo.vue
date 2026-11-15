<script setup>
defineProps({
    size: { type: Number, default: 36 },
    showText: { type: Boolean, default: false },
});
</script>

<template>
    <div class="flex items-center gap-2.5">
        <svg
            :width="size"
            :height="size"
            viewBox="0 0 44 44"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            class="flex-shrink-0"
        >
            <!-- Base rounded square -->
            <rect width="44" height="44" rx="10" fill="#4F46E5" />

            <!-- Document body -->
            <rect x="11" y="9" width="18" height="23" rx="2.5" fill="white" fill-opacity="0.15" />
            <rect x="13" y="11" width="14" height="19" rx="1.5" fill="white" fill-opacity="0.08" />

            <!-- Document lines -->
            <rect x="15" y="14" width="12" height="2" rx="1" fill="white" />
            <rect x="15" y="19" width="9" height="2" rx="1" fill="white" fill-opacity="0.65" />
            <rect x="15" y="24" width="10" height="2" rx="1" fill="white" fill-opacity="0.45" />

            <!-- Verified badge -->
            <circle cx="32" cy="32" r="8" fill="#10B981" />
            <path
                d="M28.5 32.2L31 35L35.5 29"
                stroke="white"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
            />
        </svg>

        <div v-if="showText" class="leading-none">
            <p class="text-white font-semibold text-sm tracking-tight">Sistema IVA</p>
            <p class="text-slate-500 text-[10px] mt-0.5 tracking-wide">SET · Marangatu</p>
        </div>
    </div>
</template>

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
            aria-hidden="true"
        >
            <rect width="44" height="44" rx="11" fill="#0D9488" />
            <!-- Diente -->
            <path
                d="M15.2 10.5c-3.4 0-5.7 2.9-5.2 6.6.4 2.8 1.6 4.6 2.3 7.2.8 3 1 7.9 3.2 9.2 1.9 1.1 2.6-1.6 3.1-4.3.4-2 1.1-3.6 3.4-3.6s3 1.6 3.4 3.6c.5 2.7 1.2 5.4 3.1 4.3 2.2-1.3 2.4-6.2 3.2-9.2.7-2.6 1.9-4.4 2.3-7.2.5-3.7-1.8-6.6-5.2-6.6-2.6 0-4 1.4-6.8 1.4s-4.2-1.4-6.8-1.4Z"
                fill="white"
            />
            <!-- Brillo -->
            <path
                d="M14 15.2c.5-1.4 1.6-2.1 3-2.1"
                stroke="#0D9488"
                stroke-width="1.6"
                stroke-linecap="round"
                opacity="0.55"
            />
        </svg>

        <div v-if="showText" class="leading-none">
            <p class="text-white font-semibold text-sm tracking-tight">Sistema Odontológico</p>
            <p class="text-slate-500 text-[10px] mt-0.5 tracking-wide">Gestión clínica · Paraguay</p>
        </div>
    </div>
</template>

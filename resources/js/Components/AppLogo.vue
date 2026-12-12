<script setup>
defineProps({
    size: { type: Number, default: 36 },
    showText: { type: Boolean, default: false },
    tone: { type: String, default: "dark" }, // "dark" (sobre fondo oscuro) | "light" (sobre fondo blanco)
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
            <rect width="44" height="44" rx="12" fill="#137E81" />
            <rect x="0.75" y="0.75" width="42.5" height="42.5" rx="11.25" stroke="#EDF8F7" stroke-opacity="0.28" stroke-width="1.5" />
            <!-- Diente estilizado clínico -->
            <path
                d="M15.2 10.5c-3.4 0-5.7 2.9-5.2 6.6.4 2.8 1.6 4.6 2.3 7.2.8 3 1 7.9 3.2 9.2 1.9 1.1 2.6-1.6 3.1-4.3.4-2 1.1-3.6 3.4-3.6s3 1.6 3.4 3.6c.5 2.7 1.2 5.4 3.1 4.3 2.2-1.3 2.4-6.2 3.2-9.2.7-2.6 1.9-4.4 2.3-7.2.5-3.7-1.8-6.6-5.2-6.6-2.6 0-4 1.4-6.8 1.4s-4.2-1.4-6.8-1.4Z"
                fill="#FFFFFF"
            />
            <path
                d="M14 15.2c.5-1.4 1.6-2.1 3-2.1"
                stroke="#137E81"
                stroke-width="1.6"
                stroke-linecap="round"
                opacity="0.5"
            />
        </svg>

        <div v-if="showText" class="leading-none">
            <p
                class="font-bold text-[15px] tracking-tight"
                :class="tone === 'light' ? 'text-odonto-deep dark:text-white' : 'text-white'"
            >
                OdontoNex
            </p>
            <p
                class="text-[10.5px] mt-1 tracking-wide"
                :class="tone === 'light' ? 'text-odonto-muted dark:text-[#9CBBD2]' : 'text-[#9CBBD2]'"
            >
                Clínica odontológica
            </p>
        </div>
    </div>
</template>

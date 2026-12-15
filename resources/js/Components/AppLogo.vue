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
            <rect
                x="0.75"
                y="0.75"
                width="42.5"
                height="42.5"
                rx="11.25"
                stroke="#EDF8F7"
                stroke-opacity="0.28"
                stroke-width="1.5"
            />
            <!-- Cruz de salud con pulso -->
            <path
                d="M18.5 9h7a2.5 2.5 0 0 1 2.5 2.5V16h4.5a2.5 2.5 0 0 1 2.5 2.5v7a2.5 2.5 0 0 1-2.5 2.5H28v4.5a2.5 2.5 0 0 1-2.5 2.5h-7a2.5 2.5 0 0 1-2.5-2.5V28h-4.5A2.5 2.5 0 0 1 9 25.5v-7a2.5 2.5 0 0 1 2.5-2.5H16v-4.5A2.5 2.5 0 0 1 18.5 9Z"
                fill="#FFFFFF"
            />
            <path
                d="M12.5 22.3h4.3l2.5-5.3 4.3 10 2.5-4.7h5.4"
                stroke="#137E81"
                stroke-width="2.2"
                stroke-linecap="round"
                stroke-linejoin="round"
            />
        </svg>

        <div v-if="showText" class="leading-none">
            <p
                class="font-bold text-[15px] tracking-tight"
                :class="
                    tone === 'light'
                        ? 'text-odonto-deep dark:text-white'
                        : 'text-white'
                "
            >
                Tesaia
            </p>
            <p
                class="text-[10.5px] mt-1 tracking-wide"
                :class="
                    tone === 'light'
                        ? 'text-odonto-muted dark:text-[#9CBBD2]'
                        : 'text-[#9CBBD2]'
                "
            >
                Salud
            </p>
        </div>
    </div>
</template>

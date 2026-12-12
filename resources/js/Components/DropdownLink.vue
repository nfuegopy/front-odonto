<script setup>
import { Link } from "@inertiajs/vue3";

defineProps({
    href: {
        type: String,
        required: true,
    },
    method: {
        type: String,
        default: "get",
    },
    as: {
        type: String,
        default: "a",
    },
});
</script>

<template>
    <Link
        :href="href"
        :method="method"
        :as="as"
        role="menuitem"
        class="block w-full px-4 py-2.5 text-start text-sm leading-5 text-odonto-deep dark:text-slate-200 transition-colors duration-150 hover:bg-odonto-mint dark:hover:bg-[#1B3142] focus:bg-odonto-mint dark:focus:bg-[#1B3142] focus:outline-none"
    >
        <slot />
    </Link>
</template>

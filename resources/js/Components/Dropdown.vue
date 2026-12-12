<script setup>
import { computed, onMounted, onUnmounted, ref } from "vue";

const props = defineProps({
    align: {
        type: String,
        default: "right",
    },
    width: {
        type: String,
        default: "56",
    },
    contentClasses: {
        type: String,
        default: "py-1 bg-[var(--odonto-surface)]",
    },
});

const open = ref(false);
const rootRef = ref(null);

const closeOnEscape = (e) => {
    if (open.value && e.key === "Escape") {
        open.value = false;
    }
};

const closeOnClickOutside = (e) => {
    if (open.value && rootRef.value && !rootRef.value.contains(e.target)) {
        open.value = false;
    }
};

onMounted(() => {
    document.addEventListener("keydown", closeOnEscape);
    document.addEventListener("pointerdown", closeOnClickOutside);
});

onUnmounted(() => {
    document.removeEventListener("keydown", closeOnEscape);
    document.removeEventListener("pointerdown", closeOnClickOutside);
});

const widthClass = computed(() => {
    return (
        {
            48: "w-48",
            52: "w-52",
            56: "w-56",
            60: "w-60",
            64: "w-64",
        }[props.width.toString()] ?? "w-56"
    );
});

const alignmentClasses = computed(() => {
    if (props.align === "left") {
        return "ltr:origin-top-left rtl:origin-top-right start-0";
    }
    if (props.align === "right") {
        return "ltr:origin-top-right rtl:origin-top-left end-0";
    }
    return "origin-top left-1/2 -translate-x-1/2";
});
</script>

<template>
    <div ref="rootRef" class="relative inline-flex">
        <div
            class="inline-flex"
            aria-haspopup="menu"
            :aria-expanded="open"
            @click="open = !open"
        >
            <slot name="trigger" :open="open" />
        </div>

        <Transition
            enter-active-class="transition ease-out duration-150"
            enter-from-class="opacity-0 scale-95 -translate-y-1"
            enter-to-class="opacity-100 scale-100 translate-y-0"
            leave-active-class="transition ease-in duration-100"
            leave-from-class="opacity-100 scale-100 translate-y-0"
            leave-to-class="opacity-0 scale-95 -translate-y-1"
        >
            <div
                v-show="open"
                role="menu"
                class="absolute top-full mt-2 z-50 rounded-xl border border-[var(--odonto-border)] shadow-[0_14px_34px_rgba(23,52,77,0.14)] dark:shadow-[0_14px_34px_rgba(0,0,0,0.45)] overflow-hidden"
                :class="[widthClass, alignmentClasses]"
                @click="open = false"
            >
                <div :class="contentClasses">
                    <slot name="content" />
                </div>
            </div>
        </Transition>
    </div>
</template>

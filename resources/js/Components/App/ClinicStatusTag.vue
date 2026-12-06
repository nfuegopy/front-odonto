<script setup>
import { computed } from "vue";
import Tag from "primevue/tag";

const props = defineProps({ status: { type: String, required: true } });

const STATUS = {
    active: { label: "Activa", severity: "success" },
    suspended: { label: "Suspendida", severity: "warn" },
    disabled: { label: "Deshabilitada", severity: "secondary" },
};
const info = computed(() => STATUS[props.status] ?? STATUS.disabled);
</script>

<template>
    <Tag :value="info.label" :severity="info.severity" />
</template>

<script setup>
import { computed, onMounted, ref, watch } from "vue";
import axios from "axios";
import Button from "primevue/button";
import InputError from "@/Components/InputError.vue";
import Select from "primevue/select";

const props = defineProps({ persona: { type: Object, required: true }, disabled: Boolean, message: { type: String, default: "" } });
const loading = ref(false);
const rows = ref([]);
const country = ref(null);
const department = ref(null);
const error = ref(false);
const unique = (values) => [...new Map(values.map(v => [v.id, v])).values()].sort((a,b) => a.nombre.localeCompare(b.nombre, "es"));
const countries = computed(() => unique(rows.value.map(c => c.departamento.pais)));
const departments = computed(() => unique(rows.value.filter(c => c.departamento.pais.id === country.value).map(c => c.departamento)));
const cities = computed(() => rows.value.filter(c => c.departamento.id === department.value));
function selectDepartment(id) {
    department.value = id;
    props.persona.departamento_id = id;
    props.persona.ciudad_id = null;
}
watch([rows, () => props.persona], () => {
    const city = rows.value.find(c => c.id === Number(props.persona.ciudad_id));
    country.value = city?.departamento.pais.id ?? (countries.value.length === 1 ? countries.value[0].id : null);
    department.value = city?.departamento.id ?? null;
    if (city) props.persona.departamento_id = department.value;
}, { immediate: true });
async function load() {
    loading.value = true;
    error.value = false;
    try {
        const { data } = await axios.get("/catalogos/ciudades");
        if (!Array.isArray(data) || !data.length || !data.every(c => c.departamento?.pais?.id)) throw Error();
        rows.value = data;
    } catch { error.value = true; } finally { loading.value = false; }
}
onMounted(load);
</script>
<template>
    <div class="col-span-full grid gap-3 sm:grid-cols-3">
        <label>País<Select class="w-full" aria-label="País" :modelValue="country" :options="countries" optionLabel="nombre" optionValue="id" :disabled="disabled || !rows.length" @update:modelValue="country = $event; selectDepartment(null)" /></label>
        <label>Departamento<Select class="w-full" aria-label="Departamento" :modelValue="department" :options="departments" optionLabel="nombre" optionValue="id" filter showClear :disabled="disabled || !country" @update:modelValue="selectDepartment" /></label>
        <label>Ciudad<Select class="w-full" aria-label="Ciudad" v-model="persona.ciudad_id" :options="cities" optionLabel="nombre" optionValue="id" filter :disabled="disabled || !department" /></label>
        <InputError :message="message" class="col-span-full" />
        <div v-if="error" role="alert" class="col-span-full flex flex-wrap items-center gap-2 text-sm">
            <span>No se pudo cargar el catálogo de ciudades. Podés guardar los demás datos; la ciudad registrada no cambia.</span>
            <Button type="button" label="Reintentar" icon="pi pi-refresh" size="small" text :loading="loading" @click="load" />
        </div>
        <p v-if="persona.ciudad && typeof persona.ciudad === 'string'" class="col-span-full">Ubicación histórica · {{ persona.ciudad }}</p>
    </div>
</template>

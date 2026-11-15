<script setup>
import { route } from "ziggy-js";
import { ref, computed } from "vue";
import { useForm } from "@inertiajs/vue3";
import InputText from "primevue/inputtext";
import Select from "primevue/select";
import Button from "primevue/button";
import Message from "primevue/message";
import Tabs from "primevue/tabs";
import Tab from "primevue/tab";
import TabList from "primevue/tablist";
import TabPanels from "primevue/tabpanels";
import TabPanel from "primevue/tabpanel";

const props = defineProps({
    personas:       { type: Array, default: () => [] },
    tiposDocumento: { type: Array, default: () => [] },
});
const emit = defineEmits(["close"]);

const modoTab = ref("existente"); // "existente" | "nueva"

const form = useForm({
    // Modo existente
    persona_id:    null,
    // Modo nueva
    persona_nueva: false,
    persona: {
        nombre:    "",
        apellido:  "",
        telefono:  "",
        documentos: [{ tipo_documento_id: null, numero: "" }],
    },
    // Datos del contribuyente (comunes)
    ruc:           "",
    dv:            "",
    razon_social:  "",
    tipo_impuesto: null,
});

const personaOpciones = computed(() =>
    props.personas.map((p) => ({ value: p.id, label: `${p.nombre} ${p.apellido}` }))
);

const tipoDocOpciones = props.tiposDocumento.map((t) => ({ value: t.id, label: `${t.nombre} (${t.codigo})` }));

const tipoImpuestoOpciones = [
    { value: "IVA_GENERAL",  label: "IVA General — régimen general de IVA" },
    { value: "IRP_RSP",      label: "IRP-RSP — Impuesto a la Renta Personal" },
    { value: "IRE_RESIMPLE", label: "IRE RESIMPLE — Rentas empresariales simplificado" },
];

const agregarDocumento = () => form.persona.documentos.push({ tipo_documento_id: null, numero: "" });
const quitarDocumento  = (i) => { if (form.persona.documentos.length > 1) form.persona.documentos.splice(i, 1); };

const submit = () => {
    form.persona_nueva = modoTab.value === "nueva";
    form.post(route("negocio.contribuyentes.store"), { onSuccess: () => emit("close") });
};
</script>

<template>
    <form @submit.prevent="submit" class="pt-2">
        <Message v-if="form.errors.api_error" severity="error" :closable="false" class="mb-4">
            {{ form.errors.api_error }}
        </Message>

        <!-- Tabs persona -->
        <Tabs v-model:value="modoTab" class="mb-4">
            <TabList>
                <Tab value="existente">
                    <i class="pi pi-search mr-1.5 text-sm"></i> Persona existente
                </Tab>
                <Tab value="nueva">
                    <i class="pi pi-user-plus mr-1.5 text-sm"></i> Crear persona nueva
                </Tab>
            </TabList>
            <TabPanels>
                <!-- Modo: seleccionar existente -->
                <TabPanel value="existente">
                    <div class="pt-3 flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Persona *
                        </label>
                        <Select
                            v-model="form.persona_id"
                            :options="personaOpciones"
                            option-label="label"
                            option-value="value"
                            placeholder="Buscar persona..."
                            filter
                            filter-placeholder="Escribí el nombre..."
                            :invalid="!!form.errors.persona_id"
                            class="w-full"
                        />
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">
                            Si la persona no aparece, usá la pestaña "Crear persona nueva".
                        </p>
                    </div>
                </TabPanel>

                <!-- Modo: crear nueva inline -->
                <TabPanel value="nueva">
                    <div class="pt-3 space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div class="flex flex-col gap-1">
                                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Nombre *</label>
                                <InputText v-model="form.persona.nombre" placeholder="Juan" class="w-full" />
                            </div>
                            <div class="flex flex-col gap-1">
                                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Apellido *</label>
                                <InputText v-model="form.persona.apellido" placeholder="García" class="w-full" />
                            </div>
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Teléfono</label>
                            <InputText v-model="form.persona.telefono" placeholder="0981 234 567" class="w-full" />
                        </div>
                        <!-- Documentos inline -->
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Documentos *</label>
                                <Button type="button" icon="pi pi-plus" size="small" severity="secondary" outlined @click="agregarDocumento" />
                            </div>
                            <div v-for="(doc, i) in form.persona.documentos" :key="i"
                                class="flex gap-2 items-end p-2 rounded-lg border border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-[#0D1117]"
                            >
                                <div class="flex-1 grid grid-cols-2 gap-2">
                                    <Select v-model="doc.tipo_documento_id" :options="tipoDocOpciones" option-label="label" option-value="value" placeholder="Tipo..." class="w-full" />
                                    <InputText v-model="doc.numero" placeholder="5123456" class="w-full" />
                                </div>
                                <Button v-if="form.persona.documentos.length > 1" type="button" icon="pi pi-times" severity="danger" text rounded size="small" @click="quitarDocumento(i)" />
                            </div>
                        </div>
                    </div>
                </TabPanel>
            </TabPanels>
        </Tabs>

        <!-- Datos del contribuyente (siempre visibles) -->
        <div class="space-y-3 pt-2 border-t border-slate-100 dark:border-slate-800">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-400 dark:text-slate-600 pt-2">Datos del Contribuyente</p>

            <div class="grid grid-cols-4 gap-3">
                <div class="col-span-3 flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">RUC *</label>
                    <InputText v-model="form.ruc" placeholder="80123456" maxlength="20" :invalid="!!form.errors.ruc" class="w-full" />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">DV *</label>
                    <InputText v-model="form.dv" placeholder="7" maxlength="1" :invalid="!!form.errors.dv" class="w-full text-center" />
                </div>
            </div>
            <p class="text-xs text-slate-400 dark:text-slate-500">RUC sin DV + DV separado. Ej: <code class="font-mono bg-slate-100 dark:bg-slate-800 px-1 rounded">80123456</code> DV <code class="font-mono bg-slate-100 dark:bg-slate-800 px-1 rounded">7</code></p>

            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Razón Social *</label>
                <InputText v-model="form.razon_social" placeholder="Mi Empresa SA" :invalid="!!form.errors.razon_social" class="w-full" />
            </div>

            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Tipo Impuesto *</label>
                <Select v-model="form.tipo_impuesto" :options="tipoImpuestoOpciones" option-label="label" option-value="value" placeholder="Seleccionar régimen..." :invalid="!!form.errors.tipo_impuesto" class="w-full" />
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-4 mt-2 border-t border-slate-100 dark:border-slate-800">
            <Button type="button" label="Cancelar" severity="secondary" outlined @click="emit('close')" :disabled="form.processing" />
            <Button type="submit" label="Crear Contribuyente" icon="pi pi-check" :loading="form.processing"
                class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-500" />
        </div>
    </form>
</template>

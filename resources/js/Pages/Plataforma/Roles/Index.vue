<script setup>
import { computed, ref } from "vue";
import { Head, useForm, usePage } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import Button from "primevue/button";
import Checkbox from "primevue/checkbox";
import Column from "primevue/column";
import DataTable from "primevue/datatable";
import Dialog from "primevue/dialog";
import InputText from "primevue/inputtext";
import Message from "primevue/message";
import Tag from "primevue/tag";
import Textarea from "primevue/textarea";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import { agruparPermisos, alternarPermiso, daAccesoClinico } from "@/Support/permisosRol";

const props = defineProps({
    roles: { type: Array, default: () => [] },
    permisos: { type: Array, default: () => [] },
    error: { type: String, default: null },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const grupos = computed(() => agruparPermisos(props.permisos));
const nombrePermiso = (code) => props.permisos.find((p) => p.code === code)?.name ?? code;

const visible = ref(false);
const editando = ref(null);
const form = useForm({ name: "", description: "", permission_codes: [] });

const abrir = (rol = null) => {
    editando.value = rol;
    form.clearErrors();
    form.name = rol?.name ?? "";
    form.description = rol?.description ?? "";
    form.permission_codes = [...(rol?.permissions ?? [])];
    visible.value = true;
};
const alternar = (code) => {
    form.permission_codes = alternarPermiso(form.permission_codes, code, props.permisos);
    form.clearErrors("permission_codes");
};
const guardar = () => {
    form.clearErrors();
    if (form.name.trim().length < 3) form.setError("name", "Ingresá un nombre de al menos 3 caracteres.");
    if (!form.permission_codes.length) form.setError("permission_codes", "Elegí al menos un permiso.");
    if (form.hasErrors) return;
    const opciones = { preserveScroll: true, onSuccess: () => (visible.value = false) };
    if (editando.value) form.patch(route("plataforma.roles.update", editando.value.id), opciones);
    else form.post(route("plataforma.roles.store"), opciones);
};
const personas = (n) => (n === 1 ? "1 persona" : `${n} personas`);
</script>

<template>
    <Head title="Roles y permisos" />

    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-5xl">
            <AppPageHeader title="Roles y permisos" subtitle="Definí qué puede hacer cada rol en las clínicas" icon="pi pi-shield">
                <template #actions>
                    <AppHomeButton />
                    <Button v-if="!error" label="Nuevo rol" icon="pi pi-plus" @click="abrir()" />
                </template>
            </AppPageHeader>

            <Message v-if="flashSuccess" severity="success" class="mb-4">{{ flashSuccess }}</Message>

            <div class="odonto-card overflow-hidden">
                <AppErrorState v-if="error" :kind="error" />
                <DataTable v-else :value="roles" data-key="id" responsive-layout="stack" breakpoint="640px">
                    <Column header="Rol">
                        <template #body="{ data }">
                            <div>
                                <p class="font-medium text-slate-700 dark:text-slate-200">
                                    {{ data.name }}
                                    <Tag v-if="data.base" value="De base" severity="secondary" class="ml-1" />
                                </p>
                                <p v-if="data.description" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ data.description }}</p>
                            </div>
                        </template>
                    </Column>
                    <Column header="Permisos">
                        <template #body="{ data }">
                            <span class="text-sm text-slate-600 dark:text-slate-300 whitespace-nowrap" :title="data.permissions.map(nombrePermiso).join(', ')">
                                {{ data.permissions.length }} de {{ permisos.length }}
                            </span>
                        </template>
                    </Column>
                    <Column header="Asignado a" header-class="whitespace-nowrap">
                        <template #body="{ data }">
                            <span class="text-sm text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ personas(data.members) }}</span>
                        </template>
                    </Column>
                    <Column header="" style="width: 8rem">
                        <template #body="{ data }">
                            <Button label="Editar" icon="pi pi-pencil" text size="small" :aria-label="`Editar rol ${data.name}`" @click="abrir(data)" />
                        </template>
                    </Column>
                </DataTable>
            </div>
            <p v-if="!error" class="text-xs text-slate-500 dark:text-slate-400 mt-3">
                Los roles valen para todas las clínicas. Para asignarlos a una persona, abrí la clínica y usá “Agregar rol”, o enviale una invitación.
            </p>
        </div>

        <Dialog v-model:visible="visible" modal :header="editando ? `Editar rol: ${editando.name}` : 'Nuevo rol'" :style="{ width: '44rem' }" :breakpoints="{ '700px': '95vw' }">
            <form novalidate class="space-y-4" @submit.prevent="guardar">
                <Message v-if="form.errors.general" severity="error" :closable="false">{{ form.errors.general }}</Message>
                <Message v-if="editando?.members" severity="info" :closable="false">
                    {{ editando.members === 1 ? "1 persona tiene" : `${editando.members} personas tienen` }} este rol. El cambio rige en todas las clínicas desde su próxima acción.
                </Message>

                <div>
                    <label for="rol-nombre" class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Nombre *</label>
                    <InputText id="rol-nombre" v-model="form.name" class="w-full" maxlength="100" placeholder="ej.: Médico/a clínico/a" :invalid="!!form.errors.name" aria-describedby="rol-nombre-error" @input="form.clearErrors('name')" />
                    <p v-if="form.errors.name" id="rol-nombre-error" class="text-red-500 text-xs mt-1" role="alert">{{ form.errors.name }}</p>
                </div>
                <div>
                    <label for="rol-descripcion" class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Descripción</label>
                    <Textarea id="rol-descripcion" v-model="form.description" class="w-full" rows="2" maxlength="500" :invalid="!!form.errors.description" />
                    <p v-if="form.errors.description" class="text-red-500 text-xs mt-1" role="alert">{{ form.errors.description }}</p>
                </div>

                <div>
                    <h3 class="text-sm font-medium text-slate-700 dark:text-slate-200">Permisos *</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-3">Si un permiso necesita otro, se marca solo.</p>
                    <div class="grid sm:grid-cols-2 gap-x-6 gap-y-4">
                        <fieldset v-for="g in grupos" :key="g.titulo">
                            <legend class="text-xs font-semibold text-odonto-primary dark:text-[#74C8C5] mb-2">{{ g.titulo }}</legend>
                            <div v-for="p in g.permisos" :key="p.code" class="flex items-start gap-2 mb-2">
                                <Checkbox :model-value="form.permission_codes.includes(p.code)" :input-id="`perm-${p.code}`" binary @update:model-value="alternar(p.code)" />
                                <label :for="`perm-${p.code}`" class="text-sm text-slate-700 dark:text-slate-200 cursor-pointer">{{ p.name }}</label>
                            </div>
                        </fieldset>
                    </div>
                    <p v-if="form.errors.permission_codes" class="text-red-500 text-xs mt-1" role="alert">{{ form.errors.permission_codes }}</p>
                </div>

                <Message v-if="daAccesoClinico(form.permission_codes)" severity="warn" :closable="false">
                    Este rol da acceso a la historia clínica. Asignalo solo a quienes atienden pacientes.
                </Message>

                <div class="flex justify-end gap-2 pt-2">
                    <Button type="button" label="Cancelar" severity="secondary" text :disabled="form.processing" @click="visible = false" />
                    <Button type="submit" :label="editando ? 'Guardar cambios' : 'Crear rol'" icon="pi pi-check" :loading="form.processing" />
                </div>
            </form>
        </Dialog>
    </AuthenticatedLayout>
</template>

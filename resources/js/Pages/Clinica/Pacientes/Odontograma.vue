<script setup>
import { computed, ref, watch } from "vue";
import { route } from "ziggy-js";
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import Button from "primevue/button";
import Dialog from "primevue/dialog";
import InputText from "primevue/inputtext";
import Message from "primevue/message";
import Select from "primevue/select";
import SelectButton from "primevue/selectbutton";
import Tag from "primevue/tag";
import { useFormLimpio } from "@/Composables/useFormLimpio";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";
import InputError from "@/Components/InputError.vue";
import OdontogramaSvg from "@/Components/Clinica/OdontogramaSvg.vue";
import {
    DENTICIONES, ESTADO_REGISTRO, SUPERFICIES, findingsFor, superficieLabel, toothHistory, toothInDentition, toothState,
} from "@/Composables/useOdontograma";

// V5 — Odontograma interactivo. La API valida FDI, dentición, superficies, autoría y
// duplicados; el historial nunca se borra (reemplazado / corregido con motivo).
const props = defineProps({
    paciente: { type: Object, default: null },
    odontograma: { type: Object, default: null },
    consultaId: { type: Number, default: null },
    puedeEscribir: { type: Boolean, default: false },
    error: { type: String, default: null },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const accionError = computed(() => page.props.errors?.general ?? null);
const registros = computed(() => props.odontograma?.registros ?? []);
const catalogo = computed(() => props.odontograma?.catalogo ?? []);
const esProfesional = computed(() => !!props.odontograma?.profesional_propio);
const puedeRegistrar = computed(() => props.puedeEscribir && esProfesional.value && props.paciente?.status !== "inactive");
const fecha = (f) => (f ? `${f.fecha.split("-").reverse().join("/")} ${f.hora}` : "");
const nombre = computed(() => [props.paciente?.nombre, props.paciente?.apellido].filter(Boolean).join(" ") || `Paciente #${props.paciente?.id ?? ""}`);

// --- Dentición ------------------------------------------------------------------------
const denticion = ref(props.odontograma?.denticion ?? "permanente");
watch(() => props.odontograma?.denticion, (v) => v && (denticion.value = v));
const denForm = useForm({ denticion: "" });
const cambiarDenticion = (v) => {
    if (!v || v === props.odontograma?.denticion) return;
    denForm.denticion = v;
    denForm.put(route("clinica.pacientes.odontograma.denticion", props.paciente.id), {
        preserveScroll: true,
        preserveState: true,
        onError: () => (denticion.value = props.odontograma?.denticion),
    });
};

// --- Selección ------------------------------------------------------------------------
const sel = ref(null);
const seleccionar = (s) => {
    sel.value = s;
    hForm.clearErrors();
    hForm.finding_code = null;
};
const estadoSel = computed(() => (sel.value ? toothState(registros.value, sel.value.pieza) : null));
const historialSel = computed(() => (sel.value ? toothHistory(registros.value, sel.value.pieza) : []));
const fueraDeDenticion = computed(() => sel.value && !toothInDentition(sel.value.pieza, props.odontograma?.denticion));
const opcionesSuperficie = computed(() => [{ value: null, label: "Pieza completa" }, ...SUPERFICIES]);
const hallazgosOpc = computed(() => findingsFor(catalogo.value, sel.value?.superficie ?? null));
// Si la dentición cambia y la pieza deja de verse, se limpia la selección.
watch(() => props.odontograma?.denticion, () => {
    if (sel.value && !toothInDentition(sel.value.pieza, props.odontograma?.denticion)) sel.value = null;
});

// --- Nuevo hallazgo -------------------------------------------------------------------
const hForm = useFormLimpio({ pieza: null, superficie: null, finding_code: null, nota: "", consulta_id: null });
const registrar = () => {
    hForm.pieza = sel.value.pieza;
    hForm.superficie = sel.value.superficie;
    hForm.consulta_id = props.consultaId;
    hForm
        .transform((d) => ({ ...d, superficie: d.superficie || undefined, consulta_id: d.consulta_id || undefined, nota: d.nota || undefined }))
        .post(route("clinica.pacientes.odontograma.hallazgos", props.paciente.id), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => Object.assign(hForm, { finding_code: null, nota: "" }),
        });
};

// --- Corregir / diagnosticar ----------------------------------------------------------
const dlgCorregir = ref(false);
const corrigiendo = ref(null);
const cForm = useFormLimpio({ motivo: "" });
const abrirCorregir = (r) => {
    corrigiendo.value = r;
    cForm.limpiar();
    dlgCorregir.value = true;
};
const corregir = () =>
    cForm.post(route("clinica.odontograma.corregir", corrigiendo.value.id), { preserveScroll: true, preserveState: true, onSuccess: () => (dlgCorregir.value = false) });

const dlgDiag = ref(false);
const diagnosticando = ref(null);
const dForm = useFormLimpio({ descripcion: "", odontograma_registro_id: null, consulta_id: null });
const abrirDiag = (r) => {
    diagnosticando.value = r;
    dForm.limpiar();
    dForm.descripcion = r.finding?.name ?? "";
    dlgDiag.value = true;
};
const diagnosticar = () => {
    dForm.odontograma_registro_id = diagnosticando.value.id;
    dForm.consulta_id = props.consultaId;
    dForm
        .transform((d) => ({ ...d, consulta_id: d.consulta_id || undefined }))
        .post(route("clinica.pacientes.diagnosticos.store", props.paciente.id), { preserveScroll: true, preserveState: true, onSuccess: () => (dlgDiag.value = false) });
};

const verTodo = ref(false);
const algunDialogo = computed(() => dlgCorregir.value || dlgDiag.value);
</script>

<template>
    <Head :title="paciente ? `Odontograma · ${nombre}` : 'Odontograma'" />

    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-7xl">
            <nav class="mb-3 flex flex-wrap gap-3 text-sm" aria-label="Secciones del paciente">
                <Link :href="route('clinica.pacientes.index')" class="text-teal-600 dark:text-teal-400 hover:underline"><i class="pi pi-arrow-left text-xs mr-1" aria-hidden="true"></i>Pacientes</Link>
                <template v-if="paciente">
                    <Link :href="route('clinica.pacientes.show', paciente.id)" class="text-teal-600 dark:text-teal-400 hover:underline">Datos del paciente</Link>
                    <Link :href="route('clinica.pacientes.ficha', paciente.id)" class="text-teal-600 dark:text-teal-400 hover:underline">Ficha clínica</Link>
                    <Link :href="route('clinica.pacientes.tratamientos', paciente.id)" class="text-teal-600 dark:text-teal-400 hover:underline">Diagnósticos y tratamientos</Link>
                </template>
            </nav>

            <AppErrorState v-if="error" :kind="error" class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633]"
                :message="error === 'forbidden' ? 'El odontograma es solo para profesionales con permiso clínico.' : (error === 'not_found' ? 'El paciente no existe en esta clínica.' : '')" />

            <template v-else-if="odontograma">
                <AppPageHeader :title="nombre" :subtitle="`Odontograma${paciente?.numero_ficha ? ' · Ficha N.º ' + paciente.numero_ficha : ''}`" icon="pi pi-th-large">
                    <template #actions><AppHomeButton /></template>
                </AppPageHeader>

                <Message v-if="flashSuccess" severity="success" class="mb-4">{{ flashSuccess }}</Message>
                <Message v-if="accionError && !algunDialogo" severity="error" class="mb-4">{{ accionError }}</Message>
                <Message v-if="consultaId" severity="info" class="mb-4" :closable="false">Los hallazgos se vinculan a la consulta en curso (#{{ consultaId }}).</Message>
                <Message v-if="puedeEscribir && !esProfesional" severity="info" class="mb-4" :closable="false">
                    Para registrar en el odontograma tu cuenta debe estar vinculada a una ficha profesional activa.
                </Message>

                <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
                    <section class="xl:col-span-2 bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] p-4 sm:p-5" aria-labelledby="odo-titulo">
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                            <h2 id="odo-titulo" class="text-sm font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wide">Estado actual</h2>
                            <div class="flex items-center gap-2">
                                <span id="den-label" class="text-xs text-slate-500">Dentición</span>
                                <SelectButton v-if="puedeRegistrar" v-model="denticion" :options="DENTICIONES" option-label="label" option-value="value" :allow-empty="false"
                                    aria-labelledby="den-label" size="small" :disabled="denForm.processing" @update:model-value="cambiarDenticion" />
                                <Tag v-else :value="DENTICIONES.find((d) => d.value === odontograma.denticion)?.label" severity="secondary" />
                            </div>
                        </div>
                        <OdontogramaSvg :denticion="odontograma.denticion" :registros="registros" :selected="sel" @select="seleccionar" />
                        <p class="text-xs text-slate-400 mt-2">Vista frente al paciente: su derecha a la izquierda de la pantalla. Arriba la arcada superior (vestibular hacia afuera).</p>

                        <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wide mt-4 mb-2">Referencias</h3>
                        <ul class="flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                            <li v-for="c in catalogo" :key="c.code" class="flex items-center gap-1.5">
                                <span class="inline-block w-3 h-3 rounded-sm border border-black/10" :style="{ background: c.color }" aria-hidden="true"></span>
                                {{ c.name }}<span class="text-slate-400">{{ c.applies_to === 'tooth' ? ' (pieza)' : c.applies_to === 'surface' ? ' (superficie)' : '' }}</span>
                            </li>
                        </ul>
                        <p class="text-xs text-slate-400 mt-2">Superficie coloreada = hallazgo en esa cara · borde y punto = hallazgo de pieza completa · X = pieza ausente.</p>
                    </section>

                    <!-- Panel de la pieza seleccionada -->
                    <section class="bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] p-4 sm:p-5 h-fit" aria-live="polite">
                        <p v-if="!sel" class="text-sm text-slate-500">Seleccioná una pieza (número o dibujo) o una de sus superficies para ver su historial y registrar hallazgos.</p>
                        <template v-else>
                            <div class="flex items-center justify-between mb-2">
                                <h2 class="text-base font-semibold text-slate-700 dark:text-slate-100">Pieza {{ sel.pieza }}<span v-if="sel.superficie" class="font-normal text-slate-500"> · {{ superficieLabel(sel.superficie) }}</span></h2>
                                <Button icon="pi pi-times" text rounded size="small" aria-label="Quitar selección" @click="sel = null" />
                            </div>
                            <label for="sup-sel" class="block text-xs text-slate-500 mb-1">Zona</label>
                            <Select input-id="sup-sel" :model-value="sel.superficie" :options="opcionesSuperficie" option-label="label" option-value="value" placeholder="Pieza completa" class="w-full mb-3"
                                @update:model-value="(v) => seleccionar({ pieza: sel.pieza, superficie: v })" />

                            <Message v-if="fueraDeDenticion" severity="warn" :closable="false" class="mb-3">Esta pieza no corresponde a la dentición actual; se muestra solo su historial.</Message>

                            <form v-if="puedeRegistrar && !fueraDeDenticion" class="space-y-2 mb-4" @submit.prevent="registrar">
                                <Message v-if="hForm.errors.general" severity="error">{{ hForm.errors.general }}</Message>
                                <Message v-if="estadoSel?.absent" severity="warn" :closable="false">La pieza figura ausente: corregí ese registro antes de agregar otros hallazgos.</Message>
                                <label for="h-tipo" class="block text-xs text-slate-500">Hallazgo {{ sel.superficie ? 'en la superficie' : 'de pieza completa' }}</label>
                                <Select input-id="h-tipo" v-model="hForm.finding_code" :options="hallazgosOpc" option-label="name" option-value="code" class="w-full" placeholder="Elegí un hallazgo">
                                    <template #option="{ option }">
                                        <span class="inline-block w-3 h-3 rounded-sm mr-2 align-middle" :style="{ background: option.color }" aria-hidden="true"></span>{{ option.name }}
                                    </template>
                                </Select>
                                <InputError :message="hForm.errors.finding_code" />
                                <label for="h-nota" class="block text-xs text-slate-500">Nota (opcional)</label>
                                <InputText id="h-nota" v-model="hForm.nota" class="w-full" maxlength="500" />
                                <Button type="submit" label="Registrar hallazgo" icon="pi pi-plus" class="w-full" :disabled="!hForm.finding_code" :loading="hForm.processing" />
                            </form>

                            <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-2">Historial de la pieza</h3>
                            <p v-if="!historialSel.length" class="text-sm text-slate-400">Sin registros.</p>
                            <ol v-else class="space-y-3">
                                <li v-for="r in historialSel" :key="r.id" class="border-l-4 pl-3" :style="{ borderColor: r.finding?.color ?? '#94a3b8' }">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-medium text-sm text-slate-700 dark:text-slate-200" :class="r.estado !== 'active' ? 'line-through opacity-70' : ''">{{ r.finding?.name }}</span>
                                        <span v-if="r.superficie" class="text-xs text-slate-500">{{ superficieLabel(r.superficie) }}</span>
                                        <Tag :value="ESTADO_REGISTRO[r.estado]?.label" :severity="ESTADO_REGISTRO[r.estado]?.severity" class="!text-[10px]" />
                                    </div>
                                    <p class="text-xs text-slate-400">{{ fecha(r.registrado) }} · {{ r.profesional?.nombre }}<span v-if="r.consulta_id"> · consulta #{{ r.consulta_id }}</span></p>
                                    <p v-if="r.nota" class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">{{ r.nota }}</p>
                                    <p v-if="r.estado === 'corrected'" class="text-xs text-amber-700 dark:text-amber-400 mt-0.5">Corregido {{ fecha(r.cerrado) }}: {{ r.motivo_cierre }}</p>
                                    <p v-if="r.estado === 'superseded'" class="text-xs text-slate-400 mt-0.5">Reemplazado {{ fecha(r.cerrado) }}</p>
                                    <div v-if="puedeRegistrar && r.estado === 'active'" class="flex flex-wrap gap-1 mt-1">
                                        <Button label="Diagnosticar" icon="pi pi-file-plus" text size="small" @click="abrirDiag(r)" />
                                        <Button v-if="r.es_autor" label="Corregir" icon="pi pi-undo" text size="small" severity="secondary" @click="abrirCorregir(r)" />
                                    </div>
                                </li>
                            </ol>
                        </template>
                    </section>
                </div>

                <!-- Historial cronológico completo -->
                <section class="mt-4 bg-white dark:bg-[#161B22] rounded-xl border border-slate-100 dark:border-[#1E2633] p-4 sm:p-5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wide">Historial completo ({{ registros.length }})</h2>
                        <Button :label="verTodo ? 'Ocultar' : 'Mostrar'" text size="small" :aria-expanded="verTodo" aria-controls="historial-completo" @click="verTodo = !verTodo" />
                    </div>
                    <div v-if="verTodo" id="historial-completo" class="overflow-x-auto mt-2">
                        <table class="w-full text-sm">
                            <thead class="text-xs text-slate-500 text-left">
                                <tr><th class="py-1 pr-3">Fecha</th><th class="pr-3">Pieza</th><th class="pr-3">Zona</th><th class="pr-3">Hallazgo</th><th class="pr-3">Estado</th><th>Profesional</th></tr>
                            </thead>
                            <tbody>
                                <tr v-for="r in registros" :key="r.id" class="border-t border-slate-100 dark:border-[#1E2633] text-slate-700 dark:text-slate-200">
                                    <td class="py-1.5 pr-3 font-mono text-xs whitespace-nowrap">{{ fecha(r.registrado) }}</td>
                                    <td class="pr-3"><button type="button" class="text-teal-600 dark:text-teal-400 hover:underline" @click="seleccionar({ pieza: r.pieza, superficie: null })">{{ r.pieza }}</button></td>
                                    <td class="pr-3 text-xs">{{ r.superficie ? superficieLabel(r.superficie) : 'Pieza' }}</td>
                                    <td class="pr-3">{{ r.finding?.name }}</td>
                                    <td class="pr-3"><Tag :value="ESTADO_REGISTRO[r.estado]?.label" :severity="ESTADO_REGISTRO[r.estado]?.severity" class="!text-[10px]" /></td>
                                    <td class="text-xs">{{ r.profesional?.nombre }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </template>
        </div>

        <Dialog v-model:visible="dlgCorregir" modal header="Corregir registro" class="w-full max-w-md" :draggable="false">
            <form class="space-y-3" @submit.prevent="corregir">
                <Message v-if="cForm.errors.general" severity="error">{{ cForm.errors.general }}</Message>
                <p class="text-sm text-slate-600 dark:text-slate-300">
                    {{ corrigiendo?.finding?.name }} en la pieza {{ corrigiendo?.pieza }}<span v-if="corrigiendo?.superficie"> ({{ superficieLabel(corrigiendo.superficie) }})</span>
                    deja de estar vigente y queda en el historial como corregido. Indicá el motivo.
                </p>
                <InputText v-model="cForm.motivo" class="w-full" maxlength="300" placeholder="Motivo de la corrección" aria-label="Motivo de la corrección" />
                <InputError :message="cForm.errors.motivo" />
                <div class="flex justify-end gap-2">
                    <Button label="Volver" severity="secondary" text @click="dlgCorregir = false" />
                    <Button type="submit" label="Corregir" :loading="cForm.processing" />
                </div>
            </form>
        </Dialog>

        <Dialog v-model:visible="dlgDiag" modal header="Nuevo diagnóstico" class="w-full max-w-md" :draggable="false">
            <form class="space-y-3" @submit.prevent="diagnosticar">
                <Message v-if="dForm.errors.general" severity="error">{{ dForm.errors.general }}</Message>
                <p class="text-sm text-slate-600 dark:text-slate-300">Vinculado al hallazgo de la pieza {{ diagnosticando?.pieza }}<span v-if="diagnosticando?.superficie"> ({{ superficieLabel(diagnosticando.superficie) }})</span>. Luego podés incluirlo en un plan de tratamiento.</p>
                <label for="d-desc" class="block text-xs text-slate-500">Diagnóstico *</label>
                <InputText id="d-desc" v-model="dForm.descripcion" class="w-full" maxlength="300" />
                <InputError :message="dForm.errors.descripcion" />
                <div class="flex justify-end gap-2">
                    <Button label="Volver" severity="secondary" text @click="dlgDiag = false" />
                    <Button type="submit" label="Registrar diagnóstico" icon="pi pi-check" :loading="dForm.processing" />
                </div>
            </form>
        </Dialog>
    </AuthenticatedLayout>
</template>

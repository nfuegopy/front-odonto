<script setup>
import { computed, ref } from "vue";
import { route } from "ziggy-js";
import { Head, Link, router, useForm, usePage } from "@inertiajs/vue3";
import Button from "primevue/button";
import Dialog from "primevue/dialog";
import InputNumber from "primevue/inputnumber";
import InputText from "primevue/inputtext";
import Message from "primevue/message";
import ProgressBar from "primevue/progressbar";
import Select from "primevue/select";
import Tag from "primevue/tag";
import Textarea from "primevue/textarea";
import { useFormLimpio } from "@/Composables/useFormLimpio";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import AppPageHeader from "@/Components/App/AppPageHeader.vue";
import AppEmptyState from "@/Components/App/AppEmptyState.vue";
import AppErrorState from "@/Components/App/AppErrorState.vue";
import AppHomeButton from "@/Components/App/AppHomeButton.vue";
import InputError from "@/Components/InputError.vue";
import {
    DIAG_STATUS, ITEM_STATUS, PLAN_STATUS, REQUIERE, SUPERFICIES, VERSION_EVENTO,
    editable, guaranies, requiereMotivo, subtotalItem, superficieLabel, ubicacion,
} from "@/Composables/useOdontograma";

// V6 — Diagnósticos, planes de tratamiento, presupuesto clínico en guaraníes (no es
// facturación) y seguimiento. La API calcula importes, versiona y decide quién modifica.
const props = defineProps({
    paciente: { type: Object, default: null },
    tratamientos: { type: Object, default: null },
    catalogo: { type: Array, default: () => [] },
    turnos: { type: Array, default: () => [] },
    consultaId: { type: Number, default: null },
    puedeEscribir: { type: Boolean, default: false },
    error: { type: String, default: null },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const accionError = computed(() => page.props.errors?.general ?? null);
const diagnosticos = computed(() => props.tratamientos?.diagnosticos ?? []);
const planes = computed(() => props.tratamientos?.planes ?? []);
const esProfesional = computed(() => !!props.tratamientos?.profesional_propio);
const puede = computed(() => props.puedeEscribir && esProfesional.value);
const fecha = (f) => (f ? f.fecha.split("-").reverse().join("/") : "");
const fechaHora = (f) => (f ? `${fecha(f)} ${f.hora}` : "");
const nombre = computed(() => [props.paciente?.nombre, props.paciente?.apellido].filter(Boolean).join(" ") || `Paciente #${props.paciente?.id ?? ""}`);
const diagActivos = computed(() => diagnosticos.value.filter((d) => d.status === "active").map((d) => ({ id: d.id, etiqueta: `${d.descripcion}${d.pieza ? ` · ${d.pieza}${d.superficie ? " " + d.superficie : ""}` : ""}` })));
const opts = (onOk) => ({ preserveScroll: true, preserveState: true, onSuccess: onOk });
const vivo = (i) => ["pending", "scheduled", "in_progress"].includes(i.status);
const enCurso = (p) => p.status === "accepted" || p.status === "in_progress";
const verVersiones = ref({});

// Un único diálogo abierto a la vez: su formulario muestra el error; si no, arriba.
const dlg = ref(null);
const cerrar = () => (dlg.value = null);

// --- Diagnósticos ---------------------------------------------------------------------
const diagForm = useFormLimpio({ descripcion: "", pieza: null, superficie: null, consulta_id: null });
const nuevoDiag = () => {
    diagForm.limpiar();
    dlg.value = "diag";
};
const guardarDiag = () =>
    diagForm
        .transform((d) => ({ descripcion: d.descripcion, pieza: d.pieza || undefined, superficie: d.pieza && d.superficie ? d.superficie : undefined, consulta_id: props.consultaId || undefined }))
        .post(route("clinica.pacientes.diagnosticos.store", props.paciente.id), opts(cerrar));
const resolverDiag = (d) => router.post(route("clinica.diagnosticos.estado", d.id), { status: "resolved" }, { preserveScroll: true, preserveState: true });
const anularDiagForm = useFormLimpio({ status: "voided", motivo: "" });
const anulandoDiag = ref(null);
const abrirAnularDiag = (d) => {
    anulandoDiag.value = d;
    anularDiagForm.limpiar();
    dlg.value = "anularDiag";
};
const anularDiag = () => anularDiagForm.post(route("clinica.diagnosticos.estado", anulandoDiag.value.id), opts(cerrar));

// --- Planes ---------------------------------------------------------------------------
const planForm = useFormLimpio({ titulo: "", observaciones: "" });
const nuevoPlan = () => {
    planForm.limpiar();
    dlg.value = "plan";
};
const guardarPlan = () => planForm.post(route("clinica.pacientes.planes.store", props.paciente.id), opts(cerrar));

const actual = ref(null); // plan del diálogo abierto
const editForm = useForm({ titulo: "", observaciones: "", motivo: "" });
const abrirEditar = (p) => {
    actual.value = p;
    editForm.clearErrors();
    Object.assign(editForm, { titulo: p.titulo, observaciones: p.observaciones ?? "", motivo: "" });
    dlg.value = "editar";
};
const guardarEditar = () => editForm.patch(route("clinica.planes.update", actual.value.id), opts(cerrar));

const descForm = useForm({ descuento: 0, descuento_motivo: "", motivo: "" });
const abrirDescuento = (p) => {
    actual.value = p;
    descForm.clearErrors();
    Object.assign(descForm, { descuento: p.descuento, descuento_motivo: p.descuento_motivo ?? "", motivo: "" });
    dlg.value = "descuento";
};
const guardarDescuento = () => descForm.transform((d) => ({ ...d, descuento: d.descuento ?? 0 })).patch(route("clinica.planes.update", actual.value.id), opts(cerrar));

const itemForm = useFormLimpio({ procedure_code: null, pieza: null, superficie: null, diagnostico_id: null, etapa: 1, orden: 1, precio_unitario: 0, cantidad: 1, fecha_prevista: "", notas: "", motivo: "" });
const procSel = computed(() => props.catalogo.find((c) => c.code === itemForm.procedure_code) ?? null);
const abrirItem = (p) => {
    actual.value = p;
    itemForm.limpiar();
    const vivos = p.items.filter((i) => i.status !== "cancelled");
    itemForm.etapa = vivos.length ? Math.max(...vivos.map((i) => i.etapa)) : 1;
    itemForm.orden = vivos.filter((i) => i.etapa === itemForm.etapa).length + 1;
    dlg.value = "item";
};
const elegirProc = (code) => {
    itemForm.procedure_code = code;
    const pr = props.catalogo.find((c) => c.code === code);
    if (pr) itemForm.precio_unitario = pr.default_price;
    if (pr?.requires === "none") Object.assign(itemForm, { pieza: null, superficie: null });
    if (pr?.requires === "tooth") itemForm.superficie = null;
};
const guardarItem = () =>
    itemForm
        .transform((d) => {
            const r = procSel.value?.requires;
            return {
                procedure_code: d.procedure_code,
                pieza: r !== "none" && d.pieza ? d.pieza : undefined,
                superficie: r === "surface" && d.superficie ? d.superficie : undefined,
                diagnostico_id: d.diagnostico_id || undefined,
                etapa: d.etapa || undefined,
                orden: d.orden || undefined,
                precio_unitario: d.precio_unitario ?? undefined,
                cantidad: d.cantidad || undefined,
                fecha_prevista: d.fecha_prevista || undefined,
                notas: d.notas || undefined,
                motivo: d.motivo || undefined,
            };
        })
        .post(route("clinica.planes.items.store", actual.value.id), opts(cerrar));

const proponer = (p) => router.post(route("clinica.planes.proponer", p.id), {}, { preserveScroll: true, preserveState: true });
const decForm = useFormLimpio({ decision: "accepted", nota: "" });
const abrirDecision = (p, decision) => {
    actual.value = p;
    decForm.limpiar();
    decForm.decision = decision;
    dlg.value = "decision";
};
const decidir = () => decForm.post(route("clinica.planes.decidir", actual.value.id), opts(cerrar));

// --- Motivo obligatorio: cancelar plan / cancelar procedimiento ------------------------
const motivoForm = useFormLimpio({ motivo: "" });
const motivoDe = ref(null); // { tipo: 'plan'|'item', id, texto }
const abrirMotivo = (tipo, obj) => {
    motivoDe.value = { tipo, id: obj.id, texto: tipo === "plan" ? `Se cancelan el plan "${obj.titulo}" y sus procedimientos pendientes.` : `Se cancela "${obj.procedimiento?.name}" (${ubicacion(obj)}).` };
    motivoForm.limpiar();
    dlg.value = "motivo";
};
const confirmarMotivo = () =>
    motivoForm.post(route(motivoDe.value.tipo === "plan" ? "clinica.planes.cancelar" : "clinica.plan-items.cancelar", motivoDe.value.id), opts(cerrar));

// --- Seguimiento de procedimientos ------------------------------------------------------
const progForm = useFormLimpio({ status: "scheduled", turno_id: null });
const itemActual = ref(null);
const precio = useFormLimpio({ precio_unitario: 0 });
function editarPrecio(item) {
    itemActual.value = item;
    precio.limpiar();
    precio.precio_unitario = item.precio_unitario;
    dlg.value = "precio";
}
const guardarPrecio = () => precio.post(route("clinica.plan-items.precio", itemActual.value.id), opts(cerrar));
const abrirProgramar = (i) => {
    itemActual.value = i;
    progForm.limpiar();
    progForm.turno_id = i.turno_id;
    dlg.value = "programar";
};
const programar = () => progForm.transform((d) => ({ status: "scheduled", turno_id: d.turno_id || undefined })).post(route("clinica.plan-items.estado", itemActual.value.id), opts(cerrar));
const iniciar = (i) => router.post(route("clinica.plan-items.estado", i.id), { status: "in_progress" }, { preserveScroll: true, preserveState: true });
const hechoForm = useFormLimpio({ consulta_id: null, notas: "" });
const abrirRealizado = (i) => {
    itemActual.value = i;
    hechoForm.limpiar();
    hechoForm.consulta_id = props.consultaId;
    dlg.value = "realizado";
};
const realizado = () => hechoForm.transform((d) => ({ consulta_id: d.consulta_id || undefined, notas: d.notas || undefined })).post(route("clinica.plan-items.completar", itemActual.value.id), opts(cerrar));
const turnoLabel = (id) => props.turnos.find((t) => t.id === id)?.etiqueta ?? `#${id}`;
</script>

<template>
    <Head :title="paciente ? `Tratamientos · ${nombre}` : 'Tratamientos'" />

    <AuthenticatedLayout>
        <div class="p-4 sm:p-8 max-w-7xl">
            <nav class="mb-3 flex flex-wrap gap-3 text-sm" aria-label="Secciones del paciente">
                <Link :href="route('clinica.pacientes.index')" class="font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline"><i class="pi pi-arrow-left text-xs mr-1" aria-hidden="true"></i>Pacientes</Link>
                <template v-if="paciente">
                    <Link :href="route('clinica.pacientes.show', paciente.id)" class="font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline">Datos del paciente</Link>
                    <Link :href="route('clinica.pacientes.ficha', paciente.id)" class="font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline">Ficha clínica</Link>
                    <Link :href="route('clinica.pacientes.odontograma', paciente.id)" class="font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline">Odontograma</Link>
                </template>
            </nav>

            <AppErrorState v-if="error" :kind="error" class="odonto-card"
                :message="error === 'forbidden' ? 'Los tratamientos son solo para profesionales con permiso clínico.' : (error === 'not_found' ? 'El paciente no existe en esta clínica.' : '')" />

            <template v-else-if="tratamientos">
                <AppPageHeader :title="nombre" :subtitle="`Diagnósticos y tratamientos${paciente?.numero_ficha ? ' · Ficha N.º ' + paciente.numero_ficha : ''}`" icon="pi pi-list-check">
                    <template #actions>
                        <AppHomeButton />
                        <Button v-if="puede" label="Nuevo plan" icon="pi pi-plus" @click="nuevoPlan" />
                    </template>
                </AppPageHeader>

                <Message v-if="flashSuccess" severity="success" class="mb-4">{{ flashSuccess }}</Message>
                <Message v-if="accionError && !dlg" severity="error" class="mb-4">{{ accionError }}</Message>
                <Message v-if="consultaId" severity="info" class="mb-4" :closable="false">Los diagnósticos y procedimientos realizados se vinculan a la consulta en curso (#{{ consultaId }}).</Message>
                <Message v-if="puedeEscribir && !esProfesional" severity="info" class="mb-4" :closable="false">Para registrar diagnósticos o tratamientos tu cuenta debe estar vinculada a una ficha profesional activa.</Message>

                <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
                    <!-- Diagnósticos -->
                    <section class="odonto-card p-4 sm:p-5 h-fit">
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-sm font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wide">Diagnósticos</h2>
                            <Button v-if="puede" icon="pi pi-plus" text rounded size="small" aria-label="Nuevo diagnóstico" v-tooltip.top="'Nuevo diagnóstico'" @click="nuevoDiag" />
                        </div>
                        <p v-if="!diagnosticos.length" class="text-sm text-slate-400">Sin diagnósticos. También podés crearlos desde un hallazgo del odontograma.</p>
                        <ul v-else class="space-y-3">
                            <li v-for="d in diagnosticos" :key="d.id" class="text-sm">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-medium text-slate-700 dark:text-slate-200" :class="d.status === 'voided' ? 'line-through opacity-70' : ''">{{ d.descripcion }}</span>
                                    <Tag :value="DIAG_STATUS[d.status]?.label" :severity="DIAG_STATUS[d.status]?.severity" class="!text-[10px]" />
                                </div>
                                <p class="text-xs text-slate-400">
                                    {{ d.pieza ? `Pieza ${d.pieza}${d.superficie ? ' · ' + superficieLabel(d.superficie) : ''}` : 'General' }} · {{ fecha(d.creado) }} · {{ d.profesional?.nombre }}
                                    <span v-if="d.odontograma_registro_id"> · desde odontograma</span>
                                </p>
                                <p v-if="d.status_reason" class="text-xs text-slate-500">{{ d.status_reason }}</p>
                                <div v-if="puede && d.es_autor && d.status === 'active'" class="flex gap-1 mt-1">
                                    <Button label="Resolver" icon="pi pi-check" text size="small" @click="resolverDiag(d)" />
                                    <Button label="Anular" icon="pi pi-ban" text size="small" severity="secondary" @click="abrirAnularDiag(d)" />
                                </div>
                            </li>
                        </ul>
                    </section>

                    <!-- Planes -->
                    <div class="xl:col-span-2 space-y-4">
                        <AppEmptyState v-if="!planes.length" icon="pi pi-list-check" title="Sin planes de tratamiento" class="odonto-card"
                            :message="puede ? 'Creá un plan, agregá procedimientos y proponelo al paciente.' : ''" />
                        <article v-for="p in planes" :key="p.id" class="odonto-card p-4 sm:p-5" :aria-labelledby="`plan-${p.id}`">
                            <header class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 :id="`plan-${p.id}`" class="text-base font-semibold text-slate-700 dark:text-slate-100">{{ p.titulo }}</h2>
                                        <Tag :value="PLAN_STATUS[p.status]?.label" :severity="PLAN_STATUS[p.status]?.severity" />
                                        <span class="text-xs text-slate-400">versión {{ p.version }}</span>
                                        <a :href="route('clinica.planes.imprimir', [paciente.id, p.id])" target="_blank" rel="noopener noreferrer" class="text-sm underline">Imprimir / PDF</a>
                                    </div>
                                    <p class="text-xs text-slate-400 mt-0.5">Responsable: {{ p.profesional?.nombre }} · creado {{ fecha(p.creado) }}<span v-if="p.decision"> · decisión {{ fecha(p.decision) }}</span></p>
                                    <p v-if="p.decision_nota" class="text-xs text-slate-500">Nota del paciente: {{ p.decision_nota }}</p>
                                    <p v-if="p.observaciones" class="text-sm text-slate-600 dark:text-slate-300 mt-1 whitespace-pre-line">{{ p.observaciones }}</p>
                                </div>
                                <div v-if="puede && p.es_responsable" class="flex flex-wrap gap-1">
                                    <Button v-if="editable(p)" label="Procedimiento" icon="pi pi-plus" size="small" outlined @click="abrirItem(p)" />
                                    <Button v-if="p.status === 'draft'" label="Proponer" icon="pi pi-send" size="small" @click="proponer(p)" />
                                    <template v-if="p.status === 'proposed'">
                                        <Button label="Aceptado" icon="pi pi-thumbs-up" size="small" severity="success" @click="abrirDecision(p, 'accepted')" />
                                        <Button label="Rechazado" icon="pi pi-thumbs-down" size="small" severity="danger" outlined @click="abrirDecision(p, 'rejected')" />
                                    </template>
                                    <Button v-if="editable(p)" icon="pi pi-pencil" size="small" text aria-label="Editar plan" v-tooltip.top="'Editar plan'" @click="abrirEditar(p)" />
                                    <Button v-if="!['completed', 'cancelled', 'rejected'].includes(p.status)" icon="pi pi-times-circle" size="small" text severity="secondary" aria-label="Cancelar plan" v-tooltip.top="'Cancelar plan'" @click="abrirMotivo('plan', p)" />
                                </div>
                            </header>

                            <div v-if="p.progreso.total" class="mt-3">
                                <div class="flex justify-between text-xs text-slate-500 mb-1"><span>Progreso</span><span>{{ p.progreso.realizados }} de {{ p.progreso.total }} realizados</span></div>
                                <ProgressBar :value="Math.round((p.progreso.realizados / p.progreso.total) * 100)" :show-value="false" style="height: 6px" :aria-label="`Progreso: ${p.progreso.realizados} de ${p.progreso.total}`" />
                            </div>

                            <div class="relative overflow-x-auto mt-3">
                                <table class="w-full text-sm min-w-[720px]">
                                    <thead class="text-xs text-slate-500 text-left">
                                        <tr>
                                            <th class="py-1 pr-2">Etapa</th><th class="pr-2">Procedimiento</th><th class="pr-2">Ubicación</th>
                                            <th class="pr-2 text-right">Precio</th><th class="pr-2 text-right">Cant.</th><th class="pr-2 text-right">Subtotal</th>
                                            <th class="pr-2">Estado</th><th class="pr-2">Fecha</th><th><span class="sr-only">Acciones</span></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-if="!p.items.length"><td colspan="9" class="py-3 text-center text-slate-400">Sin procedimientos.</td></tr>
                                        <tr v-for="i in p.items" :key="i.id" class="border-t border-[var(--odonto-border)] text-odonto-deep dark:text-slate-200 align-top" :class="i.status === 'cancelled' ? 'opacity-60' : ''">
                                            <td class="py-1.5 pr-2 text-xs text-slate-500 whitespace-nowrap">{{ i.etapa }}.{{ i.orden }}</td>
                                            <td class="pr-2">
                                                <span :class="i.status === 'cancelled' ? 'line-through' : ''">{{ i.procedimiento?.name }}</span>
                                                <p v-if="i.notas" class="text-xs text-slate-500">{{ i.notas }}</p>
                                                <p v-if="i.cancel_reason" class="text-xs text-slate-500">Cancelado: {{ i.cancel_reason }}</p>
                                            </td>
                                            <td class="pr-2 text-xs whitespace-nowrap">{{ ubicacion(i) }}</td>
                                            <td class="pr-2 text-right whitespace-nowrap">{{ guaranies(i.precio_unitario) }}
                                                <Button v-if="puede && p.es_responsable && p.status === 'draft' && ['pending','scheduled'].includes(i.status)" icon="pi pi-pencil" text rounded size="small" aria-label="Modificar precio" @click="editarPrecio(i)" />
                                            </td>
                                            <td class="pr-2 text-right">{{ i.cantidad }}</td>
                                            <td class="pr-2 text-right whitespace-nowrap">{{ guaranies(i.subtotal) }}</td>
                                            <td class="pr-2"><Tag :value="ITEM_STATUS[i.status]?.label" :severity="ITEM_STATUS[i.status]?.severity" class="!text-[10px]" /></td>
                                            <td class="pr-2 text-xs whitespace-nowrap">
                                                <template v-if="i.status === 'done'">{{ fechaHora(i.realizado) }}<br /><span class="text-slate-400">{{ i.realizado_por }}</span></template>
                                                <template v-else>
                                                    <span v-if="i.turno_id">Turno {{ turnoLabel(i.turno_id) }}</span>
                                                    <span v-else-if="i.fecha_prevista" class="text-slate-500">Previsto {{ i.fecha_prevista.split('-').reverse().join('/') }}</span>
                                                </template>
                                            </td>
                                            <td class="text-right whitespace-nowrap">
                                                <template v-if="puede && vivo(i)">
                                                    <template v-if="enCurso(p)">
                                                        <Button icon="pi pi-calendar" text rounded size="small" aria-label="Programar" v-tooltip.top="'Programar'" @click="abrirProgramar(i)" />
                                                        <Button v-if="i.status !== 'in_progress'" icon="pi pi-play" text rounded size="small" aria-label="Iniciar" v-tooltip.top="'Iniciar'" @click="iniciar(i)" />
                                                        <Button icon="pi pi-check-circle" text rounded size="small" severity="success" aria-label="Marcar realizado" v-tooltip.top="'Marcar realizado'" @click="abrirRealizado(i)" />
                                                    </template>
                                                    <Button v-if="p.es_responsable && editable(p)" icon="pi pi-ban" text rounded size="small" severity="secondary" aria-label="Cancelar procedimiento" v-tooltip.top="'Cancelar procedimiento'" @click="abrirMotivo('item', i)" />
                                                </template>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Presupuesto -->
                            <dl class="mt-3 ml-auto max-w-xs text-sm space-y-1">
                                <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd class="text-slate-700 dark:text-slate-200">{{ guaranies(p.subtotal) }}</dd></div>
                                <div class="flex justify-between items-center">
                                    <dt class="text-slate-500">Descuento
                                        <Button v-if="puede && p.es_responsable && editable(p)" icon="pi pi-pencil" text rounded size="small" class="!w-6 !h-6" aria-label="Editar descuento" @click="abrirDescuento(p)" />
                                    </dt>
                                    <dd class="text-slate-700 dark:text-slate-200">− {{ guaranies(p.descuento) }}</dd>
                                </div>
                                <p v-if="p.descuento_motivo" class="text-xs text-slate-400 text-right">{{ p.descuento_motivo }}</p>
                                <div class="flex justify-between border-t border-slate-200 dark:border-[#263041] pt-1 font-semibold"><dt class="text-slate-600 dark:text-slate-300">Total ({{ p.moneda }})</dt><dd class="text-slate-800 dark:text-slate-100">{{ guaranies(p.total) }}</dd></div>
                                <p class="text-[11px] text-slate-400 text-right">Presupuesto clínico. No es una factura.</p>
                            </dl>

                            <div v-if="p.versiones.length" class="mt-2">
                                <Button :label="verVersiones[p.id] ? 'Ocultar versiones' : `Versiones (${p.versiones.length})`" text size="small" :aria-expanded="!!verVersiones[p.id]" @click="verVersiones[p.id] = !verVersiones[p.id]" />
                                <ol v-if="verVersiones[p.id]" class="mt-1 space-y-1 text-xs text-slate-600 dark:text-slate-300">
                                    <li v-for="v in p.versiones" :key="v.version">v{{ v.version }} · {{ VERSION_EVENTO[v.evento] ?? v.evento }} · {{ fechaHora(v.creado) }} · total {{ guaranies(v.total) }}<span v-if="v.motivo" class="text-slate-400"> · {{ v.motivo }}</span></li>
                                </ol>
                            </div>
                        </article>
                    </div>
                </div>
            </template>
        </div>

        <!-- Diálogos -->
        <Dialog :visible="dlg === 'diag'" modal header="Nuevo diagnóstico" class="w-full max-w-md" :draggable="false" @update:visible="cerrar">
            <form class="space-y-3" @submit.prevent="guardarDiag">
                <Message v-if="diagForm.errors.general" severity="error">{{ diagForm.errors.general }}</Message>
                <label for="dg-desc" class="block text-xs text-slate-500">Diagnóstico *</label>
                <InputText id="dg-desc" v-model="diagForm.descripcion" class="w-full" maxlength="300" />
                <InputError :message="diagForm.errors.descripcion" />
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="dg-pieza" class="block text-xs text-slate-500">Pieza (FDI)</label>
                        <InputNumber fluid input-id="dg-pieza" v-model="diagForm.pieza" :min="11" :max="85" :use-grouping="false" class="w-full" placeholder="General" />
                        <InputError :message="diagForm.errors.pieza" />
                    </div>
                    <div>
                        <label for="dg-sup" class="block text-xs text-slate-500">Superficie</label>
                        <Select input-id="dg-sup" v-model="diagForm.superficie" :options="SUPERFICIES" option-label="label" option-value="value" class="w-full" show-clear :disabled="!diagForm.pieza" placeholder="—" />
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <Button label="Volver" severity="secondary" text @click="cerrar" />
                    <Button type="submit" label="Registrar" icon="pi pi-check" :loading="diagForm.processing" />
                </div>
            </form>
        </Dialog>

        <Dialog :visible="dlg === 'anularDiag'" modal header="Anular diagnóstico" class="w-full max-w-md" :draggable="false" @update:visible="cerrar">
            <form class="space-y-3" @submit.prevent="anularDiag">
                <Message v-if="anularDiagForm.errors.general" severity="error">{{ anularDiagForm.errors.general }}</Message>
                <p class="text-sm text-slate-600 dark:text-slate-300">"{{ anulandoDiag?.descripcion }}" queda en el historial como anulado.</p>
                <InputText v-model="anularDiagForm.motivo" class="w-full" maxlength="300" placeholder="Motivo" aria-label="Motivo de la anulación" />
                <InputError :message="anularDiagForm.errors.motivo" />
                <div class="flex justify-end gap-2">
                    <Button label="Volver" severity="secondary" text @click="cerrar" />
                    <Button type="submit" label="Anular" severity="danger" :loading="anularDiagForm.processing" />
                </div>
            </form>
        </Dialog>

        <Dialog :visible="dlg === 'plan'" modal header="Nuevo plan de tratamiento" class="w-full max-w-lg" :draggable="false" @update:visible="cerrar">
            <form class="space-y-3" @submit.prevent="guardarPlan">
                <Message v-if="planForm.errors.general" severity="error">{{ planForm.errors.general }}</Message>
                <label for="pl-tit" class="block text-xs text-slate-500">Título *</label>
                <InputText id="pl-tit" v-model="planForm.titulo" class="w-full" maxlength="150" placeholder="Ej.: Rehabilitación sector posterior" />
                <InputError :message="planForm.errors.titulo" />
                <label for="pl-obs" class="block text-xs text-slate-500">Observaciones</label>
                <Textarea id="pl-obs" v-model="planForm.observaciones" rows="3" class="w-full" maxlength="5000" />
                <p class="text-xs text-slate-400">Se crea como borrador. Vos quedás como profesional responsable.</p>
                <div class="flex justify-end gap-2">
                    <Button label="Volver" severity="secondary" text @click="cerrar" />
                    <Button type="submit" label="Crear plan" icon="pi pi-check" :loading="planForm.processing" />
                </div>
            </form>
        </Dialog>

        <Dialog :visible="dlg === 'editar'" modal header="Editar plan" class="w-full max-w-lg" :draggable="false" @update:visible="cerrar">
            <form class="space-y-3" @submit.prevent="guardarEditar">
                <Message v-if="editForm.errors.general" severity="error">{{ editForm.errors.general }}</Message>
                <label for="ed-tit" class="block text-xs text-slate-500">Título *</label>
                <InputText id="ed-tit" v-model="editForm.titulo" class="w-full" maxlength="150" />
                <InputError :message="editForm.errors.titulo" />
                <label for="ed-obs" class="block text-xs text-slate-500">Observaciones</label>
                <Textarea id="ed-obs" v-model="editForm.observaciones" rows="3" class="w-full" maxlength="5000" />
                <template v-if="requiereMotivo(actual)">
                    <label for="ed-mot" class="block text-xs text-slate-500">Motivo del cambio * (plan ya aceptado)</label>
                    <InputText id="ed-mot" v-model="editForm.motivo" class="w-full" maxlength="300" />
                </template>
                <p v-else-if="actual?.status === 'proposed'" class="text-xs text-amber-600">Modificar un plan propuesto lo devuelve a borrador.</p>
                <div class="flex justify-end gap-2">
                    <Button label="Volver" severity="secondary" text @click="cerrar" />
                    <Button type="submit" label="Guardar" icon="pi pi-check" :loading="editForm.processing" />
                </div>
            </form>
        </Dialog>

        <Dialog :visible="dlg === 'descuento'" modal header="Descuento autorizado" class="w-full max-w-md" :draggable="false" @update:visible="cerrar">
            <form class="space-y-3" @submit.prevent="guardarDescuento">
                <Message v-if="descForm.errors.general" severity="error">{{ descForm.errors.general }}</Message>
                <p class="text-sm text-slate-600 dark:text-slate-300">Subtotal: {{ guaranies(actual?.subtotal) }}. El descuento no puede superarlo y requiere motivo.</p>
                <label for="ds-monto" class="block text-xs text-slate-500">Descuento (₲)</label>
                <InputNumber fluid input-id="ds-monto" v-model="descForm.descuento" :min="0" :max="actual?.subtotal ?? 0" locale="es-PY" :max-fraction-digits="0" class="w-full" />
                <InputError :message="descForm.errors.descuento" />
                <label for="ds-mot" class="block text-xs text-slate-500">Motivo del descuento</label>
                <InputText id="ds-mot" v-model="descForm.descuento_motivo" class="w-full" maxlength="300" />
                <template v-if="requiereMotivo(actual)">
                    <label for="ds-cam" class="block text-xs text-slate-500">Motivo del cambio * (plan ya aceptado)</label>
                    <InputText id="ds-cam" v-model="descForm.motivo" class="w-full" maxlength="300" />
                </template>
                <p class="text-sm font-medium text-slate-700 dark:text-slate-200">Total: {{ guaranies((actual?.subtotal ?? 0) - (descForm.descuento ?? 0)) }}</p>
                <div class="flex justify-end gap-2">
                    <Button label="Volver" severity="secondary" text @click="cerrar" />
                    <Button type="submit" label="Guardar" icon="pi pi-check" :loading="descForm.processing" />
                </div>
            </form>
        </Dialog>

        <Dialog :visible="dlg === 'precio'" modal header="Modificar precio del borrador" @update:visible="cerrar">
            <form class="space-y-3" @submit.prevent="guardarPrecio">
                <label for="precio-item" class="block">{{ itemActual?.procedimiento?.name }} · Precio unitario (Gs.)</label>
                <InputNumber input-id="precio-item" v-model="precio.precio_unitario" :min="0" :max="999999999999" :max-fraction-digits="0" locale="es-PY" />
                <InputError :message="precio.errors.precio_unitario || precio.errors.general" />
                <Button type="submit" label="Guardar precio" :disabled="precio.precio_unitario == null" :loading="precio.processing" />
            </form>
        </Dialog>
        <Dialog :visible="dlg === 'item'" modal header="Agregar procedimiento" class="w-full max-w-2xl" :draggable="false" @update:visible="cerrar">
            <form class="space-y-3" @submit.prevent="guardarItem">
                <Message v-if="itemForm.errors.general" severity="error">{{ itemForm.errors.general }}</Message>
                <div>
                    <label for="it-proc" class="block text-xs text-slate-500">Procedimiento *</label>
                    <Select input-id="it-proc" :model-value="itemForm.procedure_code" :options="catalogo" option-label="name" option-value="code" class="w-full" filter placeholder="Elegí del catálogo" @update:model-value="elegirProc">
                        <template #option="{ option }">{{ option.name }} <span class="text-xs text-slate-400 ml-1">{{ option.source === 'custom' ? 'Propio' : 'Global' }} · {{ REQUIERE[option.requires] }} · sugerido {{ guaranies(option.default_price) }}</span></template>
                    </Select>
                    <InputError :message="itemForm.errors.procedure_code" />
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <div v-if="procSel && procSel.requires !== 'none'">
                        <label for="it-pieza" class="block text-xs text-slate-500">Pieza (FDI) *</label>
                        <InputNumber fluid input-id="it-pieza" v-model="itemForm.pieza" :min="11" :max="85" :use-grouping="false" class="w-full" />
                        <InputError :message="itemForm.errors.pieza" />
                    </div>
                    <div v-if="procSel?.requires === 'surface'">
                        <label for="it-sup" class="block text-xs text-slate-500">Superficie *</label>
                        <Select input-id="it-sup" v-model="itemForm.superficie" :options="SUPERFICIES" option-label="label" option-value="value" class="w-full" />
                    </div>
                    <div>
                        <label for="it-etapa" class="block text-xs text-slate-500">Etapa</label>
                        <InputNumber fluid input-id="it-etapa" v-model="itemForm.etapa" :min="1" :max="20" class="w-full" />
                    </div>
                    <div>
                        <label for="it-orden" class="block text-xs text-slate-500">Orden</label>
                        <InputNumber fluid input-id="it-orden" v-model="itemForm.orden" :min="1" :max="999" class="w-full" />
                    </div>
                </div>
                <div v-if="diagActivos.length">
                    <label for="it-diag" class="block text-xs text-slate-500">Diagnóstico que trata</label>
                    <Select input-id="it-diag" v-model="itemForm.diagnostico_id" :options="diagActivos" option-label="etiqueta" option-value="id" class="w-full" show-clear placeholder="Sin diagnóstico vinculado" />
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    <div>
                        <label for="it-precio" class="block text-xs text-slate-500">Precio unitario (₲)</label>
                        <InputNumber fluid input-id="it-precio" v-model="itemForm.precio_unitario" :min="0" locale="es-PY" :max-fraction-digits="0" class="w-full" />
                        <InputError :message="itemForm.errors.precio_unitario" />
                        <p class="text-[11px] text-slate-400 mt-0.5">Precio sugerido del catálogo: ajustalo a la tarifa de la clínica.</p>
                    </div>
                    <div>
                        <label for="it-cant" class="block text-xs text-slate-500">Cantidad</label>
                        <InputNumber fluid input-id="it-cant" v-model="itemForm.cantidad" :min="1" :max="99" class="w-full" />
                    </div>
                    <div>
                        <label for="it-fecha" class="block text-xs text-slate-500">Fecha prevista</label>
                        <InputText id="it-fecha" v-model="itemForm.fecha_prevista" type="date" class="w-full" />
                        <InputError :message="itemForm.errors.fecha_prevista" />
                    </div>
                </div>
                <label for="it-notas" class="block text-xs text-slate-500">Notas</label>
                <InputText id="it-notas" v-model="itemForm.notas" class="w-full" maxlength="2000" />
                <template v-if="requiereMotivo(actual)">
                    <label for="it-mot" class="block text-xs text-slate-500">Motivo del cambio * (plan ya aceptado: se guarda una nueva versión)</label>
                    <InputText id="it-mot" v-model="itemForm.motivo" class="w-full" maxlength="300" />
                </template>
                <p v-else-if="actual?.status === 'proposed'" class="text-xs text-amber-600">Agregar un procedimiento devuelve el plan propuesto a borrador.</p>
                <p class="text-sm text-slate-700 dark:text-slate-200">Subtotal: <strong>{{ guaranies(subtotalItem(itemForm.precio_unitario, itemForm.cantidad)) }}</strong></p>
                <div class="flex justify-end gap-2">
                    <Button label="Volver" severity="secondary" text @click="cerrar" />
                    <Button type="submit" label="Agregar" icon="pi pi-check" :disabled="!itemForm.procedure_code" :loading="itemForm.processing" />
                </div>
            </form>
        </Dialog>

        <Dialog :visible="dlg === 'decision'" modal :header="decForm.decision === 'accepted' ? 'Registrar aceptación' : 'Registrar rechazo'" class="w-full max-w-md" :draggable="false" @update:visible="cerrar">
            <form class="space-y-3" @submit.prevent="decidir">
                <Message v-if="decForm.errors.general" severity="error">{{ decForm.errors.general }}</Message>
                <p class="text-sm text-slate-600 dark:text-slate-300">"{{ actual?.titulo }}" por {{ guaranies(actual?.total) }}. Se guarda la versión del plan con esta decisión.</p>
                <InputText v-model="decForm.nota" class="w-full" maxlength="300" placeholder="Nota (opcional)" aria-label="Nota de la decisión" />
                <div class="flex justify-end gap-2">
                    <Button label="Volver" severity="secondary" text @click="cerrar" />
                    <Button type="submit" :label="decForm.decision === 'accepted' ? 'Aceptado por el paciente' : 'Rechazado por el paciente'" :severity="decForm.decision === 'accepted' ? 'success' : 'danger'" :loading="decForm.processing" />
                </div>
            </form>
        </Dialog>

        <Dialog :visible="dlg === 'motivo'" modal header="Indicá el motivo" class="w-full max-w-md" :draggable="false" @update:visible="cerrar">
            <form class="space-y-3" @submit.prevent="confirmarMotivo">
                <Message v-if="motivoForm.errors.general" severity="error">{{ motivoForm.errors.general }}</Message>
                <p class="text-sm text-slate-600 dark:text-slate-300">{{ motivoDe?.texto }} Queda en el historial.</p>
                <InputText v-model="motivoForm.motivo" class="w-full" maxlength="300" placeholder="Motivo" aria-label="Motivo" />
                <InputError :message="motivoForm.errors.motivo" />
                <div class="flex justify-end gap-2">
                    <Button label="Volver" severity="secondary" text @click="cerrar" />
                    <Button type="submit" label="Confirmar" severity="danger" :loading="motivoForm.processing" />
                </div>
            </form>
        </Dialog>

        <Dialog :visible="dlg === 'programar'" modal header="Programar procedimiento" class="w-full max-w-md" :draggable="false" @update:visible="cerrar">
            <form class="space-y-3" @submit.prevent="programar">
                <Message v-if="progForm.errors.general" severity="error">{{ progForm.errors.general }}</Message>
                <p class="text-sm text-slate-600 dark:text-slate-300">{{ itemActual?.procedimiento?.name }} ({{ ubicacion(itemActual) }})</p>
                <label for="pg-turno" class="block text-xs text-slate-500">Turno del paciente (próximas 6 semanas)</label>
                <Select input-id="pg-turno" v-model="progForm.turno_id" :options="turnos" option-label="etiqueta" option-value="id" class="w-full" show-clear placeholder="Sin turno vinculado" />
                <p v-if="!turnos.length" class="text-xs text-slate-400">No hay turnos próximos del paciente. Podés programarlo sin turno y agendarlo después.</p>
                <div class="flex justify-end gap-2">
                    <Button label="Volver" severity="secondary" text @click="cerrar" />
                    <Button type="submit" label="Programar" icon="pi pi-calendar" :loading="progForm.processing" />
                </div>
            </form>
        </Dialog>

        <Dialog :visible="dlg === 'realizado'" modal header="Marcar como realizado" class="w-full max-w-md" :draggable="false" @update:visible="cerrar">
            <form class="space-y-3" @submit.prevent="realizado">
                <Message v-if="hechoForm.errors.general" severity="error">{{ hechoForm.errors.general }}</Message>
                <p class="text-sm text-slate-600 dark:text-slate-300">{{ itemActual?.procedimiento?.name }} ({{ ubicacion(itemActual) }}). Se registra con tu ficha profesional y la fecha de hoy; si deja un hallazgo, el odontograma se actualiza sin borrar el anterior.</p>
                <p v-if="consultaId" class="text-xs text-slate-500">Se vincula a la consulta #{{ consultaId }}.</p>
                <label for="rz-notas" class="block text-xs text-slate-500">Notas</label>
                <InputText id="rz-notas" v-model="hechoForm.notas" class="w-full" maxlength="2000" />
                <div class="flex justify-end gap-2">
                    <Button label="Volver" severity="secondary" text @click="cerrar" />
                    <Button type="submit" label="Realizado" icon="pi pi-check" severity="success" :loading="hechoForm.processing" />
                </div>
            </form>
        </Dialog>
    </AuthenticatedLayout>
</template>

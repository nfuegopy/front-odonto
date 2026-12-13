<script setup>
import { computed, ref, watch } from "vue";
import { route } from "ziggy-js";
import axios from "axios";
import Button from "primevue/button";
import InputText from "primevue/inputtext";
import Tag from "primevue/tag";

/**
 * Selector reutilizable de persona de clínica (pacientes, profesionales y empleados).
 * - Consulta únicamente `GET /clinic/personas/candidates` (aislado a la clínica actual).
 * - Muestra los roles que ya tiene cada coincidencia (Paciente, Profesional, Empleado).
 * - Nunca fusiona automáticamente coincidencias por nombre: exige confirmación explícita.
 */
const modelValue = defineModel({ type: Number, default: null });
const props = defineProps({
    /** Campo bloqueante para evitar duplicar un rol ya asignado: paciente_id | profesional_id | empleado_id */
    excludeRoleField: { type: String, default: null },
    excludeRoleLabel: { type: String, default: "Ya tiene este rol" },
    /** Datos reactivos opcionales del formulario para sugerir coincidencias automáticas */
    nombre: { type: String, default: "" },
    apellido: { type: String, default: "" },
    documentoNumero: { type: String, default: "" },
    fechaNacimiento: { type: String, default: "" },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(["selected"]);

const busqueda = ref("");
const candidatos = ref([]);
const buscando = ref(false);
const errorBusqueda = ref(false);
const sinResultadosBuscados = ref(false);
const pendienteConfirmar = ref(null);
const personaElegida = ref(null);

let timer = null;
let activeController = null;
let requestSeq = 0;

const buscar = async (params) => {
    const clean = Object.fromEntries(
        Object.entries(params).filter(([, v]) => typeof v === "string" && v.trim() !== "")
    );
    const hasQ = typeof clean.q === "string" && clean.q.trim().length >= 2;
    if (
        !hasQ &&
        !clean.documento_numero &&
        !(clean.nombre && clean.apellido) &&
        !(clean.apellido && clean.fecha_nacimiento)
    ) {
        candidatos.value = [];
        errorBusqueda.value = false;
        sinResultadosBuscados.value = false;
        return;
    }
    if (activeController) {
        activeController.abort();
        activeController = null;
    }
    const seq = ++requestSeq;
    const controller = new AbortController();
    activeController = controller;

    buscando.value = true;
    errorBusqueda.value = false;
    sinResultadosBuscados.value = false;
    try {
        const { data } = await axios.get(route("clinica.pacientes.candidatos"), {
            params: clean,
            signal: controller.signal,
        });
        if (seq !== requestSeq) return;
        candidatos.value = Array.isArray(data) ? data : [];
        sinResultadosBuscados.value = candidatos.value.length === 0;
    } catch (err) {
        if (axios.isCancel?.(err) || err?.code === "ERR_CANCELED" || seq !== requestSeq) {
            return;
        }
        candidatos.value = [];
        errorBusqueda.value = true;
        sinResultadosBuscados.value = false;
    } finally {
        if (seq === requestSeq) {
            buscando.value = false;
            activeController = null;
        }
    }
};

// Búsqueda reactiva mientras se completa el formulario de alta
watch(
    () => [props.nombre, props.apellido, props.documentoNumero, props.fechaNacimiento],
    () => {
        if (props.disabled || modelValue.value) return;
        clearTimeout(timer);
        timer = setTimeout(() => {
            buscar({
                nombre: props.nombre,
                apellido: props.apellido,
                documento_numero: props.documentoNumero,
                fecha_nacimiento: props.fechaNacimiento,
            });
        }, 600);
    }
);

// Búsqueda manual explícita (documento, apellido o nombre compuesto mediante `q`)
const buscarManual = () => {
    const q = busqueda.value.trim();
    if (q.length < 2) {
        candidatos.value = [];
        errorBusqueda.value = false;
        sinResultadosBuscados.value = false;
        return;
    }
    clearTimeout(timer);
    buscar({ q });
};

const yaTieneRol = (c) =>
    props.excludeRoleField && Boolean(c[props.excludeRoleField]);

const solicitarConfirmacion = (c) => {
    if (yaTieneRol(c)) return;
    pendienteConfirmar.value = c;
};

const confirmarVinculacion = () => {
    const c = pendienteConfirmar.value;
    if (!c) return;
    personaElegida.value = c;
    modelValue.value = c.id;
    pendienteConfirmar.value = null;
    emit("selected", c);
};

const cancelarSeleccion = () => {
    modelValue.value = null;
    personaElegida.value = null;
    pendienteConfirmar.value = null;
    emit("selected", null);
};

const rolesDe = (c) => {
    const roles = [];
    if (c.paciente_id) roles.push({ label: "Paciente", severity: "info" });
    if (c.profesional_id) roles.push({ label: "Profesional", severity: "success" });
    if (c.empleado_id) roles.push({ label: "Empleado", severity: "warn" });
    return roles;
};

const hayResultados = computed(() => candidatos.value.length > 0 && !modelValue.value);
</script>

<template>
    <div class="space-y-3">
        <!-- Persona confirmada y vinculada -->
        <div
            v-if="modelValue && personaElegida"
            class="rounded-xl border border-odonto-mint-border bg-odonto-mint dark:bg-[#137E81]/20 p-3.5 flex flex-wrap items-center gap-3"
            role="status"
        >
            <span class="w-9 h-9 rounded-lg bg-odonto-primary text-white flex items-center justify-center flex-shrink-0">
                <i class="pi pi-link text-sm" aria-hidden="true"></i>
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-odonto-deep dark:text-slate-100">
                    Reutilizando persona: {{ personaElegida.nombre }} {{ personaElegida.apellido }}
                </p>
                <p class="text-xs text-odonto-muted dark:text-slate-300 tabular-nums">
                    <span v-if="personaElegida.documento_numero">{{ personaElegida.documento_tipo?.toUpperCase() }} {{ personaElegida.documento_numero }}</span>
                    <span v-else>Sin documento registrado</span>
                    · no se duplicará su identidad civil.
                </p>
            </div>
            <Button label="Cambiar" text size="small" @click="cancelarSeleccion" />
        </div>

        <!-- Buscador explícito de persona existente -->
        <template v-else-if="!disabled">
            <div class="rounded-xl border border-[var(--odonto-border)] bg-odonto-bg/50 dark:bg-[#12222F] p-3 space-y-2.5">
                <div class="flex flex-col sm:flex-row gap-2">
                    <InputText
                        v-model="busqueda"
                        class="flex-1"
                        placeholder="Buscar persona existente (CI o «Nombre Apellido»)"
                        aria-label="Buscar persona existente"
                        @keydown.enter.prevent="buscarManual"
                    />
                    <Button
                        type="button"
                        label="Buscar"
                        icon="pi pi-search"
                        outlined
                        :loading="buscando"
                        @click="buscarManual"
                    />
                </div>
                <p class="text-[11px] text-odonto-muted dark:text-slate-400">
                    Solo busca dentro de esta clínica (CI, nombre, apellido o nombre completo). Si encontrás a la persona, confirmá antes de vincularla.
                </p>
                <p
                    v-if="errorBusqueda"
                    class="text-xs font-medium text-red-600 dark:text-red-400 flex items-center gap-1.5"
                    role="alert"
                >
                    <i class="pi pi-exclamation-triangle" aria-hidden="true"></i>
                    No se pudo comprobar si la persona ya existe en la clínica. Intentá nuevamente antes de crear un duplicado.
                </p>
                <p
                    v-else-if="sinResultadosBuscados && busqueda.trim().length >= 2"
                    class="text-xs text-odonto-muted dark:text-slate-400"
                    role="status"
                >
                    No se encontraron coincidencias en esta clínica.
                </p>
            </div>

            <!-- Confirmación explícita antes de vincular -->
            <div
                v-if="pendienteConfirmar"
                class="rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-950/30 dark:border-amber-800 p-3.5 space-y-2.5"
                role="alertdialog"
                aria-label="Confirmar vinculación de persona"
            >
                <p class="text-sm font-semibold text-odonto-deep dark:text-slate-100">
                    ¿Confirmás vincular a {{ pendienteConfirmar.nombre }} {{ pendienteConfirmar.apellido }}?
                </p>
                <p class="text-xs text-odonto-muted dark:text-slate-300 tabular-nums">
                    Documento: {{ pendienteConfirmar.documento_numero ? `${pendienteConfirmar.documento_tipo?.toUpperCase()} ${pendienteConfirmar.documento_numero}` : "Sin documento" }}.
                    Esto reutiliza su identidad civil sin otorgar acceso al sistema ni permisos automáticamente.
                </p>
                <div class="flex flex-wrap gap-2">
                    <Button type="button" label="Sí, reutilizar persona" icon="pi pi-check" size="small" @click="confirmarVinculacion" />
                    <Button type="button" label="Cancelar" text size="small" severity="secondary" @click="pendienteConfirmar = null" />
                </div>
            </div>

            <!-- Lista de coincidencias dentro de la clínica -->
            <div
                v-if="hayResultados && !pendienteConfirmar"
                class="rounded-xl border border-[var(--odonto-border)] bg-[var(--odonto-surface)] divide-y divide-[var(--odonto-border)]"
                aria-label="Posibles coincidencias en la clínica"
            >
                <div
                    v-for="c in candidatos"
                    :key="c.id"
                    class="p-3 flex flex-wrap items-center justify-between gap-2.5"
                >
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-odonto-deep dark:text-slate-100">
                            {{ c.nombre }} {{ c.apellido }}
                        </p>
                        <div class="flex flex-wrap items-center gap-1.5 mt-1">
                            <span class="text-xs text-odonto-muted dark:text-slate-400 tabular-nums">
                                {{ c.documento_numero ? `${c.documento_tipo?.toUpperCase()} ${c.documento_numero}` : "Sin documento" }}
                            </span>
                            <Tag v-for="r in rolesDe(c)" :key="r.label" :value="r.label" :severity="r.severity" class="!text-[10px]" />
                        </div>
                    </div>

                    <span v-if="yaTieneRol(c)" class="text-xs font-medium text-odonto-muted dark:text-slate-400">
                        {{ excludeRoleLabel }}
                    </span>
                    <Button
                        v-else
                        type="button"
                        label="Seleccionar"
                        size="small"
                        outlined
                        @click="solicitarConfirmacion(c)"
                    />
                </div>
            </div>
        </template>
    </div>
</template>

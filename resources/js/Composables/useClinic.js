import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import { edadAl, hoyParaguay } from "@/Composables/useValidacion";

// V1-7 — Clínica elegida y membresías que el servidor comparte (sin tokens).
// Solo sirve para mostrar u ocultar navegación: la API revalida cada petición.
export const ROLE_LABELS = {
    clinic_admin: "Administrador de clínica",
    dentist: "Odontólogo/a",
    receptionist: "Recepción",
    staff_future: "Personal administrativo (futuro)",
};

/** Manda el nombre que informa la API: los roles se crean y renombran desde Plataforma. */
export const roleLabel = (code, name = null) => (name && name !== code ? name : (ROLE_LABELS[code] ?? code));

export const DOCUMENT_TYPES = [
    { value: "ci", label: "Cédula de identidad" },
    { value: "pasaporte", label: "Pasaporte" },
    { value: "extranjero", label: "Documento extranjero" },
    { value: "otro", label: "Otro" },
];

export const ESPECIALIDADES = [
    { value: "odontologia_general", label: "Odontología general" },
    { value: "ortodoncia", label: "Ortodoncia" },
    { value: "endodoncia", label: "Endodoncia" },
    { value: "periodoncia", label: "Periodoncia" },
    { value: "odontopediatria", label: "Odontopediatría" },
    { value: "cirugia_bucomaxilofacial", label: "Cirugía bucomaxilofacial" },
    { value: "implantologia", label: "Implantología" },
    { value: "protesis", label: "Prótesis" },
    { value: "estetica", label: "Estética dental" },
    { value: "otra", label: "Otra" },
];
export const especialidadLabel = (v) => ESPECIALIDADES.find((e) => e.value === v)?.label ?? v;

export const RELACIONES = [
    { value: "madre", label: "Madre" },
    { value: "padre", label: "Padre" },
    { value: "tutor_legal", label: "Tutor legal" },
    { value: "conyuge", label: "Cónyuge" },
    { value: "otro", label: "Otro" },
];

export const APPOINTMENT_STATUS = {
    scheduled: { label: "Agendado", severity: "info" },
    confirmed: { label: "Confirmado", severity: "success" },
    cancelled: { label: "Cancelado", severity: "secondary" },
    attended: { label: "Asistió", severity: "contrast" },
    no_show: { label: "Ausente", severity: "danger" },
};

// Módulos clínicos y el permiso que los habilita (orden del recorrido real:
// registrar paciente → elegir profesional → agendar).
export const CLINIC_MODULES = [
    {
        id: "clinica-agenda",
        nombre: "Agenda",
        detalle: "Turnos del día y de la semana",
        url: "/clinica/agenda",
        icono: "pi pi-calendar",
        permiso: "clinic.appointments.read",
    },
    {
        id: "clinica-pacientes",
        nombre: "Pacientes",
        detalle: "Alta, búsqueda y datos de contacto",
        url: "/clinica/pacientes",
        icono: "pi pi-user",
        permiso: "clinic.patients.read",
    },
    {
        id: "clinica-profesionales",
        nombre: "Profesionales",
        detalle: "Profesionales, matrícula y especialidad",
        url: "/clinica/profesionales",
        icono: "pi pi-id-card",
        permiso: "clinic.professionals.read",
    },
    {
        id: "clinica-empleados",
        nombre: "Empleados",
        detalle: "Personal administrativo y asistencial",
        url: "/clinica/empleados",
        icono: "pi pi-briefcase",
        permiso: "clinic.members.read",
    },
    {
        id: "clinica-procedimientos",
        nombre: "Procedimientos",
        detalle: "Catálogo y precios propios de esta clínica",
        url: "/clinica/procedimientos",
        icono: "pi pi-list-check",
        permiso: "clinic.catalog.read",
    },
    {
        id: "clinica-miembros",
        nombre: "Equipo de la clínica",
        detalle: "Miembros y roles de esta clínica",
        url: "/clinica/miembros",
        icono: "pi pi-users",
        permiso: "clinic.members.read",
    },
    {
        id: "clinica-odontograma",
        nombre: "Odontograma",
        detalle: "Estado y hallazgos de cada pieza dental",
        url: "/clinica/odontograma",
        icono: "pi pi-th-large",
        permiso: "clinic.records.read",
        grupo: "Odontología",
    },
    {
        id: "clinica-periodontograma",
        nombre: "Periodontograma",
        detalle: "Sondaje, sangrado y evolución periodontal",
        url: "/clinica/periodontograma",
        icono: "pi pi-chart-bar",
        permiso: "clinic.periodontogram.read",
        grupo: "Odontología",
    },
];

/** Agrupa para la barra lateral: el grupo general no lleva título; los de un área, sí. */
export const agruparModulos = (modulos) => {
    const grupos = new Map();
    for (const m of modulos) {
        const titulo = !m.grupo || m.grupo === "Clínica" ? "" : m.grupo;
        grupos.set(titulo, [...(grupos.get(titulo) ?? []), m]);
    }
    return [...grupos].map(([titulo, opciones]) => ({ titulo, opciones }));
};

export function useClinic() {
    const page = usePage();
    const current = computed(() => page.props.clinic?.current ?? null);
    const memberships = computed(() => page.props.clinic?.memberships ?? []);
    const can = (permission) => (current.value?.permissions ?? []).includes(permission);
    const modules = computed(() => {
        const menu = current.value?.navigation;
        if (!Array.isArray(menu)) return CLINIC_MODULES.filter((m) => can(m.permiso));
        return menu.flatMap((entry) => {
            const route = CLINIC_MODULES.find((m) => m.id === entry.id);
            return route && can(entry.permiso) ? [{ ...entry, url: route.url }] : [];
        });
    });
    const roleNames = computed(() => (current.value?.roles ?? []).map((code, i) => roleLabel(code, current.value.role_names?.[i])));

    return { current, memberships, can, modules, roleNames };
}

// Edad en años cumplidos desde 'AAAA-MM-DD' (no se guarda: se calcula, RN-04).
/** Edad cumplida considerando mes y día, al día de hoy en Paraguay (no la fecha local del navegador). */
export function edad(fecha, hoy = hoyParaguay(null)) {
    return edadAl(fecha, hoy);
}

export const documentoLabel = (v) => DOCUMENT_TYPES.find((d) => d.value === v)?.label ?? v;
export const relacionLabel = (v) => RELACIONES.find((r) => r.value === v)?.label ?? v;

// V4 — Ficha clínica.
export const CONDICIONES = [
    { value: "diabetes", label: "Diabetes" },
    { value: "hipertension", label: "Hipertensión" },
    { value: "cardiopatia", label: "Cardiopatía" },
    { value: "anticoagulantes", label: "Toma anticoagulantes" },
    { value: "coagulopatia", label: "Trastorno de coagulación" },
    { value: "embarazo", label: "Embarazo" },
    { value: "asma", label: "Asma" },
    { value: "epilepsia", label: "Epilepsia" },
    { value: "alergia_anestesia", label: "Alergia a anestesia local" },
    { value: "alergia_penicilina", label: "Alergia a penicilina" },
    { value: "inmunosupresion", label: "Inmunosupresión" },
    { value: "bifosfonatos", label: "Toma bifosfonatos" },
    { value: "fumador", label: "Fumador/a" },
];
export const condicionLabel = (v) => CONDICIONES.find((c) => c.value === v)?.label ?? v;
export const CONSULTA_STATUS = {
    in_progress: { label: "En curso", severity: "warn" },
    completed: { label: "Completada", severity: "success" },
    voided: { label: "Anulada", severity: "secondary" },
};

import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";

// V1-7 — Clínica elegida y membresías que el servidor comparte (sin tokens).
// Solo sirve para mostrar u ocultar navegación: la API revalida cada petición.
export const ROLE_LABELS = {
    clinic_admin: "Administrador de clínica",
    dentist: "Odontólogo/a",
    staff_future: "Personal",
};

export const roleLabel = (code) => ROLE_LABELS[code] ?? code;

// Módulos clínicos y el permiso que los habilita. Los que todavía no existen no
// se listan aquí; se agregan al construirse (pacientes, profesionales, agenda).
export const CLINIC_MODULES = [
    {
        id: "clinica-miembros",
        nombre: "Equipo de la clínica",
        detalle: "Miembros y roles de esta clínica",
        url: "/clinica/miembros",
        icono: "pi pi-users",
        permiso: "clinic.members.read",
    },
];

export function useClinic() {
    const page = usePage();
    const current = computed(() => page.props.clinic?.current ?? null);
    const memberships = computed(() => page.props.clinic?.memberships ?? []);
    const can = (permission) => (current.value?.permissions ?? []).includes(permission);
    const modules = computed(() => CLINIC_MODULES.filter((m) => can(m.permiso)));
    const roleNames = computed(() => (current.value?.roles ?? []).map(roleLabel));

    return { current, memberships, can, modules, roleNames };
}

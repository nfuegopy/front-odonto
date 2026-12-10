<script setup>
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import Dropdown from "@/Components/Dropdown.vue";
import DropdownLink from "@/Components/DropdownLink.vue";
import { useTheme } from "@/Composables/useTheme";
import { Link } from "@inertiajs/vue3";
import { useClinic } from "@/Composables/useClinic";

const { mode, toggleMode } = useTheme();
defineProps({ mobile: Boolean, menuOpen: Boolean });
defineEmits(["toggle-menu"]);
const page = usePage();

const userApi = computed(() => page.props.auth?.userFromApi);
const userName = computed(() => {
    const u = userApi.value;
    if (u) return `${u.nombre} ${u.apellido}`;
    return page.props.auth?.user?.name ?? "Usuario";
});
// V1-7: con clínica elegida se muestran los roles de ESA clínica; si no, el rol global
// heredado o el de plataforma.
const { current: clinic, memberships, roleNames } = useClinic();
const userRole = computed(() => {
    if (clinic.value) return roleNames.value.join(" · ");
    if (userApi.value?.rol?.nombre) return userApi.value.rol.nombre;
    return page.props.platform?.isAdmin ? "Administrador de plataforma" : "";
});
const canSwitch = computed(() => memberships.value.length > 1 || (!clinic.value && memberships.value.length > 0));
const userInitials = computed(() => {
    const parts = userName.value.trim().split(" ");
    return parts.length >= 2
        ? (parts[0][0] + parts[1][0]).toUpperCase()
        : parts[0].substring(0, 2).toUpperCase();
});
</script>

<template>
    <header
        class="h-16 flex items-center justify-between gap-2 sm:gap-4 px-3 sm:px-6 border-b bg-white dark:bg-[#0D1117] border-slate-200 dark:border-[#1E2633] flex-shrink-0 z-10 transition-colors duration-200"
    >
        <!-- V1-7: clínica de trabajo actual y cambio de clínica -->
        <div class="flex items-center gap-2 min-w-0">
            <button v-if="mobile" type="button" @click="$emit('toggle-menu')"
                class="w-9 h-9 flex items-center justify-center rounded-lg text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 flex-shrink-0"
                :aria-label="menuOpen ? 'Cerrar menú' : 'Abrir menú'" :aria-expanded="menuOpen" aria-controls="menu-movil">
                <i :class="menuOpen ? 'pi pi-times' : 'pi pi-bars'" class="text-base" aria-hidden="true"></i>
            </button>
            <template v-if="clinic">
                <i class="pi pi-building text-teal-600 dark:text-teal-400 text-sm" aria-hidden="true"></i>
                <span class="text-sm font-semibold text-slate-700 dark:text-slate-200 truncate" data-testid="clinica-actual">{{ clinic.name }}</span>
            </template>
            <Link
                v-if="canSwitch"
                :href="route('clinica.seleccionar')"
                class="text-xs font-medium text-teal-600 dark:text-teal-400 hover:underline whitespace-nowrap rounded outline-none focus-visible:ring-2 focus-visible:ring-teal-400"
            >{{ clinic ? "Cambiar clínica" : "Elegir clínica" }}</Link>
        </div>

        <div class="flex items-center gap-2">
            <!-- Theme toggle -->
            <button
                @click="toggleMode"
                class="w-9 h-9 flex items-center justify-center rounded-lg text-slate-400 dark:text-slate-500 hover:text-slate-600 dark:hover:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                :aria-label="mode === 'light' ? 'Modo oscuro' : 'Modo claro'"
            >
                <i :class="mode === 'light' ? 'pi pi-moon' : 'pi pi-sun'" class="text-base"></i>
            </button>

            <!-- Divider -->
            <div class="w-px h-6 bg-slate-200 dark:bg-slate-700 mx-1"></div>

            <!-- User menu -->
            <Dropdown align="right" width="52">
                <template #trigger>
                    <button
                        type="button"
                        class="flex items-center gap-2.5 px-2 py-1.5 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"
                    >
                        <div class="w-8 h-8 rounded-full bg-teal-600 flex items-center justify-center text-white text-xs font-bold flex-shrink-0 select-none">
                            {{ userInitials }}
                        </div>
                        <div class="text-left hidden sm:block">
                            <p class="text-sm font-semibold text-slate-700 dark:text-slate-200 leading-none">
                                {{ userName }}
                            </p>
                            <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5 leading-none">
                                {{ userRole }}
                            </p>
                        </div>
                        <i class="pi pi-chevron-down text-[10px] text-slate-400 ml-1"></i>
                    </button>
                </template>

                <template #content>
                    <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-700">
                        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide">Mi cuenta</p>
                        <p class="text-sm text-slate-700 dark:text-slate-200 mt-1 font-medium">{{ userName }}</p>
                        <p class="text-xs text-slate-400 dark:text-slate-500">{{ userRole }}</p>
                    </div>
                    <DropdownLink :href="route('logout')" method="post" as="button">
                        <span class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                            <i class="pi pi-sign-out text-sm"></i>
                            Cerrar Sesión
                        </span>
                    </DropdownLink>
                </template>
            </Dropdown>
        </div>
    </header>
</template>

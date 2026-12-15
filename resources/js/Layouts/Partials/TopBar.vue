<script setup>
import { computed } from "vue";
import { usePage, Link } from "@inertiajs/vue3";
import Dropdown from "@/Components/Dropdown.vue";
import DropdownLink from "@/Components/DropdownLink.vue";
import { useTheme } from "@/Composables/useTheme";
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

const { current: clinic, memberships, roleNames } = useClinic();
const userRole = computed(() => {
    if (clinic.value) return roleNames.value.join(" · ");
    if (userApi.value?.rol?.nombre) return userApi.value.rol.nombre;
    return page.props.platform?.isAdmin ? "Administrador de plataforma" : "";
});
// Plataforma y las pantallas generales del sistema no pertenecen a ninguna clínica, aunque
// la cuenta tenga una seleccionada: ahí no se muestra su nombre.
const enAdministracion = computed(() => /^\/(plataforma|admin)(\/|\?|$)/.test(page.url));
const canSwitch = computed(
    () => memberships.value.length > 1 || (!clinic.value && memberships.value.length > 0)
);
const userInitials = computed(() => {
    const parts = userName.value.trim().split(/\s+/).filter(Boolean);
    if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
    return (parts[0] ?? "U").substring(0, 2).toUpperCase();
});
</script>

<template>
    <header
        class="relative z-30 h-16 flex items-center justify-between gap-2 sm:gap-4 px-3 sm:px-6 border-b bg-[var(--odonto-surface)] border-[var(--odonto-border)] flex-shrink-0 transition-colors duration-200"
    >
        <!-- Clínica de trabajo actual y cambio de clínica -->
        <div class="flex items-center gap-2.5 min-w-0">
            <button
                v-if="mobile"
                type="button"
                @click="$emit('toggle-menu')"
                class="w-10 h-10 flex items-center justify-center rounded-xl text-odonto-muted dark:text-slate-300 hover:bg-odonto-mint dark:hover:bg-[#1B3142] flex-shrink-0 outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
                :aria-label="menuOpen ? 'Cerrar menú' : 'Abrir menú'"
                :aria-expanded="menuOpen"
                aria-controls="menu-movil"
            >
                <i :class="menuOpen ? 'pi pi-times' : 'pi pi-bars'" class="text-base" aria-hidden="true"></i>
            </button>

            <div v-if="enAdministracion" class="inline-flex items-center gap-2 px-2.5 py-1.5 min-w-0 text-xs sm:text-sm font-semibold text-odonto-deep dark:text-slate-100" data-testid="contexto-administracion">
                <i class="pi pi-cog text-xs flex-shrink-0" aria-hidden="true"></i><span class="truncate">Administración general de Tesaia</span>
            </div>
            <template v-else-if="clinic">
                <div class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-odonto-mint dark:bg-[#137E81]/20 border border-odonto-mint-border min-w-0 sm:max-w-md" :title="`Clínica: ${clinic.name}`">
                    <i class="max-sm:!hidden pi pi-building text-odonto-primary dark:text-[#74C8C5] text-xs flex-shrink-0" aria-hidden="true"></i>
                    <!-- En tabletas y celulares el nombre va debajo del rótulo para que se lea completo -->
                    <span class="min-w-0 text-xs lg:text-sm leading-tight font-semibold text-odonto-deep dark:text-slate-100" data-testid="clinica-actual">
                        <span class="block lg:inline text-[10px] lg:text-sm font-medium text-odonto-muted dark:text-slate-300">Clínica:</span> <span class="line-clamp-2 lg:line-clamp-1 lg:inline break-words">{{ clinic.name }}</span>
                    </span>
                </div>
            </template>

            <Link
                v-if="canSwitch"
                :href="route('clinica.seleccionar')"
                :aria-label="clinic ? 'Cambiar clínica' : 'Elegir clínica'"
                class="text-xs font-semibold text-odonto-primary dark:text-[#74C8C5] hover:underline whitespace-nowrap rounded-lg px-1 sm:px-2 py-1 outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
            >
                {{ clinic ? "Cambiar" : "Elegir" }}<span class="hidden lg:inline">&nbsp;clínica</span>
            </Link>
        </div>

        <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
            <!-- Selector de tema -->
            <button
                type="button"
                @click="toggleMode"
                class="inline-flex items-center gap-1.5 h-9 px-2.5 rounded-xl text-odonto-muted dark:text-slate-300 hover:text-odonto-deep dark:hover:text-white hover:bg-odonto-mint dark:hover:bg-[#1B3142] transition-colors outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
                :aria-label="mode === 'light' ? 'Activar modo oscuro' : 'Activar modo claro'"
                :title="mode === 'light' ? 'Cambiar a modo oscuro' : 'Cambiar a modo claro'"
            >
                <i :class="mode === 'light' ? 'pi pi-moon' : 'pi pi-sun'" class="text-sm" aria-hidden="true"></i>
                <span class="hidden lg:inline text-xs font-medium">{{ mode === "light" ? "Oscuro" : "Claro" }}</span>
            </button>

            <div class="w-px h-6 bg-[var(--odonto-border)] mx-0.5 sm:mx-1" aria-hidden="true"></div>

            <!-- Menú de usuario -->
            <Dropdown align="right" width="60">
                <template #trigger="{ open }">
                    <button
                        type="button"
                        class="flex items-center gap-2.5 px-2 py-1.5 rounded-xl hover:bg-odonto-bg dark:hover:bg-[#1B3142] transition-colors outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
                        :class="open ? 'bg-odonto-bg dark:bg-[#1B3142]' : ''"
                    >
                        <div class="w-8 h-8 rounded-full bg-odonto-primary ring-2 ring-odonto-mint dark:ring-[#137E81]/30 flex items-center justify-center text-white text-xs font-bold flex-shrink-0 select-none">
                            {{ userInitials }}
                        </div>
                        <div class="text-left hidden lg:block min-w-0 max-w-[11rem]">
                            <p class="text-sm font-semibold text-odonto-deep dark:text-slate-100 leading-none truncate">
                                {{ userName }}
                            </p>
                            <p v-if="userRole" class="text-[11px] text-odonto-muted dark:text-slate-400 mt-1 leading-none truncate">
                                {{ userRole }}
                            </p>
                        </div>
                        <i
                            class="pi pi-chevron-down text-[10px] text-odonto-muted ml-0.5 transition-transform duration-150"
                            :class="open ? 'rotate-180' : ''"
                            aria-hidden="true"
                        ></i>
                    </button>
                </template>

                <template #content>
                    <div class="px-4 py-3.5 bg-odonto-bg/60 dark:bg-[#12222F] border-b border-[var(--odonto-border)]">
                        <p class="text-[10.5px] font-semibold text-odonto-muted dark:text-slate-400 uppercase tracking-wider">Mi cuenta</p>
                        <p class="text-sm text-odonto-deep dark:text-slate-100 mt-1 font-semibold break-words">{{ userName }}</p>
                        <p v-if="userRole" class="text-xs text-odonto-muted dark:text-slate-400 mt-0.5 break-words">{{ userRole }}</p>
                    </div>
                    <div class="py-1">
                        <DropdownLink :href="route('logout')" method="post" as="button">
                            <span class="flex items-center gap-2.5 text-rose-600 dark:text-rose-400 font-medium">
                                <i class="pi pi-sign-out text-sm" aria-hidden="true"></i>
                                Cerrar sesión
                            </span>
                        </DropdownLink>
                    </div>
                </template>
            </Dropdown>
        </div>
    </header>
</template>

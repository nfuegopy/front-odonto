<script setup>
import { ref, computed, watchEffect } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import AppLogo from "@/Components/AppLogo.vue";
import { route } from "ziggy-js";
import { agruparModulos, useClinic } from "@/Composables/useClinic";

const props = defineProps({ isPinned: Boolean, mobile: Boolean });
const emit = defineEmits(["toggle-pin"]);

const page = usePage();
const isHovering = ref(false);
const isExpanded = computed(() => props.isPinned || isHovering.value);

const menuGroups = computed(() => page.props.menuGrupos ?? []);
const platformItems = computed(() =>
    page.props.platform?.isAdmin
        ? [
              { id: "plataforma-clinicas", nombre: "Clínicas", url: "/plataforma/clinicas", icono: "pi pi-building" },
              ...(personaHeredada.value ? [] : [{ id: "plataforma-personas", nombre: "Personas", url: "/admin/persona", icono: "pi pi-users" }]),
              { id: "plataforma-roles", nombre: "Roles y permisos", url: "/plataforma/roles", icono: "pi pi-shield" },
              { id: "plataforma-procedimientos", nombre: "Procedimientos", url: "/plataforma/catalogos/procedimientos", icono: "pi pi-list-check" },
              { id: "plataforma-hallazgos", nombre: "Hallazgos dentales", url: "/plataforma/catalogos/hallazgos", icono: "pi pi-bookmark" },
          ]
        : []
);
// Donde exista el menú heredado con Personas, no se repite.
const personaHeredada = computed(() => menuGroups.value.some((g) => (g.opciones ?? []).some((o) => o.url === "/admin/persona")));
const { current: clinic, modules } = useClinic();
const clinicGroups = computed(() => agruparModulos(modules.value));

const openGroupIds = ref(new Set());
const initialized = ref(false);

const ensureInitialized = () => {
    if (!initialized.value && menuGroups.value.length > 0) {
        menuGroups.value.forEach((g) => openGroupIds.value.add(g.id));
        openGroupIds.value = new Set(openGroupIds.value);
        initialized.value = true;
    }
};

const toggleGroup = (id) => {
    if (openGroupIds.value.has(id)) {
        openGroupIds.value.delete(id);
    } else {
        openGroupIds.value.add(id);
    }
    openGroupIds.value = new Set(openGroupIds.value);
};

const isActivePath = (url) => {
    const current = page.url;
    return current === url || current.startsWith(url + "/") || current.startsWith(url + "?");
};

const navItemClasses = (active) => [
    "relative flex items-center gap-3 rounded-xl text-sm font-medium transition-colors duration-150 outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary",
    isExpanded.value ? "px-3 py-2.5" : "justify-center p-2.5",
    active
        ? "bg-odonto-mint dark:bg-[#137E81]/25 text-odonto-primary dark:text-[#82DCD8] font-semibold"
        : "text-odonto-muted dark:text-[#B4C8D8] hover:bg-odonto-bg dark:hover:bg-[#1B3142] hover:text-odonto-deep dark:hover:text-white",
];

watchEffect(() => ensureInitialized());
</script>

<template>
    <aside
        @mouseenter="isHovering = true"
        @mouseleave="isHovering = false"
        class="flex-shrink-0 flex flex-col transition-[width] duration-200 ease-out border-r bg-white dark:bg-[#12222F] border-[var(--odonto-border)]"
        :class="isExpanded ? 'w-64' : 'w-[72px]'"
    >
        <!-- Logo sobre fondo claro clínico (y oscuro en dark mode) -->
        <div
            class="h-16 flex items-center border-b border-[var(--odonto-border)] flex-shrink-0 overflow-hidden"
            :class="isExpanded ? 'px-5' : 'justify-center px-0'"
        >
            <Link
                :href="route('dashboard')"
                class="rounded-xl outline-none focus-visible:ring-2 focus-visible:ring-odonto-primary"
                aria-label="Ir al inicio"
                title="Ir al inicio"
            >
                <AppLogo :size="36" :show-text="isExpanded" tone="light" />
            </Link>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 py-4 overflow-y-auto overflow-x-hidden" aria-label="Navegación principal">
            <ul class="space-y-1 px-3">
                <li>
                    <Link
                        :href="route('dashboard')"
                        :class="navItemClasses(isActivePath('/dashboard'))"
                        :title="!isExpanded ? 'Inicio' : ''"
                        :aria-current="isActivePath('/dashboard') ? 'page' : undefined"
                    >
                        <span
                            v-if="isActivePath('/dashboard')"
                            class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-odonto-primary"
                            aria-hidden="true"
                        ></span>
                        <i class="pi pi-home text-[15px] w-5 text-center flex-shrink-0" aria-hidden="true"></i>
                        <span v-if="isExpanded" class="truncate">Inicio</span>
                    </Link>
                </li>
            </ul>

            <template v-if="clinic">
                <div v-if="isExpanded" class="px-5 pt-5 pb-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#6D8397] dark:text-[#7E9BB2] truncate block" :title="clinic.name">
                        {{ clinic.name }}
                    </span>
                </div>
                <div v-else class="mx-4 my-3 border-t border-[var(--odonto-border)]"></div>
                <template v-for="g in clinicGroups" :key="g.titulo">
                <div v-if="g.titulo && isExpanded" class="px-5 pt-4 pb-1.5">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#6D8397] dark:text-[#7E9BB2]">{{ g.titulo }}</span>
                </div>
                <div v-else-if="g.titulo" class="mx-4 my-3 border-t border-[var(--odonto-border)]"></div>
                <ul class="space-y-1 px-3">
                    <li v-for="option in g.opciones" :key="option.id">
                        <Link
                            :href="option.url"
                            :class="navItemClasses(isActivePath(option.url))"
                            :title="!isExpanded ? option.nombre : ''"
                            :aria-current="isActivePath(option.url) ? 'page' : undefined"
                        >
                            <span
                                v-if="isActivePath(option.url)"
                                class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-odonto-primary"
                                aria-hidden="true"
                            ></span>
                            <i :class="option.icono" class="text-[15px] w-5 text-center flex-shrink-0" aria-hidden="true"></i>
                            <span v-if="isExpanded" class="truncate">{{ option.nombre }}</span>
                        </Link>
                    </li>
                </ul>
                </template>
            </template>

            <template v-if="platformItems.length">
                <div v-if="isExpanded" class="px-5 pt-5 pb-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#6D8397] dark:text-[#7E9BB2]">
                        Plataforma
                    </span>
                </div>
                <ul class="space-y-1 px-3">
                    <li v-for="option in platformItems" :key="option.id">
                        <Link
                            :href="option.url"
                            :class="navItemClasses(isActivePath(option.url))"
                            :title="!isExpanded ? option.nombre : ''"
                            :aria-current="isActivePath(option.url) ? 'page' : undefined"
                        >
                            <span
                                v-if="isActivePath(option.url)"
                                class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-odonto-primary"
                                aria-hidden="true"
                            ></span>
                            <i :class="option.icono" class="text-[15px] w-5 text-center flex-shrink-0" aria-hidden="true"></i>
                            <span v-if="isExpanded" class="truncate">{{ option.nombre }}</span>
                        </Link>
                    </li>
                </ul>
                <div v-if="!isExpanded && menuGroups.length" class="mx-4 my-3 border-t border-[var(--odonto-border)]"></div>
            </template>

            <template v-for="group in menuGroups" :key="group.id">
                <div
                    v-if="isExpanded"
                    @click="toggleGroup(group.id)"
                    class="flex items-center justify-between px-5 pt-5 pb-2 cursor-pointer select-none"
                >
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#6D8397] dark:text-[#7E9BB2]">
                        {{ group.nombre }}
                    </span>
                    <i
                        class="pi pi-chevron-down text-[9px] text-[#6D8397] dark:text-[#7E9BB2] transition-transform duration-200"
                        :class="openGroupIds.has(group.id) ? '' : '-rotate-90'"
                        aria-hidden="true"
                    ></i>
                </div>

                <div
                    v-if="!isExpanded && group !== menuGroups[0]"
                    class="mx-4 my-3 border-t border-[var(--odonto-border)]"
                ></div>

                <ul v-show="!isExpanded || openGroupIds.has(group.id)" class="space-y-1 px-3">
                    <li v-for="option in group.opciones" :key="option.id">
                        <Link
                            :href="option.url"
                            :class="navItemClasses(isActivePath(option.url))"
                            :title="!isExpanded ? option.nombre : ''"
                        >
                            <span
                                v-if="isActivePath(option.url)"
                                class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-odonto-primary"
                                aria-hidden="true"
                            ></span>
                            <i :class="option.icono" class="text-[15px] w-5 text-center flex-shrink-0" aria-hidden="true"></i>
                            <span v-if="isExpanded" class="truncate">{{ option.nombre }}</span>
                        </Link>
                    </li>
                </ul>
            </template>
        </nav>

        <!-- Toggle -->
        <div v-if="mobile" class="p-3 border-t border-[var(--odonto-border)] flex-shrink-0">
            <button
                type="button"
                @click="emit('toggle-pin')"
                class="w-full flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-odonto-muted dark:text-[#B4C8D8] hover:text-odonto-deep dark:hover:text-white hover:bg-odonto-bg dark:hover:bg-[#1B3142] transition-colors"
            >
                <i class="pi pi-times text-sm" aria-hidden="true"></i>
                <span class="text-xs">Cerrar menú</span>
            </button>
        </div>
        <div v-else class="p-3 border-t border-[var(--odonto-border)] flex-shrink-0">
            <button
                type="button"
                @click="emit('toggle-pin')"
                class="w-full flex items-center gap-3 rounded-xl transition-colors duration-150 text-sm text-odonto-muted dark:text-[#9CB3C4] hover:text-odonto-deep dark:hover:text-white hover:bg-odonto-bg dark:hover:bg-[#1B3142]"
                :class="isExpanded ? 'px-3 py-2.5' : 'justify-center p-2.5'"
                :title="!isExpanded ? (isPinned ? 'Menú fijo' : 'Menú compacto') : ''"
            >
                <i class="text-sm flex-shrink-0" :class="isPinned ? 'pi pi-lock text-odonto-primary dark:text-[#74C8C5]' : 'pi pi-lock-open'" aria-hidden="true"></i>
                <span v-if="isExpanded" class="text-xs font-medium">{{ isPinned ? "Menú fijado" : "Menú compacto" }}</span>
            </button>
        </div>
    </aside>
</template>

<script setup>
import { ref, computed } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import AppLogo from "@/Components/AppLogo.vue";
import { route } from "ziggy-js";
import { useClinic } from "@/Composables/useClinic";

const props = defineProps({ isPinned: Boolean, mobile: Boolean });
const emit = defineEmits(["toggle-pin"]);

const page = usePage();
const isHovering = ref(false);
const isExpanded = computed(() => props.isPinned || isHovering.value);

// Menú viene de props compartidos de Inertia — sin AJAX extra
const menuGroups = computed(() => page.props.menuGrupos ?? []);

// V1-8: sección de plataforma según el rol que la API informó al iniciar sesión.
// Es solo navegación: la API revalida el rol en cada petición.
const platformItems = computed(() =>
    page.props.platform?.isAdmin
        ? [{ id: "plataforma-clinicas", nombre: "Clínicas", url: "/plataforma/clinicas", icono: "pi pi-building" }]
        : []
);

// V1-7: módulos de la clínica elegida según los permisos efectivos que confirmó la API.
const { current: clinic, modules: clinicItems } = useClinic();

const openGroupIds = ref(new Set());
const initialized  = ref(false);

// Abre todos los grupos la primera vez que llegan los datos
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

// Inicializar grupos cuando los datos estén disponibles
import { watchEffect } from "vue";
watchEffect(() => ensureInitialized());
</script>

<template>
    <aside
        @mouseenter="isHovering = true"
        @mouseleave="isHovering = false"
        class="flex-shrink-0 flex flex-col transition-all duration-300 ease-in-out border-r"
        style="background: #0D1117; border-color: #1E2633;"
        :class="isExpanded ? 'w-60' : 'w-16'"
    >
        <!-- Logo -->
        <div
            class="h-16 flex items-center border-b flex-shrink-0 overflow-hidden"
            style="border-color: #1E2633;"
            :class="isExpanded ? 'px-4' : 'justify-center px-0'"
        >
            <Link
                :href="route('dashboard')"
                class="rounded-lg outline-none focus-visible:ring-2 focus-visible:ring-teal-400"
                aria-label="Ir al inicio"
                title="Ir al inicio"
            >
                <AppLogo :size="34" :show-text="isExpanded" />
            </Link>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 py-3 overflow-y-auto overflow-x-hidden" aria-label="Navegación principal">
            <!-- Inicio: visible para todo usuario autenticado (no depende del menú heredado). -->
            <ul class="space-y-0.5 px-2">
                <li>
                    <Link
                        :href="route('dashboard')"
                        class="flex items-center gap-3 rounded-lg text-sm transition-all duration-150 outline-none focus-visible:ring-2 focus-visible:ring-teal-400"
                        :class="[
                            isExpanded ? 'px-3 py-2' : 'justify-center p-2.5',
                            isActivePath('/dashboard')
                                ? 'bg-teal-600 text-white shadow-sm'
                                : 'text-slate-400 hover:bg-white/5 hover:text-slate-200'
                        ]"
                        :title="!isExpanded ? 'Inicio' : ''"
                        :aria-current="isActivePath('/dashboard') ? 'page' : undefined"
                    >
                        <i class="pi pi-home text-base w-4 text-center flex-shrink-0" aria-hidden="true"></i>
                        <span v-if="isExpanded" class="truncate font-medium">Inicio</span>
                    </Link>
                </li>
            </ul>
            <template v-if="clinic">
                <div v-if="isExpanded" class="px-4 pt-4 pb-1">
                    <span class="text-[10px] font-bold uppercase tracking-widest truncate block" style="color: #4B5563;" :title="clinic.name">
                        {{ clinic.name }}
                    </span>
                </div>
                <div v-else class="mx-3 my-2 border-t" style="border-color: #1E2633;"></div>
                <ul class="mt-0.5 space-y-0.5 px-2">
                    <li v-for="option in clinicItems" :key="option.id">
                        <Link
                            :href="option.url"
                            class="flex items-center gap-3 rounded-lg text-sm transition-all duration-150 outline-none focus-visible:ring-2 focus-visible:ring-teal-400"
                            :class="[
                                isExpanded ? 'px-3 py-2' : 'justify-center p-2.5',
                                isActivePath(option.url)
                                    ? 'bg-teal-600 text-white shadow-sm'
                                    : 'text-slate-400 hover:bg-white/5 hover:text-slate-200'
                            ]"
                            :title="!isExpanded ? option.nombre : ''"
                            :aria-current="isActivePath(option.url) ? 'page' : undefined"
                        >
                            <i :class="option.icono" class="text-base w-4 text-center flex-shrink-0" aria-hidden="true"></i>
                            <span v-if="isExpanded" class="truncate font-medium">{{ option.nombre }}</span>
                        </Link>
                    </li>
                </ul>
            </template>
            <template v-if="platformItems.length">
                <div v-if="isExpanded" class="px-4 pt-4 pb-1">
                    <span class="text-[10px] font-bold uppercase tracking-widest" style="color: #4B5563;">
                        Plataforma
                    </span>
                </div>
                <ul class="mt-0.5 space-y-0.5 px-2">
                    <li v-for="option in platformItems" :key="option.id">
                        <Link
                            :href="option.url"
                            class="flex items-center gap-3 rounded-lg text-sm transition-all duration-150 outline-none focus-visible:ring-2 focus-visible:ring-teal-400"
                            :class="[
                                isExpanded ? 'px-3 py-2' : 'justify-center p-2.5',
                                isActivePath(option.url)
                                    ? 'bg-teal-600 text-white shadow-sm'
                                    : 'text-slate-400 hover:bg-white/5 hover:text-slate-200'
                            ]"
                            :title="!isExpanded ? option.nombre : ''"
                            :aria-current="isActivePath(option.url) ? 'page' : undefined"
                        >
                            <i :class="option.icono" class="text-base w-4 text-center flex-shrink-0" aria-hidden="true"></i>
                            <span v-if="isExpanded" class="truncate font-medium">{{ option.nombre }}</span>
                        </Link>
                    </li>
                </ul>
                <div v-if="!isExpanded && menuGroups.length" class="mx-3 my-2 border-t" style="border-color: #1E2633;"></div>
            </template>
            <template v-for="group in menuGroups" :key="group.id">
                <!-- Group label (expanded) -->
                <div
                    v-if="isExpanded"
                    @click="toggleGroup(group.id)"
                    class="flex items-center justify-between px-4 pt-4 pb-1 cursor-pointer select-none"
                >
                    <span class="text-[10px] font-bold uppercase tracking-widest" style="color: #4B5563;">
                        {{ group.nombre }}
                    </span>
                    <i
                        class="pi pi-chevron-down text-[9px] transition-transform duration-200"
                        style="color: #374151;"
                        :class="openGroupIds.has(group.id) ? '' : '-rotate-90'"
                    ></i>
                </div>

                <!-- Divider (collapsed) -->
                <div
                    v-if="!isExpanded && group !== menuGroups[0]"
                    class="mx-3 my-2 border-t"
                    style="border-color: #1E2633;"
                ></div>

                <!-- Items -->
                <ul
                    v-show="!isExpanded || openGroupIds.has(group.id)"
                    class="mt-0.5 space-y-0.5 px-2"
                >
                    <li v-for="option in group.opciones" :key="option.id">
                        <Link
                            :href="option.url"
                            class="flex items-center gap-3 rounded-lg text-sm transition-all duration-150 outline-none"
                            :class="[
                                isExpanded ? 'px-3 py-2' : 'justify-center p-2.5',
                                isActivePath(option.url)
                                    ? 'bg-teal-600 text-white shadow-sm'
                                    : 'text-slate-400 hover:bg-white/5 hover:text-slate-200'
                            ]"
                            :title="!isExpanded ? option.nombre : ''"
                        >
                            <i :class="option.icono" class="text-base w-4 text-center flex-shrink-0"></i>
                            <span v-if="isExpanded" class="truncate font-medium">{{ option.nombre }}</span>
                        </Link>
                    </li>
                </ul>
            </template>
        </nav>

        <!-- Pin toggle (en móvil: cerrar el panel) -->
        <div v-if="mobile" class="p-2 border-t flex-shrink-0" style="border-color: #1E2633;">
            <button @click="emit('toggle-pin')" class="w-full flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-400 hover:text-slate-200 hover:bg-white/5">
                <i class="pi pi-times text-sm" aria-hidden="true"></i><span class="text-xs">Cerrar menú</span>
            </button>
        </div>
        <div v-else class="p-2 border-t flex-shrink-0" style="border-color: #1E2633;">
            <button
                @click="emit('toggle-pin')"
                class="w-full flex items-center gap-3 rounded-lg transition-colors duration-150 text-sm"
                :class="[
                    isExpanded ? 'px-3 py-2' : 'justify-center p-2.5',
                    'text-slate-600 hover:text-slate-400 hover:bg-white/5'
                ]"
                :title="!isExpanded ? (isPinned ? 'Sidebar fijado' : 'Sidebar flotante') : ''"
            >
                <i class="text-sm flex-shrink-0" :class="isPinned ? 'pi pi-lock text-teal-400' : 'pi pi-lock-open'"></i>
                <span v-if="isExpanded" class="text-xs">{{ isPinned ? "Fijado" : "Flotante" }}</span>
            </button>
        </div>
    </aside>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from "vue";
import { router } from "@inertiajs/vue3";
import TopBar from "@/Layouts/Partials/TopBar.vue";
import SideBar from "@/Layouts/Partials/SideBar.vue";
import ConfirmDialog from "primevue/confirmdialog";
import Toast from "primevue/toast";

const isSidebarPinned = ref(true);
const toggleSidebarPin = () => {
    isSidebarPinned.value = !isSidebarPinned.value;
};

// Pantallas chicas (< 768 px): el menú lateral es un panel que se abre con el botón de
// menú de la barra superior; no ocupa el ancho del contenido.
const mobile = ref(false);
const menuOpen = ref(false);
let mq = null;
const syncMobile = () => {
    mobile.value = !!mq?.matches;
    if (!mobile.value) menuOpen.value = false;
};
const onKey = (e) => e.key === "Escape" && (menuOpen.value = false);
let offNavigate = null;
onMounted(() => {
    mq = window.matchMedia("(max-width: 767px)");
    syncMobile();
    mq.addEventListener("change", syncMobile);
    window.addEventListener("keydown", onKey);
    offNavigate = router.on("navigate", () => (menuOpen.value = false));
});
onBeforeUnmount(() => {
    mq?.removeEventListener("change", syncMobile);
    window.removeEventListener("keydown", onKey);
    offNavigate?.();
});
</script>

<template>
    <div class="min-h-screen bg-[var(--odonto-bg)] text-[var(--odonto-text)]">
        <a href="#main-content" class="odonto-skip-link">Ir al contenido principal</a>
        <ConfirmDialog />
        <Toast />

        <div class="flex h-screen">
            <SideBar v-if="!mobile" :is-pinned="isSidebarPinned" @toggle-pin="toggleSidebarPin" />

            <!-- Móvil: panel superpuesto con fondo -->
            <template v-else>
                <div v-if="menuOpen" class="fixed inset-0 z-40 bg-[#17344D]/50 backdrop-blur-[1px]" aria-hidden="true" @click="menuOpen = false"></div>
                <div id="menu-movil" class="fixed inset-y-0 left-0 z-50 flex transition-transform duration-200 ease-out"
                    :class="menuOpen ? 'translate-x-0' : '-translate-x-full'" :aria-hidden="!menuOpen" :inert="!menuOpen || undefined">
                    <SideBar :is-pinned="true" mobile @toggle-pin="menuOpen = false" />
                </div>
            </template>

            <div class="flex-1 flex flex-col overflow-hidden min-w-0">
                <TopBar :mobile="mobile" :menu-open="menuOpen" @toggle-menu="menuOpen = !menuOpen" />
                <main id="main-content" class="flex-1 overflow-y-auto" tabindex="-1">
                    <slot />
                </main>
            </div>
        </div>
    </div>
</template>

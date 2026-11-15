<script setup>
import { ref } from "vue";
import TopBar from "@/Layouts/Partials/TopBar.vue";
import SideBar from "@/Layouts/Partials/SideBar.vue";
import ConfirmDialog from "primevue/confirmdialog";
import Toast from "primevue/toast";

const isSidebarPinned = ref(true);
const toggleSidebarPin = () => {
    isSidebarPinned.value = !isSidebarPinned.value;
};
</script>

<template>
    <div class="min-h-screen bg-slate-50 dark:bg-[#070d14]">
        <ConfirmDialog />
        <Toast />

        <div class="flex h-screen">
            <SideBar
                :is-pinned="isSidebarPinned"
                @toggle-pin="toggleSidebarPin"
            />

            <div class="flex-1 flex flex-col overflow-hidden min-w-0">
                <TopBar />
                <main class="flex-1 overflow-y-auto">
                    <slot />
                </main>
            </div>
        </div>
    </div>
</template>

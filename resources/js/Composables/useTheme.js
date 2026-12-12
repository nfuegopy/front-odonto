import { ref } from "vue";
import { router } from "@inertiajs/vue3";

const STORAGE_KEY = "theme_mode";

function readStoredMode() {
    if (typeof window === "undefined") return "light";
    try {
        return window.localStorage.getItem(STORAGE_KEY) === "dark" ? "dark" : "light";
    } catch {
        return "light";
    }
}

// Estado singleton compartido entre navegaciones de Inertia (TopBar se remonta en cada página).
const mode = ref(readStoredMode());
let listenerAttached = false;

export function applyThemeMode(currentMode) {
    if (typeof document === "undefined") return;
    const isDark = currentMode === "dark";
    const root = document.documentElement;
    root.classList.toggle("dark", isDark);      // Tailwind dark:
    root.classList.toggle("dark-mode", isDark); // PrimeVue darkModeSelector
    root.style.colorScheme = isDark ? "dark" : "light";
    if (typeof window !== "undefined") {
        try {
            window.localStorage.setItem(STORAGE_KEY, isDark ? "dark" : "light");
        } catch {
            // Ignorar si localStorage no está disponible
        }
    }
}

export function initTheme() {
    mode.value = readStoredMode();
    applyThemeMode(mode.value);
    if (!listenerAttached && typeof window !== "undefined") {
        listenerAttached = true;
        // Reaplicar tras cada navegación Inertia para evitar cualquier desincronización.
        router.on("navigate", () => applyThemeMode(mode.value));
    }
}

export function useTheme() {
    const toggleMode = () => {
        mode.value = mode.value === "light" ? "dark" : "light";
        applyThemeMode(mode.value);
    };

    const setMode = (nextMode) => {
        mode.value = nextMode === "dark" ? "dark" : "light";
        applyThemeMode(mode.value);
    };

    return { mode, toggleMode, setMode };
}

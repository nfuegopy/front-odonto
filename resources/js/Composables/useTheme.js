import { ref, onMounted } from "vue";

export function useTheme() {
    const mode = ref(localStorage.getItem("theme_mode") || "light");

    const applyMode = (currentMode) => {
        if (currentMode === "dark") {
            document.documentElement.classList.add("dark");      // Tailwind dark:
            document.documentElement.classList.add("dark-mode"); // PrimeVue
        } else {
            document.documentElement.classList.remove("dark");
            document.documentElement.classList.remove("dark-mode");
        }
        localStorage.setItem("theme_mode", currentMode);
    };

    const toggleMode = () => {
        const newMode = mode.value === "light" ? "dark" : "light";
        mode.value = newMode;
        applyMode(newMode);
    };

    onMounted(() => {
        applyMode(mode.value);
    });

    return { mode, toggleMode };
}

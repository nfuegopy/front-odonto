import "./bootstrap";
import "../css/app.css";

import { createApp, h } from "vue";
import { createInertiaApp } from "@inertiajs/vue3";
import { resolvePageComponent } from "laravel-vite-plugin/inertia-helpers";
import { ZiggyVue } from "../../vendor/tightenco/ziggy";

import PrimeVue from "primevue/config";
import Aura from "@primeuix/themes/aura";
import { definePreset } from "@primeuix/themes";
import "primeicons/primeicons.css";

// --- ¡ASEGÚRATE DE TENER ESTAS LÍNEAS! ---
import ConfirmationService from "primevue/confirmationservice";
import ToastService from "primevue/toastservice";
import ConfirmDialog from "primevue/confirmdialog";
import Toast from "primevue/toast";
import Tooltip from "primevue/tooltip";

const appName = import.meta.env.VITE_APP_NAME || "Sistema Odontológico";

// Aura con primario teal (identidad clínica).
const OdontoPreset = definePreset(Aura, {
    semantic: {
        primary: {
            50: "{teal.50}", 100: "{teal.100}", 200: "{teal.200}", 300: "{teal.300}",
            400: "{teal.400}", 500: "{teal.500}", 600: "{teal.600}", 700: "{teal.700}",
            800: "{teal.800}", 900: "{teal.900}", 950: "{teal.950}",
        },
    },
});

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob("./Pages/**/*.vue")
        ),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue, window.Ziggy);

        app.use(PrimeVue, {
            theme: {
                preset: OdontoPreset,
                options: {
                    darkModeSelector: ".dark-mode",
                },
            },
            ripple: true,
        });

        // --- ¡Y ASEGÚRATE DE QUE ESTÉN REGISTRADOS AQUÍ! ---
        app.use(ConfirmationService); // <-- Esta línea es crucial para el diálogo de confirmación.
        app.use(ToastService);
        app.component("ConfirmDialog", ConfirmDialog);
        app.component("Toast", Toast);
        app.directive("tooltip", Tooltip);
        app.mount(el);
    },
    progress: {
        color: "#0D9488",
    },
});

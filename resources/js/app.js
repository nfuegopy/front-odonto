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
import primevueEs from "@/Support/primevueEs";
import { initTheme } from "@/Composables/useTheme";

const appName = "Tesaia";

// Aura tematizado completamente para Tesaia (PrimeVue 4 design tokens).
const OdontoPreset = definePreset(Aura, {
    semantic: {
        primary: {
            50: "#edf8f7",
            100: "#d4efed",
            200: "#aadfdd",
            300: "#74c8c5",
            400: "#3caaa8",
            500: "#1e9193",
            600: "#137e81",
            700: "#0f686b",
            800: "#105356",
            900: "#124549",
            950: "#0a2a2d",
        },
        focusRing: {
            width: "2px",
            style: "solid",
            color: "{primary.500}",
            offset: "2px",
        },
        formField: {
            borderRadius: "0.625rem",
            paddingX: "0.875rem",
            paddingY: "0.625rem",
        },
        colorScheme: {
            light: {
                surface: {
                    0: "#ffffff",
                    50: "#f5f8fa",
                    100: "#edf2f6",
                    200: "#dce5ec",
                    300: "#c3d1dc",
                    400: "#8da2b5",
                    500: "#52657a",
                    600: "#394d63",
                    700: "#263b52",
                    800: "#17344d",
                    900: "#102436",
                    950: "#091622",
                },
                primary: {
                    color: "#137e81",
                    contrastColor: "#ffffff",
                    hoverColor: "#0f686b",
                    activeColor: "#105356",
                },
                formField: {
                    background: "#ffffff",
                    borderColor: "#cbd8e2",
                    hoverBorderColor: "#74c8c5",
                    focusBorderColor: "#137e81",
                    color: "#17344d",
                    placeholderColor: "#7a8fa3",
                },
                content: {
                    background: "#ffffff",
                    borderColor: "#dce5ec",
                    color: "#17344d",
                },
            },
            dark: {
                surface: {
                    0: "#edf4f7",
                    50: "#d4e2ea",
                    100: "#adc3d1",
                    200: "#82a0b4",
                    300: "#5e7f96",
                    400: "#406076",
                    500: "#2a4457",
                    600: "#23394a",
                    700: "#1b2e3d",
                    800: "#162634",
                    900: "#0f1c26",
                    950: "#09121a",
                },
                primary: {
                    color: "#3caaa8",
                    contrastColor: "#0a2a2d",
                    hoverColor: "#74c8c5",
                    activeColor: "#1e9193",
                },
                content: {
                    background: "#162634",
                    borderColor: "#23394a",
                    color: "#edf4f7",
                },
            },
        },
    },
    components: {
        button: {
            root: {
                borderRadius: "0.625rem",
                fontWeight: "600",
                paddingX: "1rem",
                paddingY: "0.6rem",
            },
        },
        card: {
            root: {
                borderRadius: "0.875rem",
                shadow: "0 1px 2px 0 rgba(23, 52, 77, 0.04)",
            },
        },
        dialog: {
            root: {
                borderRadius: "1rem",
            },
            header: {
                padding: "1.25rem 1.5rem 0.75rem",
            },
            content: {
                padding: "0 1.5rem 1.5rem",
            },
        },
        datatable: {
            headerCell: {
                padding: "0.75rem 1rem",
            },
            bodyCell: {
                padding: "0.75rem 1rem",
            },
            colorScheme: {
                light: {
                    headerCell: {
                        background: "#f5f8fa",
                        color: "#52657a",
                        borderColor: "#dce5ec",
                    },
                    row: {
                        background: "#ffffff",
                        color: "#17344d",
                        hoverBackground: "#edf8f7",
                    },
                },
                dark: {
                    headerCell: {
                        background: "#0f1c26",
                        color: "#9cb3c4",
                        borderColor: "#23394a",
                    },
                    row: {
                        background: "#162634",
                        color: "#edf4f7",
                        hoverBackground: "#1e3345",
                    },
                },
            },
        },
        tag: {
            root: {
                borderRadius: "9999px",
                fontSize: "0.7rem",
                fontWeight: "600",
                padding: "0.22rem 0.6rem",
            },
        },
        selectbutton: {
            root: {
                borderRadius: "0.625rem",
            },
        },
        message: {
            root: {
                borderRadius: "0.75rem",
            },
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
        initTheme();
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
            locale: primevueEs,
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
        color: "#137E81",
    },
});

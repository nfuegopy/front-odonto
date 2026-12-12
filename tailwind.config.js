// tailwind.config.js

import defaultTheme from "tailwindcss/defaultTheme";
import forms from "@tailwindcss/forms";

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: "class",
    content: [
        "./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php",
        "./storage/framework/views/*.php",
        "./resources/views/**/*.blade.php",
        "./resources/js/**/*.vue",
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ["Figtree", ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Legacy tokens — mantienen compatibilidad con componentes CRUD existentes
                "dark-primary": "#1E293B",
                "dark-secondary": "#293548",
                "blue-accent": "#4F46E5",   // actualizado a indigo
                "text-light": "#94A3B8",
                "text-primary": "#F8FAFC",
                // Nuevos tokens del rediseño (compatibilidad)
                "app-bg": "#17344D",
                "app-border": "#244969",
                "app-surface": "#162634",
                // Sistema de diseño odontológico — OdontoNex (prototipo v0.1)
                odonto: {
                    primary: "#137E81",
                    "primary-hover": "#0F686B",
                    deep: "#17344D",
                    "deep-hover": "#1E4260",
                    mint: "#EDF8F7",
                    "mint-border": "#C7E6E4",
                    bg: "#F5F8FA",
                    surface: "#FFFFFF",
                    border: "#DCE5EC",
                    muted: "#52657A",
                },
            },
        },
    },

    plugins: [forms],
};

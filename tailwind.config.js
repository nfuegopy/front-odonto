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
                // Nuevos tokens del rediseño
                "app-bg": "#0D1117",        // fondo sidebar y login
                "app-border": "#1E2633",    // bordes sutiles
                "app-surface": "#161B22",   // inputs, cards internas
            },
        },
    },

    plugins: [forms],
};

<script>
/*
 * V1-2a — Captura del token de activación (nivel de módulo).
 *
 * Corre UNA vez, al cargar el módulo de la página, ANTES de que Inertia procese la
 * visita inicial. Inertia copia `window.location.hash` en `page.url` y lo guarda en
 * `history.state`; si el fragmento se retira recién al montar el componente, el token
 * queda en el historial (D1) y cualquier remontaje (volver desde /login, redirecciones)
 * lo pierde y muestra "enlace ausente" (D2).
 *
 * El token queda solo en esta variable de módulo mientras viva la pestaña: nunca en
 * localStorage/sessionStorage, props, consola ni URL.
 */
const TOKEN_PATTERN = /^[A-Za-z0-9_-]{16,128}$/;
let capturedToken = "";

export function captureActivationToken() {
    if (typeof window === "undefined") return capturedToken;
    const hash = window.location.hash.startsWith("#") ? window.location.hash.slice(1) : "";
    const fromHash = new URLSearchParams(hash).get("token") ?? "";
    if (TOKEN_PATTERN.test(fromHash)) capturedToken = fromHash;

    // Retira el fragmento de la barra y de history.state, sin crear entradas nuevas.
    const clean = window.location.pathname + window.location.search;
    const state = window.history.state;
    const stateUrl = state && typeof state === "object" && typeof state.url === "string" ? state.url : null;
    if (window.location.hash || (stateUrl && stateUrl.includes("#"))) {
        const cleanState = stateUrl ? { ...state, url: stateUrl.split("#")[0] } : state;
        window.history.replaceState(cleanState, "", clean);
    }
    return capturedToken;
}

export function forgetActivationToken() {
    capturedToken = "";
}

captureActivationToken();
</script>

<script setup>
import { onMounted, ref } from "vue";
import { route } from "ziggy-js";
import { Head, Link, useForm } from "@inertiajs/vue3";
import Button from "primevue/button";
import Password from "primevue/password";
import Message from "primevue/message";
import AppLogo from "@/Components/AppLogo.vue";

const form = useForm({ token: captureActivationToken(), password: "", password_confirmation: "" });
const tokenFound = ref(TOKEN_PATTERN.test(form.token));

onMounted(() => {
    // Segunda pasada por si Inertia volvió a escribir el estado durante la carga.
    const token = captureActivationToken();
    if (token && !form.token) form.token = token;
    tokenFound.value = TOKEN_PATTERN.test(form.token);
});

const submit = () => {
    form.post(route("activar-cuenta.store"), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => forgetActivationToken(),
        onFinish: () => form.reset("password", "password_confirmation"),
    });
};

const inputPt = {
    pcInputText: { root: { style: "background:#161B22; border-color:#30363D; color:#F0F6FC; width:100%;" } },
};
</script>

<template>
    <Head title="Activar cuenta" />

    <div class="min-h-screen flex items-center justify-center p-6" style="background: #0d1117">
        <div class="w-full max-w-sm">
            <div class="flex justify-center mb-8">
                <AppLogo :size="44" :show-text="true" />
            </div>

            <div class="mb-6">
                <h1 class="text-2xl font-bold text-white">Activar tu cuenta</h1>
                <p class="text-slate-400 text-sm mt-1">Elegí tu contraseña para confirmar tu correo y entrar al sistema.</p>
            </div>

            <Message v-if="!tokenFound && !form.errors.token" severity="warn" :closable="false">
                No encontramos un enlace de activación en esta página. Si ya activaste tu cuenta, iniciá sesión.
                Si no, abrí el enlace exactamente como llegó en el correo o pedí uno nuevo al administrador.
            </Message>

            <template v-else>
                <Message v-if="form.errors.token" severity="error" :closable="false" class="mb-4">
                    {{ form.errors.token }}
                </Message>
                <Message v-if="form.errors.general" severity="error" :closable="false" class="mb-4">
                    {{ form.errors.general }}
                </Message>

                <form v-if="!form.errors.token" class="space-y-4" novalidate @submit.prevent="submit">
                    <div>
                        <label for="password" class="block text-xs font-medium text-slate-400 mb-1.5 uppercase tracking-wide">
                            Nueva contraseña
                        </label>
                        <Password
                            v-model="form.password"
                            input-id="password"
                            :feedback="false"
                            toggle-mask
                            autocomplete="new-password"
                            :invalid="!!form.errors.password"
                            aria-describedby="password-help password-error"
                            class="w-full"
                            :pt="inputPt"
                        />
                        <p id="password-help" class="text-slate-500 text-xs mt-1">Mínimo 8 caracteres.</p>
                        <p v-if="form.errors.password" id="password-error" class="text-red-400 text-xs mt-1" role="alert">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-medium text-slate-400 mb-1.5 uppercase tracking-wide">
                            Repetir contraseña
                        </label>
                        <Password
                            v-model="form.password_confirmation"
                            input-id="password_confirmation"
                            :feedback="false"
                            toggle-mask
                            autocomplete="new-password"
                            class="w-full"
                            :pt="inputPt"
                        />
                    </div>

                    <Button
                        type="submit"
                        label="Activar cuenta"
                        icon="pi pi-check"
                        class="w-full"
                        :loading="form.processing"
                        :disabled="form.processing || !form.password || !form.password_confirmation"
                    />
                </form>
            </template>

            <p class="text-center text-sm text-slate-500 mt-8">
                ¿Ya activaste tu cuenta?
                <Link :href="route('login')" class="text-teal-400 hover:text-teal-300">Iniciar sesión</Link>
            </p>
        </div>
    </div>
</template>

<script>
/*
 * V1-2a — Captura del token de activación (nivel de módulo).
 * Solo en memoria: nunca storage, props, consola ni URL.
 */
const TOKEN_PATTERN = /^[A-Za-z0-9_-]{16,128}$/;
let capturedToken = "";

export function captureActivationToken() {
    if (typeof window === "undefined") return capturedToken;
    const hash = window.location.hash.startsWith("#") ? window.location.hash.slice(1) : "";
    const fromHash = new URLSearchParams(hash).get("token") ?? "";
    if (TOKEN_PATTERN.test(fromHash)) capturedToken = fromHash;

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

const inputPt = { pcInputText: { root: { class: "w-full" } } };
</script>

<template>
    <Head title="Activar cuenta" />

    <main class="min-h-screen flex items-center justify-center p-6 bg-odonto-bg dark:bg-[#0f1c26]">
        <div class="w-full max-w-md">
            <div class="flex justify-center mb-7">
                <AppLogo :size="44" :show-text="true" tone="light" />
            </div>

            <div class="odonto-card p-7 sm:p-8 shadow-[0_8px_30px_rgba(23,52,77,0.06)]">
                <div class="mb-6">
                    <h1 class="text-2xl font-bold tracking-tight text-odonto-deep dark:text-white">Activar tu cuenta</h1>
                    <p class="text-odonto-muted dark:text-slate-400 text-sm mt-1">Elegí tu contraseña para confirmar tu correo y entrar al sistema.</p>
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
                            <label for="password" class="block text-sm font-medium text-odonto-deep dark:text-slate-200 mb-1.5">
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
                            <p id="password-help" class="text-odonto-muted dark:text-slate-400 text-xs mt-1">Mínimo 8 caracteres.</p>
                            <p v-if="form.errors.password" id="password-error" class="text-rose-600 dark:text-rose-400 text-xs mt-1" role="alert">
                                {{ form.errors.password }}
                            </p>
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-sm font-medium text-odonto-deep dark:text-slate-200 mb-1.5">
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

                <p class="text-center text-sm text-odonto-muted dark:text-slate-400 mt-6 pt-5 border-t border-[var(--odonto-border)]">
                    ¿Ya activaste tu cuenta?
                    <Link :href="route('login')" class="font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline ml-1">
                        Iniciar sesión
                    </Link>
                </p>
            </div>
        </div>
    </main>
</template>

<script setup>
import { route } from "ziggy-js";
import { Head, Link, useForm } from "@inertiajs/vue3";
import Button from "primevue/button";
import InputText from "primevue/inputtext";
import Password from "primevue/password";
import Message from "primevue/message";
import AppLogo from "@/Components/AppLogo.vue";

/*
 * El código llega por correo y el usuario lo pega aquí. Vive solo en el estado del
 * formulario: no se guarda en storage, URL, consola ni historial. Tras cada envío se
 * limpian las contraseñas; el código se limpia si la API lo rechaza.
 */
defineProps({ status: { type: String, default: null } });

const form = useForm({ code: "", password: "", password_confirmation: "" });

const submit = () => {
    form.transform((data) => ({ ...data, code: data.code.trim() })).post(route("password.store"), {
        preserveScroll: true,
        onError: (errors) => {
            if (errors.code) form.reset("code");
        },
        onFinish: () => form.reset("password", "password_confirmation"),
    });
};

const passwordPt = { pcInputText: { root: { class: "w-full" } } };
</script>

<template>
    <Head title="Nueva contraseña" />

    <main class="min-h-screen flex items-center justify-center p-6 bg-odonto-bg dark:bg-[#0f1c26]">
        <div class="w-full max-w-md">
            <div class="flex justify-center mb-7">
                <AppLogo :size="44" :show-text="true" tone="light" />
            </div>

            <div class="odonto-card p-7 sm:p-8 shadow-[0_8px_30px_rgba(23,52,77,0.06)]">
                <div class="mb-6">
                    <h1 class="text-2xl font-bold tracking-tight text-odonto-deep dark:text-white">Elegí tu contraseña nueva</h1>
                    <p class="text-odonto-muted dark:text-slate-400 text-sm mt-1">Pegá el código que te enviamos por correo y definí la contraseña.</p>
                </div>

                <Message v-if="status" severity="success" :closable="false" class="mb-4">{{ status }}</Message>
                <Message v-if="form.errors.general" severity="error" :closable="false" class="mb-4">
                    {{ form.errors.general }}
                </Message>
                <Message v-if="form.errors.code" severity="error" :closable="false" class="mb-4">
                    {{ form.errors.code }}
                    <Link :href="route('password.request')" class="underline ml-1">Pedir un código nuevo</Link>
                </Message>

                <form class="space-y-4" novalidate @submit.prevent="submit">
                    <div>
                        <label for="code" class="block text-sm font-medium text-odonto-deep dark:text-slate-200 mb-1.5">
                            Código de recuperación
                        </label>
                        <InputText
                            id="code"
                            v-model="form.code"
                            autocomplete="one-time-code"
                            spellcheck="false"
                            autocapitalize="off"
                            class="w-full font-mono"
                            :invalid="!!form.errors.code"
                            aria-describedby="code-help"
                        />
                        <p id="code-help" class="text-odonto-muted dark:text-slate-400 text-xs mt-1">Vence 1 hora después de pedirlo y sirve una sola vez.</p>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-odonto-deep dark:text-slate-200 mb-1.5">
                            Contraseña nueva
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
                            :pt="passwordPt"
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
                            :pt="passwordPt"
                        />
                    </div>

                    <Button
                        type="submit"
                        label="Guardar contraseña"
                        icon="pi pi-check"
                        class="w-full"
                        :loading="form.processing"
                        :disabled="form.processing || !form.code || !form.password || !form.password_confirmation"
                    />
                </form>

                <p class="text-center text-sm mt-6 pt-5 border-t border-[var(--odonto-border)]">
                    <Link :href="route('login')" class="font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline">
                        Volver al inicio de sesión
                    </Link>
                </p>
            </div>
        </div>
    </main>
</template>

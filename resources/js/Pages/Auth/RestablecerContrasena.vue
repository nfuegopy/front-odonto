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

const darkInput = { root: { style: "background:#161B22; border-color:#30363D; color:#F0F6FC;" } };
const passwordPt = {
    pcInputText: { root: { style: "background:#161B22; border-color:#30363D; color:#F0F6FC; width:100%;" } },
};
</script>

<template>
    <Head title="Nueva contraseña" />

    <div class="min-h-screen flex items-center justify-center p-6" style="background: #0d1117">
        <div class="w-full max-w-sm">
            <div class="flex justify-center mb-8">
                <AppLogo :size="44" :show-text="true" />
            </div>

            <div class="mb-6">
                <h1 class="text-2xl font-bold text-white">Elegí tu contraseña nueva</h1>
                <p class="text-slate-400 text-sm mt-1">Pegá el código que te enviamos por correo y definí la contraseña.</p>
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
                    <label for="code" class="block text-xs font-medium text-slate-400 mb-1.5 uppercase tracking-wide">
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
                        :pt="darkInput"
                    />
                    <p id="code-help" class="text-slate-500 text-xs mt-1">Vence 1 hora después de pedirlo y sirve una sola vez.</p>
                </div>

                <div>
                    <label for="password" class="block text-xs font-medium text-slate-400 mb-1.5 uppercase tracking-wide">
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

            <p class="text-center text-sm text-slate-500 mt-8">
                <Link :href="route('login')" class="text-teal-400 hover:text-teal-300">Volver al inicio de sesión</Link>
            </p>
        </div>
    </div>
</template>

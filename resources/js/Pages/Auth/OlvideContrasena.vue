<script setup>
import { route } from "ziggy-js";
import { Head, Link, useForm } from "@inertiajs/vue3";
import Button from "primevue/button";
import InputText from "primevue/inputtext";
import Message from "primevue/message";
import AppLogo from "@/Components/AppLogo.vue";

defineProps({ status: { type: String, default: null } });

const form = useForm({ email: "" });

const submit = () => {
    form.post(route("password.email"), { preserveScroll: true });
};
</script>

<template>
    <Head title="Recuperar contraseña" />

    <div class="min-h-screen flex items-center justify-center p-6" style="background: #0d1117">
        <div class="w-full max-w-sm">
            <div class="flex justify-center mb-8">
                <AppLogo :size="44" :show-text="true" />
            </div>

            <div class="mb-6">
                <h1 class="text-2xl font-bold text-white">¿Olvidaste tu contraseña?</h1>
                <p class="text-slate-400 text-sm mt-1">
                    Ingresá el correo de tu cuenta y te enviaremos un código para elegir una contraseña nueva.
                </p>
            </div>

            <Message v-if="status" severity="success" :closable="false" class="mb-4">{{ status }}</Message>
            <Message v-if="form.errors.general" severity="error" :closable="false" class="mb-4">
                {{ form.errors.general }}
            </Message>

            <form class="space-y-4" novalidate @submit.prevent="submit">
                <div>
                    <label for="email" class="block text-xs font-medium text-slate-400 mb-1.5 uppercase tracking-wide">
                        Correo electrónico
                    </label>
                    <InputText
                        id="email"
                        v-model="form.email"
                        type="email"
                        autocomplete="email"
                        placeholder="usuario@correo.com"
                        class="w-full"
                        :invalid="!!form.errors.email"
                        aria-describedby="email-error"
                        :pt="{ root: { style: 'background:#161B22; border-color:#30363D; color:#F0F6FC;' } }"
                    />
                    <p v-if="form.errors.email" id="email-error" class="text-red-400 text-xs mt-1" role="alert">
                        {{ form.errors.email }}
                    </p>
                </div>

                <Button
                    type="submit"
                    label="Enviar código"
                    icon="pi pi-envelope"
                    class="w-full"
                    :loading="form.processing"
                    :disabled="form.processing || !form.email"
                />
            </form>

            <div class="flex justify-between text-sm mt-8">
                <Link :href="route('login')" class="text-slate-400 hover:text-slate-200">
                    <i class="pi pi-arrow-left text-xs mr-1" aria-hidden="true"></i>Volver al inicio de sesión
                </Link>
                <Link :href="route('password.reset')" class="text-teal-400 hover:text-teal-300">Ya tengo un código</Link>
            </div>
        </div>
    </div>
</template>

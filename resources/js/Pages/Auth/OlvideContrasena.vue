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

    <main class="min-h-screen flex items-center justify-center p-6 bg-odonto-bg dark:bg-[#0f1c26]">
        <div class="w-full max-w-md">
            <div class="flex justify-center mb-7">
                <AppLogo :size="44" :show-text="true" tone="light" />
            </div>

            <div class="odonto-card p-7 sm:p-8 shadow-[0_8px_30px_rgba(23,52,77,0.06)]">
                <div class="mb-6">
                    <h1 class="text-2xl font-bold tracking-tight text-odonto-deep dark:text-white">¿Olvidaste tu contraseña?</h1>
                    <p class="text-odonto-muted dark:text-slate-400 text-sm mt-1">
                        Ingresá el correo de tu cuenta y te enviaremos un código para elegir una contraseña nueva.
                    </p>
                </div>

                <Message v-if="status" severity="success" :closable="false" class="mb-4">{{ status }}</Message>
                <Message v-if="form.errors.general" severity="error" :closable="false" class="mb-4">
                    {{ form.errors.general }}
                </Message>

                <form class="space-y-4" novalidate @submit.prevent="submit">
                    <div>
                        <label for="email" class="block text-sm font-medium text-odonto-deep dark:text-slate-200 mb-1.5">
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
                        />
                        <p v-if="form.errors.email" id="email-error" class="text-rose-600 dark:text-rose-400 text-xs mt-1.5" role="alert">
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

                <div class="flex flex-wrap justify-between gap-2 text-sm mt-6 pt-5 border-t border-[var(--odonto-border)]">
                    <Link :href="route('login')" class="text-odonto-muted dark:text-slate-400 hover:text-odonto-deep dark:hover:text-white">
                        <i class="pi pi-arrow-left text-xs mr-1" aria-hidden="true"></i>Volver al ingreso
                    </Link>
                    <Link :href="route('password.reset')" class="font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline">
                        Ya tengo un código
                    </Link>
                </div>
            </div>
        </div>
    </main>
</template>

<script setup>
import { onMounted, ref } from "vue";
import { route } from "ziggy-js";
import { Head, Link, useForm } from "@inertiajs/vue3";
import Button from "primevue/button";
import Password from "primevue/password";
import Message from "primevue/message";
import AppLogo from "@/Components/AppLogo.vue";

/*
 * V1-2a — Activación de cuenta.
 * El token llega en el fragmento (#token=…), que el navegador no envía al servidor.
 * Se captura en memoria, se retira de la barra de direcciones y del historial,
 * y solo viaja en el cuerpo del POST. Nunca se guarda en localStorage/sessionStorage
 * ni se imprime en consola.
 */
const tokenFound = ref(null); // null = leyendo, true/false luego de leer el fragmento

const form = useForm({ token: "", password: "", password_confirmation: "" });

onMounted(() => {
    const hash = window.location.hash.startsWith("#") ? window.location.hash.slice(1) : "";
    const token = new URLSearchParams(hash).get("token") ?? "";
    // Retira el fragmento sin recargar ni crear entrada nueva en el historial.
    if (window.location.hash) {
        window.history.replaceState(window.history.state, "", window.location.pathname + window.location.search);
    }
    form.token = token;
    tokenFound.value = /^[A-Za-z0-9_-]{16,128}$/.test(token);
});

const submit = () => {
    form.post(route("activar-cuenta.store"), {
        preserveScroll: true,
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

            <div v-if="tokenFound === null" class="text-slate-400 text-sm" role="status">
                <i class="pi pi-spin pi-spinner mr-2" aria-hidden="true"></i>Verificando enlace…
            </div>

            <Message v-else-if="tokenFound === false && !form.errors.token" severity="error" :closable="false">
                El enlace está incompleto o no es válido. Abrí el enlace exactamente como llegó en el correo, o pedí uno nuevo al administrador.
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

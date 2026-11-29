<script setup>
import { route } from "ziggy-js";
import { Head, Link, useForm } from "@inertiajs/vue3";
import Button from "primevue/button";
import InputText from "primevue/inputtext";
import Checkbox from "primevue/checkbox";
import Message from "primevue/message";
import AppLogo from "@/Components/AppLogo.vue";

defineProps({ canResetPassword: Boolean, status: String });

const form = useForm({ email: "", password: "", remember: false });
const submit = () => {
    form.post(route("login"), {
        onFinish: () => form.reset("password"),
    });
};
</script>

<template>
    <Head title="Acceso al Sistema" />

    <div class="min-h-screen flex" style="background: #0D1117;">
        <!-- Left panel — branding -->
        <div class="hidden lg:flex lg:w-2/5 flex-col justify-between p-12" style="background: #0D1117; border-right: 1px solid #1E2633;">
            <AppLogo :size="40" :show-text="true" />

            <div>
                <h1 class="text-3xl font-bold text-white leading-tight">
                    Tu consultorio,<br />
                    <span class="text-teal-400">ordenado y seguro.</span>
                </h1>
                <p class="mt-4 text-slate-400 text-sm leading-relaxed max-w-xs">
                    Plataforma de gestión odontológica para consultorios y clínicas de Paraguay.
                </p>

                <div class="mt-10 flex flex-col gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-teal-600/20 flex items-center justify-center flex-shrink-0">
                            <i class="pi pi-users text-teal-400 text-sm"></i>
                        </div>
                        <p class="text-slate-400 text-sm">Usuarios, roles y permisos por perfil</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-sky-600/20 flex items-center justify-center flex-shrink-0">
                            <i class="pi pi-shield text-sky-400 text-sm"></i>
                        </div>
                        <p class="text-slate-400 text-sm">Cuentas verificadas y sesiones protegidas</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-emerald-600/20 flex items-center justify-center flex-shrink-0">
                            <i class="pi pi-calendar text-emerald-400 text-sm"></i>
                        </div>
                        <p class="text-slate-400 text-sm">Pacientes, agenda e historia clínica <span class="text-slate-600">· en relevamiento</span></p>
                    </div>
                </div>
            </div>

            <p class="text-slate-700 text-xs">
                Sistema Odontológico &copy; {{ new Date().getFullYear() }}
            </p>
        </div>

        <!-- Right panel — form -->
        <div class="flex-1 flex items-center justify-center p-8">
            <div class="w-full max-w-sm">
                <!-- Mobile logo -->
                <div class="flex justify-center mb-8 lg:hidden">
                    <AppLogo :size="44" :show-text="true" />
                </div>

                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-white">Iniciar sesión</h2>
                    <p class="text-slate-400 text-sm mt-1">Panel de administración</p>
                </div>

                <Message v-if="status" severity="success" :closable="false" class="mb-4">
                    {{ status }}
                </Message>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5 uppercase tracking-wide">
                            Correo electrónico
                        </label>
                        <InputText
                            v-model="form.email"
                            type="email"
                            placeholder="usuario@correo.com"
                            required
                            autocomplete="email"
                            :invalid="!!form.errors.email"
                            class="w-full"
                            :pt="{
                                root: {
                                    style: 'background:#161B22; border-color:#30363D; color:#F0F6FC;'
                                }
                            }"
                        />
                        <p v-if="form.errors.email" class="text-red-400 text-xs mt-1">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5 uppercase tracking-wide">
                            Contraseña
                        </label>
                        <InputText
                            v-model="form.password"
                            type="password"
                            placeholder="••••••••"
                            required
                            autocomplete="current-password"
                            :invalid="!!form.errors.password"
                            class="w-full"
                            :pt="{
                                root: {
                                    style: 'background:#161B22; border-color:#30363D; color:#F0F6FC;'
                                }
                            }"
                        />
                        <p v-if="form.errors.password" class="text-red-400 text-xs mt-1">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <Checkbox v-model="form.remember" :binary="true" />
                            <span class="text-sm text-slate-400">Recordarme</span>
                        </label>
                        <Link
                            v-if="canResetPassword"
                            :href="route('password.request')"
                            class="text-sm text-teal-400 hover:text-teal-300 transition-colors"
                        >
                            ¿Olvidaste tu contraseña?
                        </Link>
                    </div>

                    <Button
                        type="submit"
                        label="Ingresar al sistema"
                        icon="pi pi-arrow-right"
                        icon-pos="right"
                        class="w-full !font-semibold !bg-teal-600 hover:!bg-teal-500 !border-teal-600 hover:!border-teal-500 mt-2"
                        :loading="form.processing"
                    />
                </form>
            </div>
        </div>
    </div>
</template>

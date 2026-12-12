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

    <div class="min-h-screen flex bg-odonto-bg dark:bg-[#0f1c26]">
        <!-- Panel izquierdo: identidad clínica -->
        <section class="hidden lg:flex lg:w-[44%] flex-col justify-between p-12 bg-odonto-deep text-white relative overflow-hidden">
            <div class="absolute -bottom-24 -right-24 w-80 h-80 rounded-full bg-odonto-primary/20 blur-3xl pointer-events-none" aria-hidden="true"></div>
            <div class="absolute top-24 -left-16 w-56 h-56 rounded-full bg-[#74c8c5]/10 blur-2xl pointer-events-none" aria-hidden="true"></div>

            <div class="relative z-10">
                <AppLogo :size="42" :show-text="true" />
            </div>

            <div class="relative z-10 max-w-md">
                <p class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-xs font-medium text-[#d4efed] mb-6">
                    <i class="pi pi-verified text-[11px]" aria-hidden="true"></i>
                    Plataforma clínica odontológica
                </p>

                <h1 class="text-4xl font-bold leading-tight tracking-tight text-white">
                    Tu consultorio, claro y organizado.
                </h1>
                <p class="mt-4 text-[#bfd2e0] text-base leading-relaxed">
                    Gestión diaria de pacientes, agenda en hora de Paraguay, historia clínica, odontograma y tratamientos en un solo lugar.
                </p>

                <ul class="mt-10 space-y-4">
                    <li class="flex items-start gap-3.5">
                        <span class="w-9 h-9 rounded-xl bg-odonto-primary/35 border border-[#74c8c5]/30 flex items-center justify-center flex-shrink-0">
                            <i class="pi pi-calendar text-[#aadfdd] text-sm" aria-hidden="true"></i>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-white">Agenda sin superposiciones</p>
                            <p class="text-xs text-[#9eb8cc] mt-0.5">Vista diaria y semanal por profesional</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3.5">
                        <span class="w-9 h-9 rounded-xl bg-odonto-primary/35 border border-[#74c8c5]/30 flex items-center justify-center flex-shrink-0">
                            <i class="pi pi-file-edit text-[#aadfdd] text-sm" aria-hidden="true"></i>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-white">Historia clínica protegida</p>
                            <p class="text-xs text-[#9eb8cc] mt-0.5">Acceso separado entre gestión y atención</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3.5">
                        <span class="w-9 h-9 rounded-xl bg-odonto-primary/35 border border-[#74c8c5]/30 flex items-center justify-center flex-shrink-0">
                            <i class="pi pi-shield text-[#aadfdd] text-sm" aria-hidden="true"></i>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-white">Multiclínica con roles y auditoría</p>
                            <p class="text-xs text-[#9eb8cc] mt-0.5">Cada clínica opera con sus propios datos</p>
                        </div>
                    </li>
                </ul>
            </div>

            <p class="relative z-10 text-[#88a6bd] text-xs">
                OdontoNex (prototipo visual) · Paraguay &copy; {{ new Date().getFullYear() }}
            </p>
        </section>

        <!-- Panel derecho: formulario luminoso con PrimeVue 4 -->
        <main class="flex-1 flex items-center justify-center p-6 sm:p-10">
            <div class="w-full max-w-md">
                <!-- Logo en móvil -->
                <div class="flex justify-center mb-8 lg:hidden">
                    <div class="inline-flex items-center px-4 py-2.5 rounded-2xl bg-odonto-deep shadow-sm">
                        <AppLogo :size="38" :show-text="true" />
                    </div>
                </div>

                <div class="odonto-card p-7 sm:p-9 shadow-[0_8px_30px_rgba(23,52,77,0.06)]">
                    <div class="mb-7">
                        <h2 class="text-2xl font-bold text-odonto-deep dark:text-slate-100 tracking-tight">
                            Iniciar sesión
                        </h2>
                        <p class="text-odonto-muted dark:text-slate-400 text-sm mt-1">
                            Ingresá con tu correo y contraseña institucional.
                        </p>
                    </div>

                    <Message v-if="status" severity="success" :closable="false" class="mb-5">
                        {{ status }}
                    </Message>

                    <form @submit.prevent="submit" class="space-y-5">
                        <div>
                            <label for="login-email" class="block text-sm font-medium text-odonto-deep dark:text-slate-200 mb-1.5">
                                Correo electrónico
                            </label>
                            <InputText
                                id="login-email"
                                v-model="form.email"
                                type="email"
                                placeholder="profesional@clinica.com"
                                required
                                autocomplete="email"
                                :invalid="!!form.errors.email"
                                class="w-full"
                            />
                            <p v-if="form.errors.email" class="text-rose-600 dark:text-rose-400 text-xs mt-1.5">
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <div>
                            <label for="login-password" class="block text-sm font-medium text-odonto-deep dark:text-slate-200 mb-1.5">
                                Contraseña
                            </label>
                            <InputText
                                id="login-password"
                                v-model="form.password"
                                type="password"
                                placeholder="••••••••"
                                required
                                autocomplete="current-password"
                                :invalid="!!form.errors.password"
                                class="w-full"
                            />
                            <p v-if="form.errors.password" class="text-rose-600 dark:text-rose-400 text-xs mt-1.5">
                                {{ form.errors.password }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-0.5">
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <Checkbox v-model="form.remember" :binary="true" input-id="login-remember" />
                                <span class="text-sm text-odonto-muted dark:text-slate-300">Recordarme</span>
                            </label>
                            <Link
                                v-if="canResetPassword"
                                :href="route('password.request')"
                                class="text-sm font-medium text-odonto-primary dark:text-[#74c8c5] hover:underline"
                            >
                                ¿Olvidaste tu contraseña?
                            </Link>
                        </div>

                        <Button
                            type="submit"
                            label="Ingresar al sistema"
                            icon="pi pi-arrow-right"
                            icon-pos="right"
                            class="w-full mt-1"
                            :loading="form.processing"
                        />
                    </form>
                </div>
            </div>
        </main>
    </div>
</template>

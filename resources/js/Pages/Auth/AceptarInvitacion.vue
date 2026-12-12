<script>
/*
 * INV-2 — Captura del token de invitación al cargar el módulo (antes de que Inertia
 * guarde la URL en el historial). Solo en memoria: nunca storage, props, consola ni URL.
 */
const TOKEN_PATTERN = /^[A-Za-z0-9_-]{16,128}$/;
let capturedToken = "";

export function captureInvitationToken() {
    if (typeof window === "undefined") return capturedToken;
    const hash = window.location.hash.startsWith("#") ? window.location.hash.slice(1) : "";
    const fromHash = new URLSearchParams(hash).get("token") ?? "";
    if (TOKEN_PATTERN.test(fromHash)) capturedToken = fromHash;
    const clean = window.location.pathname + window.location.search;
    const state = window.history.state;
    const stateUrl = state && typeof state === "object" && typeof state.url === "string" ? state.url : null;
    if (window.location.hash || (stateUrl && stateUrl.includes("#"))) {
        window.history.replaceState(stateUrl ? { ...state, url: stateUrl.split("#")[0] } : state, "", clean);
    }
    return capturedToken;
}

captureInvitationToken();
</script>

<script setup>
import { computed, onMounted, ref } from "vue";
import axios from "axios";
import { route } from "ziggy-js";
import { Head, Link, useForm } from "@inertiajs/vue3";
import Button from "primevue/button";
import Password from "primevue/password";
import Message from "primevue/message";
import Tag from "primevue/tag";
import AppLogo from "@/Components/AppLogo.vue";

const props = defineProps({ hasSession: { type: Boolean, default: false } });

const form = useForm({ token: captureInvitationToken(), password: "", password_confirmation: "" });
const tokenOk = TOKEN_PATTERN.test(form.token);
const preview = ref(null);
const loading = ref(true);
const loadError = ref(null);

const expires = computed(() =>
    preview.value?.expires_at
        ? new Date(preview.value.expires_at).toLocaleString("es-PY", { dateStyle: "long", timeStyle: "short" })
        : null,
);

onMounted(async () => {
    if (!tokenOk) {
        loading.value = false;
        return;
    }
    try {
        const { data } = await axios.post(route("invitacion.preview"), { token: form.token });
        preview.value = data;
    } catch (e) {
        loadError.value = e?.response?.data?.message ?? "No pudimos cargar la invitación.";
    } finally {
        loading.value = false;
    }
});

const submit = () => {
    form.post(route("invitacion.accept"), {
        preserveScroll: true,
        preserveState: true,
        onFinish: () => form.reset("password", "password_confirmation"),
    });
};

const passwordPt = { pcInputText: { root: { class: "w-full" } } };
</script>

<template>
    <Head title="Invitación" />

    <main class="min-h-screen flex items-center justify-center p-6 bg-odonto-bg dark:bg-[#0f1c26]">
        <div class="w-full max-w-md">
            <div class="flex justify-center mb-7">
                <AppLogo :size="44" :show-text="true" tone="light" />
            </div>

            <div class="odonto-card p-7 sm:p-8 shadow-[0_8px_30px_rgba(23,52,77,0.06)]">
                <div v-if="loading" class="text-odonto-muted dark:text-slate-400 text-sm py-4 text-center" role="status">
                    <i class="pi pi-spin pi-spinner mr-2" aria-hidden="true"></i>Cargando invitación…
                </div>

                <Message v-else-if="!tokenOk" severity="warn" :closable="false">
                    No encontramos una invitación en esta página. Abrí el enlace exactamente como llegó en el correo.
                </Message>

                <Message v-else-if="loadError || form.errors.token" severity="error" :closable="false">
                    {{ form.errors.token || loadError }}
                </Message>

                <template v-else-if="preview">
                    <h1 class="text-2xl font-bold tracking-tight text-odonto-deep dark:text-white">Te invitaron a {{ preview.clinic_name }}</h1>
                    <p class="text-odonto-muted dark:text-slate-400 text-sm mt-1">Invitación para {{ preview.email_hint }}</p>

                    <div class="mt-4 mb-4 flex flex-wrap gap-2" aria-label="Roles">
                        <Tag v-for="r in preview.roles" :key="r" :value="r" severity="info" />
                    </div>
                    <p v-if="expires" class="text-odonto-muted dark:text-slate-400 text-xs mb-6">Vence el {{ expires }}.</p>

                    <Message v-if="form.errors.general" severity="error" :closable="false" class="mb-4">
                        {{ form.errors.general }}
                    </Message>

                    <form v-if="preview.needs_password" class="space-y-4" novalidate @submit.prevent="submit">
                        <p class="text-odonto-deep dark:text-slate-300 text-sm">Elegí tu contraseña para activar tu cuenta y aceptar la invitación.</p>
                        <div>
                            <label for="password" class="block text-sm font-medium text-odonto-deep dark:text-slate-200 mb-1.5">Contraseña</label>
                            <Password v-model="form.password" input-id="password" :feedback="false" toggle-mask autocomplete="new-password"
                                :invalid="!!form.errors.password" class="w-full" :pt="passwordPt" aria-describedby="password-error" />
                            <p v-if="form.errors.password" id="password-error" class="text-rose-600 dark:text-rose-400 text-xs mt-1" role="alert">{{ form.errors.password }}</p>
                        </div>
                        <div>
                            <label for="password_confirmation" class="block text-sm font-medium text-odonto-deep dark:text-slate-200 mb-1.5">Repetir contraseña</label>
                            <Password v-model="form.password_confirmation" input-id="password_confirmation" :feedback="false" toggle-mask
                                autocomplete="new-password" class="w-full" :pt="passwordPt" />
                        </div>
                        <Button type="submit" label="Activar cuenta y aceptar" icon="pi pi-check" class="w-full" :loading="form.processing"
                            :disabled="form.processing || !form.password || !form.password_confirmation" />
                    </form>

                    <template v-else>
                        <div v-if="props.hasSession">
                            <p class="text-odonto-deep dark:text-slate-300 text-sm mb-4">Vas a sumar esta clínica a tu cuenta actual.</p>
                            <Button label="Aceptar invitación" icon="pi pi-check" class="w-full" :loading="form.processing" @click="submit" />
                        </div>
                        <Message v-else severity="info" :closable="false">
                            Esta invitación es para una cuenta existente. <Link :href="route('login')" class="underline">Iniciá sesión</Link>
                            con esa cuenta y volvé a abrir el enlace del correo.
                        </Message>
                    </template>
                </template>

                <p class="text-center text-sm mt-6 pt-5 border-t border-[var(--odonto-border)]">
                    <Link :href="route('login')" class="font-medium text-odonto-primary dark:text-[#74C8C5] hover:underline">
                        Ir al inicio de sesión
                    </Link>
                </p>
            </div>
        </div>
    </main>
</template>

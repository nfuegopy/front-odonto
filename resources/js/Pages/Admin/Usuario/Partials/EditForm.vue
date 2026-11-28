<script setup>
import { route } from "ziggy-js";
import { useForm } from "@inertiajs/vue3";
import { watch } from "vue";
import Dialog from "primevue/dialog";
import Button from "primevue/button";
import InputText from "primevue/inputtext";
import Password from "primevue/password";
import Message from "primevue/message";
import InputLabel from "@/Components/InputLabel.vue";
import InputError from "@/Components/InputError.vue";

const MIN_PASSWORD_LENGTH = 8;
const MAX_PASSWORD_UTF8_BYTES = 72;
const utf8ByteLength = (value) => new TextEncoder().encode(value).length;

const props = defineProps({
    visible: Boolean,
    usuario: Object,
    roles: Array,
});

const emit = defineEmits(["update:visible", "success"]);

const form = useForm({
    email: "",
    password: "",
});

watch(
    () => props.usuario,
    (newUsuario) => {
        if (newUsuario) {
            form.email = newUsuario.email;
            form.password = "";
        }
    },
    { immediate: true, deep: true }
);

const closeModal = () => emit("update:visible", false);

const submit = () => {
    form.clearErrors("password", "api_error");

    const payload = {
        email: form.email,
    };

    if (typeof form.password === "string" && form.password.length > 0) {
        if (form.password.length < MIN_PASSWORD_LENGTH) {
            form.setError(
                "password",
                "La contraseña debe tener al menos 8 caracteres."
            );
            return;
        }

        if (utf8ByteLength(form.password) > MAX_PASSWORD_UTF8_BYTES) {
            form.setError(
                "password",
                "La contraseña no puede superar los 72 bytes UTF-8."
            );
            return;
        }

        payload.password = form.password;
    }

    form.transform(() => payload).patch(
        route("admin.usuario.update", props.usuario.id),
        {
            onSuccess: () => {
                emit("success", "Usuario actualizado exitosamente.");
                closeModal();
            },
        }
    );
};
</script>

<template>
    <Dialog
        :visible="visible"
        @update:visible="closeModal"
        modal
        header="Editar Usuario"
        :style="{ width: '40rem' }"
    >
        <form v-if="usuario" @submit.prevent="submit" class="p-fluid mt-4">
            <Message
                v-if="form.errors.api_error"
                severity="error"
                :closable="false"
                class="mb-4"
            >
                {{ form.errors.api_error }}
            </Message>
            <div
                class="mb-4 bg-gray-100 dark:bg-gray-700 p-3 rounded-lg text-center"
            >
                <p>
                    Editando a:
                    <strong class="dark:text-white"
                        >{{ usuario.persona?.nombre }}
                        {{ usuario.persona?.apellido }}</strong
                    >
                </p>
            </div>

            <div class="field">
                <InputLabel for="email_edit" value="Email" />
                <InputText
                    id="email_edit"
                    v-model="form.email"
                    :invalid="!!form.errors.email"
                />
                <InputError :message="form.errors.email" />
            </div>

            <div class="field mt-4">
                <InputLabel for="rol_actual_edit" value="Rol actual" />
                <InputText
                    id="rol_actual_edit"
                    :modelValue="usuario.rol?.nombre ?? 'Sin rol asignado'"
                    disabled
                />
            </div>

            <div class="field mt-4">
                <InputLabel for="password_edit" value="Nueva Contraseña" />
                <Password
                    id="password_edit"
                    v-model="form.password"
                    placeholder="Dejar en blanco para no cambiar"
                    :invalid="!!form.errors.password"
                    toggleMask
                    :feedback="false"
                />
                <InputError :message="form.errors.password" />
            </div>

            <div class="flex justify-end gap-2 mt-8">
                <Button
                    label="Cancelar"
                    severity="secondary"
                    @click="closeModal"
                />
                <Button
                    type="submit"
                    label="Actualizar Usuario"
                    :loading="form.processing"
                />
            </div>
        </form>
    </Dialog>
</template>

<script setup>
    import { ref, computed, watch } from "vue";
    import axios from "axios";
    import AppIcon from "./AppIcon.vue";
    import Btn from "./Button.vue";
    import InputLabel from "./Input_labels.vue";

    const props = defineProps({
        open: { type: Boolean, default: false },
    });
    const emit = defineEmits(["close"]);

    const currentPassword = ref("");
    const newPassword = ref("");
    const confirmPassword = ref("");
    const processing = ref(false);
    const currentError = ref("");
    const newError = ref("");
    const generalError = ref("");

    const passwordsMatch = computed(
        () => newPassword.value.length > 0 && newPassword.value === confirmPassword.value
    );

    // Limpia los campos al cerrar/abrir
    watch(
        () => props.open,
        (isOpen) => {
            if (!isOpen) {
                currentPassword.value = "";
                newPassword.value = "";
                confirmPassword.value = "";
                currentError.value = "";
                newError.value = "";
                generalError.value = "";
            }
        }
    );

    async function handleSubmit() {
        processing.value = true;
        currentError.value = "";
        newError.value = "";
        generalError.value = "";

        try {
            await axios.post('/password/change', {
                current_password: currentPassword.value,
                new_password: newPassword.value,
                new_password_confirmation: confirmPassword.value,
            });
            emit("close");
        } catch (e) {
            if (e.response?.status === 422) {
                currentError.value = e.response.data.errors?.current_password?.[0] ?? '';
                newError.value = e.response.data.errors?.new_password?.[0] ?? '';
            } else {
                generalError.value = 'Error de conexión. Intenta de nuevo.';
            }
        } finally {
            processing.value = false;
        }
    }
</script>

<template>
    <Transition enter-active-class="transition duration-200 ease-out" enter-from-class="opacity-0"
        enter-to-class="opacity-100" leave-active-class="transition duration-150 ease-in" leave-from-class="opacity-100"
        leave-to-class="opacity-0">
        <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <!-- Backdrop -->
            <div class="absolute inset-0 bg-black/40" @click.self="emit('close')"></div>

            <!-- Modal -->
            <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md p-6 flex flex-col gap-5">
                <div class="flex items-start justify-between">
                    <div>
                        <div
                            class="w-11 h-11 rounded-xl flex items-center justify-center mb-3 bg-[var(--color-olive50)]">
                            <AppIcon name="lock" size="20" color="var(--color-olive600)" />
                        </div>
                        <h2 class="font-display text-2xl font-semibold text-[var(--color-stone900)]">
                            Cambiar contraseña
                        </h2>
                        <p class="text-sm mt-1 text-[var(--color-stone500)]">
                            Ingresa tu contraseña actual y elige una nueva.
                        </p>
                    </div>
                    <button type="button" @click="emit('close')"
                        class="text-[var(--color-stone400)] hover:text-[var(--color-stone600)]">
                        <AppIcon name="x" size="20" color="var(--color-stone400)" />
                    </button>
                </div>

                <div v-if="generalError" class="text-sm rounded-xl bg-red-50 text-[#b83c2c] p-3">
                    {{ generalError }}
                </div>

                <div class="flex flex-col gap-1.5">
                    <InputLabel title="Contraseña actual" label="current_password" type="password"
                        placeholder="Tu contraseña actual" v-model="currentPassword" />
                    <p v-if="currentError" class="text-xs text-[#b83c2c]">{{ currentError }}</p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <InputLabel title="Nueva contraseña" label="new_password" type="password"
                        placeholder="Mínimo 8 caracteres" v-model="newPassword" />
                    <p v-if="newError" class="text-xs text-[#b83c2c]">{{ newError }}</p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <InputLabel title="Confirmar nueva contraseña" label="confirm_password" type="password"
                        placeholder="Repite la nueva contraseña" v-model="confirmPassword" />
                    <p v-if="confirmPassword.length > 0" class="text-xs"
                        :class="passwordsMatch ? 'text-[var(--color-olive600)]' : 'text-[#b83c2c]'">
                        {{ passwordsMatch ? 'Las contraseñas coinciden.' : 'Las contraseñas no coinciden.' }}
                    </p>
                </div>

                <div class="flex gap-3 justify-end pt-2">
                    <Btn variant="secondary" size="md" @click="emit('close')">
                        Cancelar
                    </Btn>
                    <Btn variant="primary" size="md"
                        :disabled="!currentPassword || newPassword.length < 8 || !passwordsMatch || processing"
                        @click="handleSubmit">
                        {{ processing ? 'Guardando...' : 'Guardar' }}
                    </Btn>
                </div>
            </div>
        </div>
    </Transition>
</template>
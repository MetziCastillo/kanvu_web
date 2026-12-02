<script setup>
    import { computed, ref } from "vue";
    import axios from "axios";
    import AppIcon from "../../components/AppIcon.vue";
    import Btn from '../../components/Button.vue';
    import InputLabel from "../../components/Input_labels.vue";

    const props = defineProps({
        loginRoute: { type: String, default: "/login" },
    });
    const emit = defineEmits(["navigate"]);

    const email = ref("");
    const sent = ref(false);
    const code = ref("");
    const verified = ref(false);
    const newPassword = ref("");
    const confirmPassword = ref("");
    const processing = ref(false);
    const emailError = ref("");
    const codeError = ref("");
    const passwordError = ref("");
    const generalError = ref("");

    const passwordsMatch = computed(
        () => newPassword.value.length > 0 && newPassword.value === confirmPassword.value
    );

    function goToLogin() {
        emit("navigate", props.loginRoute);
    }

    function handleCodeInput(event) {
        code.value = event.target.value.replace(/\D/g, "").slice(0, 6);
    }

    function changeEmail() {
        sent.value = false;
        code.value = "";
        codeError.value = "";
    }

    function backToCode() {
        verified.value = false;
        newPassword.value = "";
        confirmPassword.value = "";
        passwordError.value = "";
    }

    async function handleSendCode() {
        processing.value = true;
        emailError.value = "";
        generalError.value = "";
        try {
            await axios.post('/password/send-code', { email: email.value });
            sent.value = true;
        } catch (e) {
            if (e.response?.status === 422) {
                emailError.value = e.response.data.errors?.email?.[0] ?? 'Correo inválido.';
            } else {
                generalError.value = 'Error de conexión. Intenta de nuevo.';
            }
        } finally {
            processing.value = false;
        }
    }

    async function handleVerifyCode() {
        processing.value = true;
        codeError.value = "";
        try {
            await axios.post('/password/verify-code', { email: email.value, code: code.value });
            verified.value = true;
        } catch (e) {
            if (e.response?.status === 422) {
                codeError.value = e.response.data.errors?.code?.[0] ?? 'Código inválido.';
            } else {
                generalError.value = 'Error de conexión.';
            }
        } finally {
            processing.value = false;
        }
    }

    async function saveNewPassword() {
        processing.value = true;
        passwordError.value = "";
        try {
            await axios.post('/password/reset', {
                email: email.value,
                code: code.value,
                new_password: newPassword.value,
                new_password_confirmation: confirmPassword.value,
            });
            goToLogin();
        } catch (e) {
            if (e.response?.status === 422) {
                passwordError.value = e.response.data.errors?.new_password?.[0] ?? 'Contraseña inválida.';
            } else {
                generalError.value = 'Error de conexión.';
            }
        } finally {
            processing.value = false;
        }
    }

    function resendCode() {
        code.value = "";
        handleSendCode();
    }
</script>

<template>
    <div v-if="!sent" class="flex flex-col gap-6">
        <div>
            <button type="button" @click="goToLogin"
                class="flex items-center gap-1.5 text-sm font-medium mb-5 text-[var(--color-stone500)] hover:text-[var(--color-stone700)] transition-colors">
                <AppIcon name="chevronLeft" size="16" color="var(--color-stone500)" />
                <span>Volver</span>
            </button>
            <div v-if="generalError" class="text-sm rounded-xl bg-red-50 text-[#b83c2c] p-3">
                {{ generalError }}
            </div>

            <div class="w-11 h-11 rounded-xl flex items-center justify-center mb-4 bg-[var(--color-olive50)]">
                <AppIcon name="lock" size="20" color="var(--color-olive600)" />
            </div>

            <h2 class="font-display text-3xl font-semibold mb-2 text-[var(--color-stone900)]">
                Restablece tu acceso
            </h2>

            <p class="text-sm text-[var(--color-stone500)]">
                Ingresa tu correo institucional y te enviaremos un código de recuperación.
            </p>
        </div>

        <div v-if="emailError" class="text-sm rounded-xl bg-red-50 text-[#b83c2c] p-3">
            {{ emailError }}
        </div>

        <InputLabel title="Correo institucional" label="email" placeholder="correo@universidad.edu.mx" type="email"
            v-model="email" />

        <Btn variant="primary" full size="lg" :disabled="!email.trim() || processing" @click="handleSendCode">
            {{ processing ? 'Enviando...' : 'Enviar código de recuperación' }}
        </Btn>
    </div>

    <div v-else-if="!verified" class="flex flex-col gap-6">
        <div>
            <button type="button" @click="changeEmail"
                class="flex items-center gap-1.5 text-sm font-medium mb-5 text-[var(--color-stone500)] hover:text-[var(--color-stone700)] transition-colors">
                <AppIcon name="chevronLeft" size="16" color="var(--color-stone500)" />
                <span>Cambiar correo</span>
            </button>

            <div class="w-14 h-14 rounded-2xl flex items-center justify-center mb-4 bg-[var(--color-olive100)]">
                <AppIcon name="mail" size="25" color="var(--color-olive600)" />
            </div>

            <h2 class="font-display text-3xl font-semibold mb-2 text-[var(--color-stone900)]">
                Ingresa el código
            </h2>

            <p class="text-sm leading-relaxed text-[var(--color-stone500)]">
                Enviamos un código de 6 dígitos a
                <strong class="text-[var(--color-stone700)]">
                    {{ email || "tu correo" }}
                </strong>
                . Puede tardar unos minutos.
            </p>
        </div>

        <div v-if="codeError" class="text-sm rounded-xl bg-red-50 text-[#b83c2c] p-3">
            {{ codeError }}
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="recovery-code"
                class="text-xs font-semibold uppercase tracking-wider text-[var(--color-stone500)]">
                Código de recuperación
            </label>

            <input id="recovery-code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                :value="code" @input="handleCodeInput" placeholder="000000"
                class="w-full rounded-xl border bg-white px-4 py-3.5 text-center text-[22px] font-semibold tracking-[0.55em] outline-none transition-colors text-[var(--color-stone900)]"
                :class="
                    code.length === 6
                        ? 'border-[var(--color-olive500)]'
                        : 'border-[var(--color-stone300)]'
                " />

            <p class="text-xs mt-1 text-[var(--color-stone400)]">
                Escribe los seis números que recibiste por correo.
            </p>
        </div>

        <Btn variant="primary" full size="lg" :disabled="code.length !== 6 || processing" @click="handleVerifyCode">
            {{ processing ? 'Verificando...' : 'Verificar código' }}
        </Btn>

        <div class="text-center">
            <p class="text-xs text-[var(--color-stone400)]">
                ¿No recibiste el código?
            </p>
            <button type="button" @click="resendCode" :disabled="processing"
                class="mt-1 text-sm font-semibold hover:underline text-[var(--color-olive600)] disabled:opacity-50">
                {{ processing ? 'Reenviando...' : 'Reenviar código' }}
            </button>
        </div>
    </div>

    <div v-else class="flex flex-col gap-6">
        <div>
            <button type="button" @click="backToCode"
                class="flex items-center gap-1.5 text-sm font-medium mb-5 text-[var(--color-stone500)] hover:text-[var(--color-stone700)] transition-colors">
                <AppIcon name="chevronLeft" size="16" color="var(--color-stone500)" />
                <span>Volver al código</span>
            </button>

            <div class="w-14 h-14 rounded-2xl flex items-center justify-center mb-4 bg-[var(--color-olive100)]">
                <AppIcon name="lock" size="25" color="var(--color-olive600)" />
            </div>

            <h2 class="font-display text-3xl font-semibold mb-2 text-[var(--color-stone900)]">
                Crea una nueva contraseña
            </h2>

            <p class="text-sm leading-relaxed text-[var(--color-stone500)]">
                Elige una contraseña segura para volver a ingresar a tu cuenta.
            </p>
        </div>

        <div v-if="passwordError" class="text-sm rounded-xl bg-red-50 text-[#b83c2c] p-3">
            {{ passwordError }}
        </div>

        <InputLabel title="Nueva contraseña" label="new_password" placeholder="Mínimo 8 caracteres" type="password"
            v-model="newPassword" />

        <div class="flex flex-col gap-1.5">
            <InputLabel title="Volver a escribir la contraseña" label="confirm_password"
                placeholder="Repite tu nueva contraseña" type="password" v-model="confirmPassword" />

            <p v-if="confirmPassword.length > 0" class="text-xs mt-1" :class="
                passwordsMatch
                    ? 'text-[var(--color-olive600)]'
                    : 'text-[#b83c2c]'
            ">
                {{
                passwordsMatch
                ? "Las contraseñas coinciden."
                : "Las contraseñas no coinciden."
                }}
            </p>
        </div>

        <div class="rounded-xl p-4 bg-[var(--color-olive50)]">
            <p class="text-xs leading-relaxed text-[var(--color-olive700)]">
                Usa al menos 8 caracteres y evita utilizar una contraseña anterior.
            </p>
        </div>

        <Btn variant="primary" full size="lg" :disabled="newPassword.length < 8 || !passwordsMatch || processing"
            @click="saveNewPassword">
            {{ processing ? 'Guardando...' : 'Guardar nueva contraseña' }}
        </Btn>
    </div>
</template>
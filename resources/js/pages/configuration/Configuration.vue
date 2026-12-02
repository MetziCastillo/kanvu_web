<script setup>
    import { ref, onMounted } from 'vue';
    import { router } from '@inertiajs/vue3';
    import Navbar from '../../components/navbar.vue';
    import AppIcon from '../../components/AppIcon.vue';
    import Card from '../../components/Cards.vue';
    import ChangePasswordModal from "@/components/ChangePasswordModal.vue";

    const showChangePassword = ref(false);


    const notifItems = ref([
        {
            key: 'notif_email',
            label: 'Notificaciones por correo',
            sub: 'Recibe confirmaciones, cambios y cancelaciones en tu email',
            icon: 'mail',
            val: false,
            saving: false
        },
        {
            key: 'notif_24h',
            label: 'Resumen diario (24 horas antes)',
            sub: 'Recibe la agenda completa de tus sesiones del día siguiente',
            icon: 'clock',
            val: false,
            saving: false
        },
        {
            key: 'notif_1h',
            label: 'Recordatorio 1 hora antes',
            sub: 'Recibe un aviso por correo antes de iniciar cada sesión',
            icon: 'clock',
            val: false,
            saving: false
        },
        {
            key: 'notif_app',
            label: 'Notificaciones en la plataforma',
            sub: 'Visualiza los alertas de tus próximas sesiones dentro de la app',
            icon: 'Bell',
            val: false,
            saving: false
        },
    ]);

    onMounted(async () => {
        try {
            const response = await fetch('/configuration/notifications', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const data = await response.json();

            notifItems.value.forEach(item => {
                if (data[item.key] !== undefined) {
                    item.val = data[item.key];
                }
            });
        } catch (e) {
            console.error('Error cargando notificaciones', e);
        }
    });

    const toggleNotif = (item) => {
        const previous = item.val;
        item.val = !item.val;
        item.saving = true;

        router.put(`/configuration/notifications/${item.key}`,
            { enabled: item.val },
            {
                preserveScroll: true,
                preserveState: true,
                only: [],
                onError: () => {
                    item.val = previous;
                    alert('No se pudo guardar el cambio');
                },
                onFinish: () => {
                    item.saving = false;
                },
            }
        );
    };

    const cuentaItems = [
        {
            icon: 'lock',
            label: 'Cambiar contraseña',
            danger: false,
            action: () => {
                showChangePassword.value = true;
            },
        },
    ];

    const acercaItems = [
        { icon: 'shield', label: 'Aviso de privacidad' },
        { icon: 'fileText', label: 'Términos y condiciones' },
        { icon: 'helpCircle', label: 'Contactar soporte' },
    ];
</script>

<template>
    <div class="min-h-screen flex flex-col">
        <Navbar />

        <main class="flex-1 p-8">
            <ChangePasswordModal :open="showChangePassword" @close="showChangePassword = false" />
            <div>
                <div class="text-center mb-8">
                    <h1 class="text-3xl font-semibold" :style="{ color: 'var(--color-stone900)' }">
                        Configuración
                    </h1>
                    <p class="text-base mt-1.5" :style="{ color: 'var(--color-stone500)' }">
                        Personaliza tu experiencia en Kanvu
                    </p>
                </div>

                <div class="flex flex-col gap-5 items-center">
                    <div class="w-full max-w-3xl flex flex-col gap-5">

                        <Card padding="p-0">
                            <div class="px-6 py-4 border-b" :style="{ borderColor: 'var(--color-stone100)' }">
                                <p class="text-xs font-bold uppercase tracking-wider"
                                    :style="{ color: 'var(--color-stone400)' }">
                                    Notificaciones
                                </p>
                            </div>

                            <div v-for="item in notifItems" :key="item.key"
                                class="flex items-center gap-4 px-6 py-5 border-b last:border-b-0"
                                :style="{ borderColor: 'var(--color-stone100)' }">
                                <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0"
                                    :style="{ background: 'var(--color-stone100)' }">
                                    <AppIcon :name="item.icon" :size="20" color="var(--color-stone500)"
                                        :stroke-width="1.75" />
                                </div>
                                <div class="flex-1">
                                    <p class="text-base font-medium" :style="{ color: 'var(--color-stone700)' }">
                                        {{ item.label }}
                                    </p>
                                    <p class="text-sm mt-0.5" :style="{ color: 'var(--color-stone400)' }">
                                        {{ item.sub }}
                                    </p>
                                </div>

                                <button type="button" class="toggle"
                                    :class="{ 'toggle--on': item.val, 'toggle--disabled': item.saving }"
                                    :disabled="item.saving" @click="toggleNotif(item)" :aria-pressed="item.val">
                                    <span class="toggle__thumb" />
                                </button>
                            </div>
                        </Card>

                        <Card padding="p-0">
                            <div class="px-6 py-4 border-b" :style="{ borderColor: 'var(--color-stone100)' }">
                                <p class="text-xs font-bold uppercase tracking-wider"
                                    :style="{ color: 'var(--color-stone400)' }">
                                    Cuenta
                                </p>
                            </div>
                            <button v-for="item in cuentaItems" :key="item.label" type="button"
                                class="flex items-center gap-4 px-6 py-5 w-full text-left hover:bg-stone-50 transition-colors border-b last:border-b-0"
                                :style="{ borderColor: 'var(--color-stone100)' }" @click="item.action && item.action()">
                                <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0"
                                    :style="{ background: item.danger ? '#fde8e4' : 'var(--color-stone100)' }">
                                    <AppIcon :name="item.icon" :size="20"
                                        :color="item.danger ? '#9b3525' : 'var(--color-stone500)'"
                                        :stroke-width="1.75" />
                                </div>
                                <span class="flex-1 text-base font-medium"
                                    :style="{ color: item.danger ? '#9b3525' : 'var(--color-stone700)' }">
                                    {{ item.label }}
                                </span>
                                <AppIcon name="chevronRight" :size="16" color="var(--color-stone300)" />
                            </button>
                        </Card>

                        <Card padding="p-0">
                            <div class="px-6 py-4 border-b" :style="{ borderColor: 'var(--color-stone100)' }">
                                <p class="text-xs font-bold uppercase tracking-wider"
                                    :style="{ color: 'var(--color-stone400)' }">
                                    Acerca de
                                </p>
                            </div>
                            <button v-for="item in acercaItems" :key="item.label" type="button"
                                class="flex items-center gap-4 px-6 py-5 w-full text-left hover:bg-stone-50 transition-colors border-b last:border-b-0"
                                :style="{ borderColor: 'var(--color-stone100)' }">
                                <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0"
                                    :style="{ background: 'var(--color-stone100)' }">
                                    <AppIcon :name="item.icon" :size="20" color="var(--color-stone500)"
                                        :stroke-width="1.75" />
                                </div>
                                <span class="flex-1 text-base font-medium" :style="{ color: 'var(--color-stone700)' }">
                                    {{ item.label }}
                                </span>
                                <AppIcon name="chevronRight" :size="16" color="var(--color-stone300)" />
                            </button>
                        </Card>

                        <p class="text-center text-sm pb-4" :style="{ color: 'var(--color-stone300)' }">
                            Kanvu v1.0.0 · Bienestar y Acompañamiento Escolar
                        </p>

                    </div>
                </div>
            </div>
        </main>
    </div>
</template>

<style scoped>
    .toggle {
        position: relative;
        width: 44px;
        height: 26px;
        border-radius: 9999px;
        background: var(--color-stone300);
        border: none;
        cursor: pointer;
        transition: background 0.2s ease;
        flex-shrink: 0;
        padding: 0;
    }

    .toggle--on {
        background: var(--color-olive500);
    }

    .toggle--disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .toggle__thumb {
        position: absolute;
        top: 3px;
        left: 3px;
        width: 20px;
        height: 20px;
        border-radius: 9999px;
        background: #fff;
        transition: transform 0.2s ease;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.15);
    }

    .toggle--on .toggle__thumb {
        transform: translateX(18px);
    }
</style>
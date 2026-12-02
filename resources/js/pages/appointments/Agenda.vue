<script setup>
    import { usePage, router } from '@inertiajs/vue3';
    import { ref, computed } from 'vue';

    import Navbar from '../../components/navbar.vue';
    import PageHeader from '../../components/Page_header.vue';
    import Btn from '../../components/Button.vue';
    import AppIcon from '../../components/AppIcon.vue';
    import Card from '../../components/Cards.vue';
    import AppoimentRow from '../../components/dashboard/AppointmentRow.vue';

    const props = defineProps({
        upcoming: { type: Array, default: () => [] },
        history: { type: Array, default: () => [] },
    })

    const tabs = [
        { value: 'upcoming', label: 'Próximas' },
        { value: 'history', label: 'Pasadas' },
    ]
    const tab = ref('upcoming')

    const page = usePage();
    const usuario = computed(() => page.props.auth.user);
    const rolId = computed(() => usuario.value?.role?.id);

    const currentList = computed(() =>
        tab.value === 'upcoming' ? props.upcoming : props.history
    )

    const emptyIndividualMessage = computed(() =>
        tab.value === 'upcoming'
            ? 'No hay citas próximas.'
            : 'No hay citas pasadas.'
    )

    const emptyGroupMessage = computed(() =>
        tab.value === 'upcoming'
            ? 'No hay sesiones grupales próximas.'
            : 'No hay sesiones grupales pasadas.'
    )

    /* Acciones */
    const goNewAppointment = () => router.visit('/appointments/Medical')

    // FUNCIÓN CORREGIDA
    const openDetail = (apt) => {
        // Detectamos el tipo. Si tu objeto 'apt' trae una propiedad 'type', úsala.
        // Si no, por defecto le ponemos 'medical' (o 'psychology' según tu lógica).
        let type = 'medical';
        if (rolId.value === 5) {
            type = 'psychology';
        } else if (apt.type) {
            type = apt.type;
        }

        // Navegamos usando Inertia
        router.visit(`/appointments/${type}/${apt.id}`);
    }
</script>

<template>
    <div class="min-h-screen flex flex-col">
        <Navbar />

        <main class="flex-1 p-8">
            <div class="flex flex-col gap-8">

                <PageHeader title="Mi agenda"
                    subtitle="Consultas individuales y sesiones grupales asignadas a tu cuenta">
                    <template #action>
                        <Btn variant="primary" size="lg" @click="goNewAppointment">
                            <AppIcon name="plus" size="18" color="white" />
                            Nueva cita
                        </Btn>
                    </template>
                </PageHeader>

                <div class="flex gap-2 -mt-2">
                    <button v-for="{ value, label } in tabs" :key="value" type="button"
                        class="px-5 py-2 rounded-xl text-sm font-semibold border transition-all" :class="
                            tab === value
                                ? 'bg-olive600 text-white border-olive600'
                                : 'bg-white text-stone-500 border-stone100'
                        " @click="tab = value">
                        {{ label }}
                    </button>
                </div>

                <div>
                    <p class="text-xs font-bold uppercase tracking-wider mb-3 text-stone400">
                        Citas individuales
                    </p>

                    <Card v-if="currentList.length === 0" padding="p-12">
                        <div class="flex flex-col items-center gap-3 text-center">
                            <div class="w-12 h-12 rounded-2xl flex items-center justify-center bg-olive50">
                                <AppIcon name="calendar" size="22" color="var(--color-olive400)" />
                            </div>
                            <p class="font-semibold text-sm text-stone700">
                                Sin citas aquí
                            </p>
                            <p class="text-sm text-stone500">
                                {{ emptyIndividualMessage }}
                            </p>
                        </div>
                    </Card>

                    <Card v-else padding="p-0">
                        <!-- CORREGIDO: Pasamos el objeto completo 'apt', no 'apt.id' -->
                        <AppoimentRow v-for="apt in currentList" :key="apt.id" :apt="apt" @click="openDetail(apt)" />
                    </Card>
                </div>

                <div>
                    <p class="text-xs font-bold uppercase tracking-wider mb-3 text-stone400">
                        Sesiones de tutoría y grupales
                    </p>

                    <Card padding="p-12">
                        <div class="flex flex-col items-center gap-3 text-center">
                            <div class="w-12 h-12 rounded-2xl flex items-center justify-center bg-olive50">
                                <AppIcon name="users" size="22" color="var(--color-olive400)" />
                            </div>
                            <p class="font-semibold text-sm text-stone700">
                                Sin sesiones aquí
                            </p>
                            <p class="text-sm text-stone500">
                                {{ emptyGroupMessage }}
                            </p>
                        </div>
                    </Card>
                </div>

            </div>
        </main>
    </div>
</template>
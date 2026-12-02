<script setup>
    import { computed } from 'vue';
    import { usePage, Link, router } from '@inertiajs/vue3';

    import AppoimentRow from '../../components/dashboard/AppointmentRow.vue';
    import Card from '../../components/Cards.vue';

    const page = usePage();
    const usuario = computed(() => page.props.auth.user);
    const rolId = computed(() => usuario.value?.role?.id);

    const appointmentDetails = computed(() => page.props.appointmentDetails ?? []);

    const linksRoute = computed(() => {
        const routes = {
            4: { href: '/nurse/agenda' },
            5: { href: '/psychology/agenda' },
        }
        return routes[rolId.value] ?? { href: '#' }
    })

    // FUNCIÓN CORREGIDA
    const openDetail = (apt) => {
        // Si el rol es psicólogo (5), mandamos a psychology. Si es enfermero (4) a medical.
        // O si el objeto trae 'type', lo usamos.
        let type = 'medical';
        if (rolId.value === 5) {
            type = 'psychology';
        } else if (apt.type) {
            type = apt.type;
        }

        router.visit(`/appointments/${type}/${apt.id}`);
    }
</script>

<template>
    <Card padding="p-0" class="overflow-hidden">
        <div class="px-6 py-5 border-b flex items-center justify-between border-stone100">
            <div>
                <p class="font-semibold text-stone900">
                    Próximas consultas
                </p>
                <p class="text-xs mt-1 text-stone500">
                    Citas asignadas a tu agenda.
                </p>
            </div>
            <Link :href="linksRoute.href" class="text-xs font-semibold text-olive600">
            Ver mi agenda completa
            </Link>
        </div>

        <AppoimentRow v-for="apt in appointmentDetails" :key="apt.id" :apt="apt" @click="openDetail(apt)" />
    </Card>
</template>
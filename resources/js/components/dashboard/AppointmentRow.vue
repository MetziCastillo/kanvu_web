<script setup>
    import { computed } from 'vue';
    import { usePage, Link } from '@inertiajs/vue3';

    import AvatarInitials from '../../components/Avatar_initials.vue';
    import AppIcon from '../../components/AppIcon.vue';
    import Statusbadge from '../../components/dashboard/StatusBadge.vue';

    const props = defineProps({
        apt: {
            type: Object,
            required: true,
        },
    })

    // Aquí declaramos que el componente puede emitir un evento llamado 'click'
    const emit = defineEmits(['click'])

    const isPsi = computed(() => props.apt.type === 'Psicología')
    const isOnline = computed(() => props.apt.modality === 'En línea')

    // Función para manejar el clic y emitirlo
    const handleClick = () => {
        emit('click')
    }
</script>

<template>
    <!-- AGREGA EL @click="handleClick" AQUÍ -->
    <div @click="handleClick"
        class="flex items-center gap-5 px-6 py-5 border-b border-stone-100 last:border-b-0 hover:bg-stone-50 cursor-pointer transition-colors">

        <AvatarInitials :name="`${apt.first_name} ${apt.last_name}`" size="lg" />

        <div class="flex-1 min-w-0">
            <p class="font-semibold text-base truncate text-stone-900">
                {{ apt.studentName }}
            </p>
            <p class="text-sm mt-0.5 truncate text-stone-500">
                {{ apt.type }} · {{ apt.matricula }}
            </p>
        </div>

        <div class="hidden md:flex items-center gap-5 text-sm text-stone-500">
            <span class="flex items-center gap-1.5">
                <AppIcon name="calendar" size="15" color="var(--color-stone400)" />
                {{ apt.date }}
            </span>
            <span class="flex items-center gap-1.5">
                <AppIcon name="clock" size="15" color="var(--color-stone400)" />
                {{ apt.startTime }} - {{ apt.endTime }}
            </span>
            <span class="flex items-center gap-1.5">
                <AppIcon v-if="isOnline" name="monitor" size="15" color="var(--color-stone400)" />
                <AppIcon v-else name="mapPin" size="15" color="var(--color-stone400)" />
                {{ apt.modality }}
            </span>
        </div>

        <!-- Icono de tipo -->
        <div class="hidden lg:flex w-9 h-9 rounded-xl items-center justify-center"
            :class="isPsi ? 'bg-olive-50' : 'bg-sand'">
            <AppIcon v-if="isPsi" name="leaf" size="17" color="var(--color-olive600)" />
            <AppIcon v-else name="graduationCap" size="17" color="#7a6a30" />
        </div>

        <!-- Badge de estado -->
        <Statusbadge :name="apt.status_id" />

        <AppIcon name="chevronRight" size="16" color="var(--color-stone300)" />
    </div>
</template>
<script setup>
    import { ref, computed } from 'vue';
    import { usePage, router } from '@inertiajs/vue3';
    import AppIcon from './AppIcon.vue';

    const open = ref(false);

    const page = usePage();
    const notifications = computed(() => page.props.notifications?.unread ?? []);
    const count = computed(() => page.props.notifications?.count ?? 0);

    const markAsRead = (notif) => {
        router.post(`/notifications/${notif.id}/read`, {}, {
            preserveScroll: true,
            preserveState: true,
            only: ['notifications'],
        });
    };

    const markAllRead = () => {
        router.post('/notifications/read-all', {}, {
            preserveScroll: true,
            preserveState: true,
            only: ['notifications'],
        });
    };
</script>

<template>
    <div class="relative">
        <button type="button" @click="open = !open"
            class="w-10 h-10 rounded-xl flex items-center justify-center hover:bg-stone-50 transition-colors relative">
            <AppIcon name="Bell" :size="20" color="var(--color-stone500)" :strokeWidth="1.75" />
            <span v-if="count > 0"
                class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full flex items-center justify-center text-[10px] font-bold text-white"
                :style="{ background: '#9b3525' }">
                {{ count > 9 ? '9+' : count }}
            </span>
        </button>

        <div v-if="open" class="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-lg border z-50"
            :style="{ borderColor: 'var(--color-stone100)' }">
            <div class="flex items-center justify-between px-4 py-3 border-b"
                :style="{ borderColor: 'var(--color-stone100)' }">
                <p class="text-sm font-semibold" :style="{ color: 'var(--color-stone700)' }">Notificaciones</p>
                <button v-if="count > 0" @click="markAllRead" class="text-xs font-medium hover:underline"
                    :style="{ color: 'var(--color-olive600)' }">
                    Marcar todas
                </button>
            </div>

            <div v-if="notifications.length === 0" class="p-6 text-center text-sm"
                :style="{ color: 'var(--color-stone400)' }">
                No tienes notificaciones nuevas
            </div>

            <ul v-else class="max-h-96 overflow-y-auto">
                <li v-for="notif in notifications" :key="notif.id"
                    class="px-4 py-3 border-b last:border-b-0 hover:bg-stone-50 cursor-pointer"
                    :style="{ borderColor: 'var(--color-stone100)' }" @click="markAsRead(notif)">
                    <p class="text-sm font-medium" :style="{ color: 'var(--color-stone700)' }">
                        {{ notif.data.title }}
                    </p>
                    <p class="text-xs mt-0.5" :style="{ color: 'var(--color-stone400)' }">
                        {{ notif.data.message }}
                    </p>
                </li>
            </ul>
        </div>
    </div>
</template>
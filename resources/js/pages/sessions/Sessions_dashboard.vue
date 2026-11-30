<script setup>
    import { ref, computed } from 'vue';
    import { usePage, router } from '@inertiajs/vue3';

    import Navbar from '../../components/navbar.vue';
    import PageHeader from '../../components/Page_header.vue';
    import Btn from '../../components/Button.vue';
    import AppIcon from '../../components/AppIcon.vue';
    import Card from '../../components/Cards.vue';
    import FormSession from '../../components/options/Form_session.vue';
    import Statusbadge from '../../components/dashboard/StatusBadge.vue';

    const goNewAppointment = () => router.visit('/appointments/Medical')

    const page = usePage();
    const psychologistInformation = page.props.psychologistInformation;
    const careers = page.props.careers;
    const groupSessions = page.props.groupSessions;


    const cancelSession = (id) => {
        if (!confirm('¿Seguro que deseas cancelar esta sesión?')) return;

        router.patch(`/sessions/${id}/cancel`, {}, {
            preserveScroll: true,
        });
    };

</script>

<template>

    <div class="min-h-screen flex flex-col">
        <Navbar />

        <main class="flex-1 p-8">
            <PageHeader title="Sesiones grupales"
                subtitle="Programa y consulta las actividades grupales del departamento.">
                <template #action>
                    <Btn variant="primary" size="lg" @click="goNewAppointment">
                        <AppIcon name="plus" size="18" color="white" />
                        Programar sesión
                    </Btn>
                </template>
            </PageHeader>

            <FormSession :psychologistInformation="psychologistInformation" :careers="careers" />

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <Card v-for="item in groupSessions" :key="item.id" :value="item.id">

                    <div className="flex items-start justify-between gap-3">
                        <div class="w-11 h-11 rounded-xl flex items-center justify-center bg-olive100">
                            <AppIcon name="users" size="20" color="var(--color-olive600)" />
                        </div>

                        <Statusbadge :name="item.status_name" />
                    </div>
                    <p class="font-semibold mt-4 text-stone900">
                        {{item.title}}
                    </p>
                    <p class="text-sm mt-1 text-stone500">
                        {{item.first_name}} {{item.last_name}}
                    </p>
                    <p class="text-sm leading-relaxed mt-3 text-stone600">
                        {{item.notes}}
                    </p>
                    <div class="mt-4 pt-4 border-t flex flex-col gap-2.5 border-stone100">
                        <p class="text-sm flex items-center gap-2 text-stone500">
                            <AppIcon name="calendar" size="15" color="var(--color-stone400)" />
                            {{item.session_date}} {{item.time_start}}-{{item.time_end}}
                        </p>
                        <p class="text-sm flex items-center gap-2 text-stone500">
                            <AppIcon name="graduationCap" size="15" color="var(--color-stone400)" />
                            {{item.career_name}}
                        </p>
                        <p className="text-sm flex items-center gap-2 text-stone500">
                            <AppIcon name="Users" size="15" color="var(--color-stone400)" />
                            {{item.grade_name}}° · Grupo {{item.group_name}}
                        </p>
                    </div>

                    <button v-if="item.status_id === 1" @click="cancelSession(item.id)"
                        class="w-full mt-4 rounded-xl border px-4 py-2.5 text-sm font-semibold flex items-center justify-center gap-2 transition-colors hover:bg-red-50 border-[#fecaca] text-[#b91c1c]">
                        <AppIcon name="x" size="16" color="#b91c1c" />
                        Cancelar cita
                    </button>
                </Card>
            </div>

        </main>
    </div>

</template>
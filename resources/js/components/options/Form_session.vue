<script setup>
    import { computed, ref, watch } from 'vue';
    import { useForm } from '@inertiajs/vue3';

    import Card from '../../components/Cards.vue';
    import InputLabel from '../../components/Input_labels.vue';
    import Btn from '../../components/Button.vue';

    const props = defineProps({
        psychologistInformation: { type: Array, required: true },
        careers: { type: Array, required: true },
    });

    const emit = defineEmits(['close']);


    const title = ref('');
    const selectedPsychologist = ref('');
    const session_date = ref('');
    const start_time = ref('');
    const time_end = ref('');
    const careerSearch = ref('');
    const selectedCareer = ref('');
    const selectedGroup = ref('');
    const notes = ref('');

    const groups = ref([]);
    const loadingGroups = ref(false);

    const loadGroups = async (careerId) => {
        groups.value = [];
        selectedGroup.value = '';
        if (!careerId) return;

        loadingGroups.value = true;
        try {
            const res = await fetch(`/groups/by-career/${careerId}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) throw new Error('Error al cargar grupos');
            groups.value = await res.json();
        } catch (e) {
            console.error(e);
            groups.value = [];
        } finally {
            loadingGroups.value = false;
        }
    };

    watch(careerSearch, (texto) => {
        const match = props.careers.find((c) => c.name === texto);
        if (match) {
            selectedCareer.value = match.id;
            loadGroups(match.id);
        } else {
            selectedCareer.value = '';
            groups.value = [];
            selectedGroup.value = '';
        }
    });

    const form = useForm({
        title: '',
        psychologist_id: '',
        session_date: '',
        start_time: '',
        time_end: '',
        school_group_id: '',
        notes: '',
    });

    const canSubmit = computed(
        () =>
            title.value.trim() !== '' &&
            selectedPsychologist.value !== '' &&
            session_date.value !== '' &&
            start_time.value !== '' &&
            time_end.value !== '' &&
            selectedCareer.value !== '' &&
            selectedGroup.value !== '' &&
            !form.processing
    );

    const submit = () => {
        form.transform(() => ({
            title: title.value,
            psychologist_id: selectedPsychologist.value,
            session_date: session_date.value,
            start_time: start_time.value,
            time_end: time_end.value,
            school_group_id: selectedGroup.value,
            notes: notes.value,
        })).post('/sessions/Sessions_dashboard', {
            preserveScroll: true,
            onSuccess: () => {
                title.value = '';
                selectedPsychologist.value = '';
                session_date.value = '';
                start_time.value = '';
                time_end.value = '';
                careerSearch.value = '';
                selectedCareer.value = '';
                selectedGroup.value = '';
                notes.value = '';
                groups.value = [];
                form.reset();

                emit('close');
            },
        });
    };
</script>

<template>
    <Card class="mb-6">
        <div class="mb-6">
            <h2 class="text-base font-semibold text-stone900">Nueva sesión grupal</h2>
            <p class="text-xs text-stone500 mt-0.5">
                Completa los datos de programación y el grupo al que va dirigida la sesión.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-12 gap-x-4 gap-y-5">

            <div class="md:col-span-7">
                <InputLabel title="Nombre de la sesión" label="title" placeholder="Ej. Manejo del estrés en exámenes"
                    type="text" v-model="title" iconComponent="users" />
                <p v-if="form.errors.title" class="text-xs text-red-600 mt-1">{{ form.errors.title }}</p>
            </div>

            <div class="md:col-span-5 flex flex-col gap-1.5">
                <label for="psychologist" class="text-xs font-semibold uppercase tracking-wider text-stone500">
                    Psicólogo responsable
                </label>
                <select v-model="selectedPsychologist" name="psychologist" id="psychologist"
                    class="w-full rounded-xl border bg-white text-sm outline-none py-3 px-4 border-stone300 text-stone900 focus:ring-2">
                    <option value="" disabled>Selecciona un psicólogo</option>
                    <option v-for="ps in psychologistInformation" :key="ps.id" :value="ps.id">
                        {{ ps.first_name }} {{ ps.last_name }}
                    </option>
                </select>
                <p v-if="form.errors.psychologist_id" class="text-xs text-red-600">{{ form.errors.psychologist_id }}</p>
            </div>

            <div class="md:col-span-4">
                <InputLabel title="Fecha" label="session_date" type="date" v-model="session_date"
                    iconComponent="calendar" />
                <p v-if="form.errors.session_date" class="text-xs text-red-600 mt-1">{{ form.errors.session_date }}</p>
            </div>

            <div class="md:col-span-4">
                <InputLabel title="Hora de inicio" label="start_time" type="time" v-model="start_time" />
                <p v-if="form.errors.start_time" class="text-xs text-red-600 mt-1">{{ form.errors.start_time }}</p>
            </div>

            <div class="md:col-span-4">
                <InputLabel title="Hora de término" label="time_end" type="time" v-model="time_end" />
                <p v-if="form.errors.time_end" class="text-xs text-red-600 mt-1">{{ form.errors.time_end }}</p>
            </div>

            <div class="md:col-span-6 flex flex-col gap-1.5">
                <label for="career_id" class="text-xs font-semibold uppercase tracking-wider text-stone500">
                    Carrera
                </label>
                <input id="career_id" v-model="careerSearch" type="text" list="group-session-careers"
                    placeholder="Busca una carrera"
                    class="w-full rounded-xl border bg-white text-sm outline-none py-3 px-4 border-stone300 text-stone900 focus:ring-2" />
                <datalist id="group-session-careers">
                    <option v-for="career in careers" :key="career.id" :value="career.name" />
                </datalist>
                <p class="text-xs text-stone400">Escribe para filtrar las carreras.</p>
            </div>

            <div class="md:col-span-6 flex flex-col gap-1.5">
                <label for="group_id" class="text-xs font-semibold uppercase tracking-wider text-stone500">
                    Grado y grupo
                </label>
                <select id="group_id" v-model="selectedGroup" name="group_id"
                    :disabled="loadingGroups || !selectedCareer"
                    class="w-full rounded-xl border bg-white text-sm outline-none py-3 px-4 border-stone300 text-stone900 focus:ring-2 disabled:opacity-50">
                    <option value="" disabled>
                        {{ loadingGroups ? 'Cargando...' : 'Selecciona un grado y grupo' }}
                    </option>
                    <option v-for="g in groups" :key="g.id" :value="g.id">
                        {{ g.grade_name }} — {{ g.group_name }}
                    </option>
                </select>
                <p class="text-xs text-stone400">
                    Selecciona primero una carrera para ver los grupos disponibles.
                </p>
                <p v-if="form.errors.school_group_id" class="text-xs text-red-600">{{ form.errors.school_group_id }}</p>
            </div>

            <div class="md:col-span-12 flex flex-col gap-1.5">
                <label for="notes" class="text-xs font-semibold uppercase tracking-wider text-stone500">
                    Descripción
                </label>
                <textarea v-model="notes" name="notes" id="notes" rows="4"
                    class="w-full rounded-xl border bg-white px-4 py-3 text-sm outline-none resize-none text-stone900 border-stone300 focus:ring-2"
                    placeholder="Escribe una breve descripción de los objetivos o dinámica de la sesión."></textarea>
                <p v-if="form.errors.notes" class="text-xs text-red-600">{{ form.errors.notes }}</p>
            </div>
        </div>

        <div class="flex justify-end gap-3 mt-6">
            <Btn variant="ghost" type="button" @click="emit('close')">Cancelar</Btn>
            <Btn :disabled="!canSubmit" @click="submit" type="button">
                {{ form.processing ? 'Guardando...' : 'Guardar sesión' }}
            </Btn>
        </div>
    </Card>
</template>
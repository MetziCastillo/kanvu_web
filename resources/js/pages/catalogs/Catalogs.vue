<script setup>
    import { computed, ref } from "vue";
    import { usePage } from "@inertiajs/vue3";
    import axios from 'axios';
    // Importaciones de tus componentes
    import AppIcon from "../../components/AppIcon.vue";
    import Btn from "../../components/Button.vue";
    import Card from "../../components/Cards.vue";
    import CatalogList from "../../components/CatalogList.vue";
    import InputLabel from "../../components/Input_labels.vue";
    import Navbar from "../../components/navbar.vue";
    import PageHeader from "../../components/Page_header.vue";

    const page = usePage();

    const isActive = (href) => {
        if (href === "/dashboard") {
            return page.url === "/dashboard" || page.url.startsWith("/dashboard/");
        }
        return page.url === href || page.url.startsWith(href + "/");
    };

    // 1. Recibimos los datos desde el Controlador de Inertia
    const props = defineProps({
        careers: Array,
        grades: Array,
        groups: Array,
        schoolYears: Array,
        assignments: Array,
    });

    // 2. Copias reactivas
    const careersList = ref([...props.careers]);
    const generations = ref([...props.schoolYears]);
    const assignmentsList = ref([...props.assignments]);

    // Variables del formulario de Periodo
    const period = ref("2026-3 · Septiembre – Diciembre");
    const saved = ref(false);

    // Variables del formulario de Generación
    const generationTitle = ref("");
    const generationStart = ref("");
    const generationEnd = ref("");

    // Variables del formulario de Asignación (USANDO IDs)
    const assignmentGeneration = ref(""); // <-- Vacío
    const assignmentCareerId = ref("");   // <-- Vacío
    const assignmentGradeId = ref("");    // <-- Vacío
    const assignmentGroupId = ref("");    // <-- Vacío

    // --- Estados para feedback de la vista principal ---
    const errorMessage = ref("");
    const successMessage = ref("");

    // Computados de validación
    const invalidDateRange = computed(() =>
        Boolean(generationStart.value) && Boolean(generationEnd.value) && generationEnd.value < generationStart.value
    );

    const generationDatesAreValid = computed(() =>
        Boolean(generationTitle.value.trim()) && Boolean(generationStart.value) && Boolean(generationEnd.value) && !invalidDateRange.value
    );

    const assignmentIsValid = computed(() =>
        Boolean(assignmentCareerId.value) && Boolean(assignmentGradeId.value) && Boolean(assignmentGroupId.value) && Boolean(assignmentGeneration.value)
    );

    // --- MÉTODOS DE GUARDADO ---

    // Guardar Generación (School Year)
    async function addGeneration() {
        if (!generationDatesAreValid.value) return;

        errorMessage.value = "";
        successMessage.value = "";

        try {
            const response = await axios.post('/catalogs/school-years', {
                name: generationTitle.value.trim(),
                start_date: generationStart.value,
                end_date: generationEnd.value,
            });

            generations.value.push(response.data);

            if (!assignmentGeneration.value) {
                assignmentGeneration.value = response.data.id;
            }

            // Limpiar formulario
            generationTitle.value = "";
            generationStart.value = "";
            generationEnd.value = "";

            // Feedback
            successMessage.value = "Generación registrada correctamente.";
            setTimeout(() => (successMessage.value = ""), 3000);

        } catch (error) {
            console.error("Error al guardar generación:", error.response?.data);
            if (error.response?.status === 422) {
                const errors = error.response.data.errors;
                errorMessage.value = Object.values(errors).flat()[0] || "Datos inválidos.";
            } else {
                errorMessage.value = "Error al guardar la generación. Intenta de nuevo.";
            }
        }
    }

    // Guardar Asignación (School Group)
    // Guardar Asignación (School Group)
    async function addAssignment() {
        if (!assignmentIsValid.value) return;

        errorMessage.value = "";
        successMessage.value = "";

        try {
            const response = await axios.post('/catalogs/school-groups', {
                career_id: assignmentCareerId.value,
                grade_id: assignmentGradeId.value,
                group_id: assignmentGroupId.value,
                school_year_id: assignmentGeneration.value,
            });

            assignmentsList.value.push(response.data);

            // LIMPIAR TODOS LOS CAMPOS DEL FORMULARIO
            assignmentCareerId.value = "";
            assignmentGradeId.value = "";
            assignmentGroupId.value = "";
            assignmentGeneration.value = "";

            // Feedback
            successMessage.value = "Asignación guardada correctamente.";
            setTimeout(() => (successMessage.value = ""), 3000);

        } catch (error) {
            console.error("Error al guardar asignación:", error.response?.data);
            if (error.response?.status === 422) {
                const errors = error.response.data.errors;
                errorMessage.value = Object.values(errors).flat()[0] || "Datos inválidos.";
            } else {
                errorMessage.value = "Error al guardar la asignación. Intenta de nuevo.";
            }
        }
    }
    // Guardar Periodo
    function savePeriod() {
        if (!period.value.trim()) return;
        saved.value = true;
    }

    // Formatear fechas
    function formatCatalogDate(dateString) {
        if (!dateString) return "—";
        const [year, month, day] = dateString.split("-").map(Number);
        const date = new Date(year, month - 1, day);
        return new Intl.DateTimeFormat("es-MX", { month: "short", year: "numeric" }).format(date);
    }
</script>

<template>
    <div class="min-h-screen flex flex-col">
        <Navbar :is-active="isActive" />

        <main class="flex-1 p-8">
            <!-- Alertas Globales -->
            <div v-if="errorMessage" class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                {{ errorMessage }}
            </div>
            <div v-if="successMessage"
                class="mb-4 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700 text-sm">
                {{ successMessage }}
            </div>

            <PageHeader title="Catálogos escolares"
                subtitle="Mantén actualizada la estructura académica de la institución." />

            <!-- Periodo escolar activo -->
            <Card class="mb-6">
                <div class="flex flex-col md:flex-row md:items-end gap-5">
                    <div
                        class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 bg-[var(--color-olive100)]">
                        <AppIcon name="calendar" size="22" color="var(--color-olive700)" />
                    </div>
                    <div class="flex-1">
                        <label for="active-period"
                            class="text-xs font-semibold uppercase tracking-wider text-[var(--color-stone500)]">
                            Periodo escolar activo
                        </label>
                        <input id="active-period" type="text" :value="period"
                            @input="period = $event.target.value; saved = false;"
                            class="mt-2 w-full rounded-xl border bg-white px-4 py-3 text-sm outline-none transition-colors text-[var(--color-stone900)]"
                            :class="saved ? 'border-[var(--color-olive500)]' : 'border-[var(--color-stone300)]'" />
                    </div>
                    <Btn @click="savePeriod">
                        <AppIcon name="check" size="16" color="#ffffff" />
                        <span>{{ saved ? "Periodo guardado" : "Guardar periodo" }}</span>
                    </Btn>
                </div>
            </Card>

            <!-- Carreras y Generaciones -->
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

                <!-- Catálogo de Carreras (CONECTADO A API) -->
                <CatalogList title="Carreras" :description="`${careersList.length} carreras registradas`"
                    :items="careersList" v-model:items="careersList" placeholder="Nueva carrera"
                    endpoint="/catalogs/careers" />

                <!-- Generaciones -->
                <Card padding="p-0" class="overflow-hidden">
                    <div class="px-6 py-5 border-b flex items-start gap-3 border-[var(--color-stone100)]">
                        <div
                            class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 bg-[var(--color-olive50)]">
                            <AppIcon name="calendar" size="19" color="var(--color-olive600)" />
                        </div>
                        <div>
                            <p class="font-semibold text-[var(--color-stone900)]">Generaciones</p>
                            <p class="text-sm mt-1 text-[var(--color-stone500)]">{{ generations.length }} generaciones
                                registradas</p>
                        </div>
                    </div>

                    <div class="divide-y divide-[var(--color-stone100)]">
                        <div v-for="generation in generations" :key="generation.id"
                            class="px-6 py-4 flex items-center gap-4">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-[var(--color-stone900)]">
                                    Generación {{ generation.name || generation.title }}
                                </p>
                                <p class="text-xs mt-1 capitalize text-[var(--color-stone500)]">
                                    {{ formatCatalogDate(generation.start_date || generation.startDate) }} –
                                    {{ formatCatalogDate(generation.end_date || generation.endDate) }}
                                </p>
                            </div>
                            <span
                                class="text-xs font-semibold px-2.5 py-1 rounded-full bg-[var(--color-olive100)] text-[var(--color-olive700)]">
                                Activa
                            </span>
                        </div>
                    </div>

                    <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4 bg-[var(--color-stone100)]">
                        <div class="sm:col-span-2">
                            <InputLabel title="Título de la generación" label="generation_title"
                                placeholder="Ej. 2023–2025" type="text" v-model="generationTitle" />
                        </div>
                        <InputLabel title="Fecha de inicio" label="generation_start" type="date"
                            v-model="generationStart" />
                        <InputLabel title="Fecha de término" label="generation_end" type="date"
                            v-model="generationEnd" />

                        <p v-if="invalidDateRange" class="sm:col-span-2 text-xs font-medium text-[#9b3525]">
                            La fecha de término debe ser posterior a la fecha de inicio.
                        </p>

                        <div class="sm:col-span-2 flex justify-end">
                            <Btn :disabled="!generationDatesAreValid" @click="addGeneration">
                                <AppIcon name="plus" size="16" color="#ffffff" />
                                <span>Registrar generación</span>
                            </Btn>
                        </div>
                    </div>
                </Card>
            </div>

            <!-- Grados y grupos por generación -->
            <Card class="mt-6" padding="p-0">
                <div
                    class="px-6 py-5 border-b flex flex-col md:flex-row md:items-center md:justify-between gap-3 border-[var(--color-stone100)]">
                    <div>
                        <p class="font-semibold text-[var(--color-stone900)]">Grados y grupos por generación</p>
                        <p class="text-sm mt-1 text-[var(--color-stone500)]">Asocia cada grupo con una carrera y la
                            generación a la que pertenece.</p>
                    </div>
                    <span
                        class="self-start md:self-auto text-xs font-semibold px-3 py-1.5 rounded-full bg-[var(--color-sand)] text-[#7a6a30]">
                        {{ assignmentsList.length }} grupos configurados
                    </span>
                </div>

                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <!-- Carrera -->
                    <div class="flex flex-col gap-1.5">
                        <label for="assignment-career"
                            class="text-xs font-semibold uppercase tracking-wider text-[var(--color-stone500)]">Carrera</label>
                        <select id="assignment-career" v-model="assignmentCareerId"
                            class="w-full rounded-xl border bg-white text-sm outline-none py-3 px-4 border-[var(--color-stone300)] text-[var(--color-stone900)]">
                            <option value="" disabled>Selecciona una carrera</option>
                            <option v-for="career in careersList" :key="career.id" :value="career.id">
                                {{ career.name }}
                            </option>
                        </select>
                    </div>

                    <!-- Grado -->
                    <div class="flex flex-col gap-1.5">
                        <label for="assignment-grade"
                            class="text-xs font-semibold uppercase tracking-wider text-[var(--color-stone500)]">Grado</label>
                        <select id="assignment-grade" v-model="assignmentGradeId"
                            class="w-full rounded-xl border bg-white text-sm outline-none py-3 px-4 border-[var(--color-stone300)] text-[var(--color-stone900)]">
                            <option value="" disabled>Selecciona un grado</option>
                            <option v-for="grade in grades" :key="grade.id" :value="grade.id">
                                {{ grade.name }}°
                            </option>
                        </select>
                    </div>

                    <!-- Grupo -->
                    <div class="flex flex-col gap-1.5">
                        <label for="assignment-group"
                            class="text-xs font-semibold uppercase tracking-wider text-[var(--color-stone500)]">Grupo</label>
                        <select id="assignment-group" v-model="assignmentGroupId"
                            class="w-full rounded-xl border bg-white text-sm outline-none py-3 px-4 border-[var(--color-stone300)] text-[var(--color-stone900)]">
                            <option value="" disabled>Selecciona un grupo</option>
                            <option v-for="group in groups" :key="group.id" :value="group.id">
                                Grupo {{ group.name }}
                            </option>
                        </select>
                    </div>

                    <!-- Generación -->
                    <div class="flex flex-col gap-1.5">
                        <label for="assignment-generation"
                            class="text-xs font-semibold uppercase tracking-wider text-[var(--color-stone500)]">Generación</label>
                        <select id="assignment-generation" v-model="assignmentGeneration"
                            class="w-full rounded-xl border bg-white text-sm outline-none py-3 px-4 border-[var(--color-stone300)] text-[var(--color-stone900)]">
                            <option value="" disabled>Selecciona una generación</option>
                            <option v-for="generation in generations" :key="generation.id" :value="generation.id">
                                {{ generation.name || generation.title }}
                            </option>
                        </select>
                    </div>

                    <div class="sm:col-span-2 xl:col-span-4 flex justify-end">
                        <Btn :disabled="!assignmentIsValid" @click="addAssignment">
                            <AppIcon name="check" size="16" color="#ffffff" />
                            <span>Guardar asignación</span>
                        </Btn>
                    </div>
                </div>

                <!-- Tabla final (Se mantiene igual, solo se actualiza si usas un ref para la lista) -->
                <div class="overflow-x-auto border-t border-[var(--color-stone100)]">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-[var(--color-olive50)]">
                                <th
                                    class="px-6 py-3.5 text-xs font-bold uppercase tracking-wider text-[var(--color-stone500)]">
                                    Carrera</th>
                                <th
                                    class="px-6 py-3.5 text-xs font-bold uppercase tracking-wider text-[var(--color-stone500)]">
                                    Grado y grupo</th>
                                <th
                                    class="px-6 py-3.5 text-xs font-bold uppercase tracking-wider text-[var(--color-stone500)]">
                                    Generación</th>
                                <th
                                    class="px-6 py-3.5 text-xs font-bold uppercase tracking-wider text-[var(--color-stone500)]">
                                    Vigencia</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="assignment in assignmentsList" :key="assignment.id"
                                class="border-t border-[var(--color-stone100)]">
                                <td class="px-6 py-4 text-sm font-semibold text-[var(--color-stone900)]">
                                    {{ assignment.career?.name ?? '—' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-[var(--color-stone700)]">
                                    {{ assignment.grade?.name ?? '—' }}° · Grupo {{ assignment.group?.name ?? '—' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-[var(--color-stone700)]">
                                    {{ assignment.school_year?.name ?? 'Sin generación' }}
                                </td>
                                <td class="px-6 py-4 text-xs capitalize text-[var(--color-stone500)]">
                                    <template v-if="assignment.school_year">
                                        {{ formatCatalogDate(assignment.school_year.start_date) }} – {{
                                        formatCatalogDate(assignment.school_year.end_date) }}
                                    </template>
                                    <template v-else>—</template>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>

        </main>
    </div>
</template>
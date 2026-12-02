<script setup>
    import { computed, ref, onMounted } from "vue";
    import { router, usePage } from "@inertiajs/vue3";
    import AppIcon from "../../components/AppIcon.vue";
    import Card from "../../components/Cards.vue";
    import Navbar from "../../components/navbar.vue";
    import PageHeader from "../../components/Page_header.vue";

    // 1. Recibimos los datos reales desde el Controlador
    const props = defineProps({
        records: { type: Array, default: () => [] },
        detailRoute: { type: String, default: "/medical-staff-detail" },
    });

    onMounted(() => {
        console.log("Registros recibidos desde Laravel:", props.records);
    });
    const emit = defineEmits(["select"]);

    const page = usePage();
    const search = ref("");

    const isActive = (href) => {
        if (href === "/dashboard") {
            return page.url === "/dashboard" || page.url.startsWith("/dashboard/");
        }
        return page.url === href || page.url.startsWith(href + "/");
    };

    // Filtro de búsqueda
    const filteredRecords = computed(() => {
        const term = search.value.trim().toLowerCase();
        if (!term) return props.records;

        return props.records.filter((record) =>
            [
                record.studentName,
                record.matricula,
                record.career,
                record.doctorName,
                record.reason,
                record.date,
                record.time,
            ]
                .filter(Boolean)
                .some((field) => String(field).toLowerCase().includes(term))
        );
    });

    // Redirección al detalle
    function handleSelectRecord(record) {
        // Construimos la URL: /appointments/medical/ID_DE_LA_CITA
        router.visit(`/appointments/medical/${record.id}`);
    }
</script>

<template>
    <div class="min-h-screen flex flex-col">
        <Navbar :is-active="isActive" />

        <main class="flex-1 p-8">
            <PageHeader title="Registros médicos"
                subtitle="Consulta los registros generados por todo el personal médico." />

            <Card padding="p-0" class="overflow-hidden">
                <div class="p-5 border-b border-[var(--color-stone100)]">
                    <input v-model="search" type="text"
                        placeholder="Buscar por estudiante, matrícula, médico o motivo..."
                        class="w-full rounded-xl border bg-white text-sm outline-none py-3 px-4 transition-colors text-[var(--color-stone900)]"
                        :class="
                          search.trim().length > 0
                            ? 'border-[var(--color-olive500)]'
                            : 'border-[var(--color-stone300)]'
                        " />
                </div>

                <!-- Iteración de los registros -->
                <button v-for="record in filteredRecords" :key="record.id" type="button"
                    @click="handleSelectRecord(record)"
                    class="w-full px-6 py-5 border-b last:border-b-0 flex items-center gap-4 text-left transition-colors border-[var(--color-stone100)] hover:bg-[var(--color-stone100)]/50">
                    <div
                        class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 bg-[var(--color-olive50)]">
                        <AppIcon name="fileText" size="20" color="var(--color-olive600)" />
                    </div>

                    <div class="flex-1 min-w-0">
                        <p class="font-semibold truncate text-[var(--color-stone900)]">
                            {{ record.studentName }}
                        </p>
                        <p class="text-sm mt-0.5 truncate text-[var(--color-stone500)]">
                            {{ record.matricula }} · {{ record.career }}
                        </p>
                    </div>

                    <div class="hidden md:block md:w-56">
                        <p class="text-xs text-[var(--color-stone400)]">
                            Registró
                        </p>
                        <p class="text-sm font-medium mt-0.5 text-[var(--color-stone700)]">
                            {{ record.doctorName }}
                        </p>
                    </div>

                    <div class="hidden lg:block lg:w-64">
                        <p class="text-sm truncate text-[var(--color-stone500)]">
                            {{ record.reason }}
                        </p>
                        <p class="text-xs mt-1 text-[var(--color-stone400)]">
                            {{ record.date }} · {{ record.time }}
                        </p>
                    </div>

                    <AppIcon name="chevronRight" size="16" color="var(--color-stone300)" />
                </button>

                <!-- Estado vacío -->
                <p v-if="filteredRecords.length === 0" class="text-center py-12 text-sm text-[var(--color-stone500)]">
                    No se encontraron registros con esos criterios.
                </p>
            </Card>
        </main>
    </div>
</template>
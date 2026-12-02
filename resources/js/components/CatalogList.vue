<script setup>
    import { ref } from "vue";
    import axios from 'axios';
    import AppIcon from "./AppIcon.vue";
    import Btn from "./Button.vue";
    import Card from "./Cards.vue";

    const props = defineProps({
        title: { type: String, required: true },
        description: { type: String, required: true },
        items: { type: Array, default: () => [] }, // Recibe objetos: { id, name }
        placeholder: { type: String, default: "Nuevo elemento" },
        endpoint: { type: String, required: true }, // Ej: '/catalogs/careers'
    });

    const emit = defineEmits(["update:items"]);

    const newItem = ref("");
    const editingIndex = ref(null);
    const editingValue = ref("");
    const isSaving = ref(false);

    // Estados para feedback
    const errorMessage = ref("");
    const successMessage = ref("");

    // 1. Agregar un nuevo elemento (POST)
    async function addNewItem() {
        const trimmed = newItem.value.trim();
        if (!trimmed || isSaving.value) return;

        errorMessage.value = "";
        successMessage.value = "";
        isSaving.value = true;

        try {
            const response = await axios.post(props.endpoint, { name: trimmed });
            const nextItems = [...props.items, response.data];
            emit("update:items", nextItems);
            newItem.value = "";

            successMessage.value = "Registro agregado correctamente.";
            setTimeout(() => (successMessage.value = ""), 3000);
        } catch (error) {
            console.error("Error al agregar:", error.response?.data);
            if (error.response?.status === 422) {
                const errors = error.response.data.errors;
                errorMessage.value = Object.values(errors).flat()[0] || "Datos inválidos.";
            } else {
                errorMessage.value = "Hubo un error al guardar. Intenta de nuevo.";
            }
        } finally {
            isSaving.value = false;
        }
    }

    // 2. Editar un elemento existente (PUT)
    function startEditing(index, currentItem) {
        editingIndex.value = index;
        editingValue.value = currentItem.name;
        errorMessage.value = "";
        successMessage.value = "";
    }

    async function saveEditing(index) {
        const trimmed = editingValue.value.trim();
        if (!trimmed || isSaving.value) return;

        const itemToUpdate = props.items[index];
        if (trimmed === itemToUpdate.name) {
            editingIndex.value = null;
            return;
        }

        errorMessage.value = "";
        successMessage.value = "";
        isSaving.value = true;

        try {
            const response = await axios.put(`${props.endpoint}/${itemToUpdate.id}`, { name: trimmed });
            const updated = props.items.map((item, i) =>
                i === index ? response.data : item
            );
            emit("update:items", updated);

            successMessage.value = "Registro actualizado correctamente.";
            setTimeout(() => (successMessage.value = ""), 3000);
        } catch (error) {
            console.error("Error al editar:", error.response?.data);
            if (error.response?.status === 422) {
                const errors = error.response.data.errors;
                errorMessage.value = Object.values(errors).flat()[0] || "Datos inválidos.";
            } else {
                errorMessage.value = "Hubo un error al actualizar. Intenta de nuevo.";
            }
        } finally {
            isSaving.value = false;
            editingIndex.value = null;
        }
    }
</script>

<template>
    <Card padding="p-0" class="overflow-hidden">
        <div class="px-6 py-5 border-b border-[var(--color-stone100)]">
            <p class="font-semibold text-[var(--color-stone900)]">
                {{ title }}
            </p>
            <p class="text-sm mt-1 text-[var(--color-stone500)]">
                {{ description }}
            </p>
        </div>

        <div>
            <div v-for="(item, index) in items" :key="item.id"
                class="flex items-center gap-3 px-6 py-4 border-b border-[var(--color-stone100)]">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-[var(--color-olive50)]">
                    <AppIcon name="graduationCap" size="17" color="var(--color-olive600)" />
                </div>

                <input v-if="editingIndex === index" v-model="editingValue" type="text"
                    @keydown.enter="saveEditing(index)"
                    class="flex-1 rounded-lg border bg-white px-3 py-2 text-sm outline-none border-[var(--color-olive400)] text-[var(--color-stone900)]" />

                <span v-else class="flex-1 text-sm font-medium text-[var(--color-stone700)]">
                    {{ item.name }}
                </span>

                <button v-if="editingIndex === index" type="button" @click="saveEditing(index)" :disabled="isSaving"
                    class="text-xs font-semibold text-[var(--color-olive600)]">
                    {{ isSaving ? 'Guardando...' : 'Guardar' }}
                </button>
                <button v-else type="button" @click="startEditing(index, item)"
                    class="text-xs font-semibold text-[var(--color-stone500)]">
                    Editar
                </button>
            </div>
        </div>

        <div class="p-5">
            <div class="flex gap-2">
                <input v-model="newItem" type="text" :placeholder="placeholder" @keydown.enter="addNewItem"
                    class="flex-1 rounded-xl border bg-white px-4 py-2.5 text-sm outline-none border-[var(--color-stone300)] text-[var(--color-stone900)]" />
                <Btn size="sm" :disabled="!newItem.trim() || isSaving" @click="addNewItem">
                    <AppIcon name="plus" size="15" color="#ffffff" />
                    <span>Agregar</span>
                </Btn>
            </div>

            <!-- Mensajes de Feedback -->
            <p v-if="errorMessage" class="mt-2 text-xs text-red-600 font-medium">
                {{ errorMessage }}
            </p>
            <p v-if="successMessage" class="mt-2 text-xs text-green-600 font-medium">
                {{ successMessage }}
            </p>
        </div>
    </Card>
</template>
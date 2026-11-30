<script setup>
    defineProps({
        title: { type: String, required: true },
        subtitle: { type: String, default: '' },
    })
</script>

<template>
    <div class="flex items-start justify-between mb-8">
        <div>
            <h1 class="text-3xl font-semibold text-stone900">
                {{ title }}
            </h1>
            <p v-if="subtitle" class="text-base mt-1.5 text-stone500">
                {{ subtitle }}
            </p>
        </div>

        <slot name="action" />
    </div>
</template>
<script setup>
    import { computed } from 'vue'

    const props = defineProps({
        variant: {
            type: String,
            default: 'primary',
            validator: (v) => ['primary', 'secondary', 'ghost', 'danger'].includes(v),
        },
        size: {
            type: String,
            default: 'md',
            validator: (v) => ['sm', 'md', 'lg'].includes(v),
        },
        full: { type: Boolean, default: false },
        disabled: { type: Boolean, default: false },
        type: { type: String, default: 'button' },
    })

    const baseClasses = computed(() => [
        'rounded-xl font-semibold transition-all active:scale-[0.97] select-none',
        'inline-flex items-center justify-center gap-2',
        props.full ? 'w-full' : '',
        props.disabled ? 'opacity-40 cursor-not-allowed' : 'cursor-pointer',
    ])

    const sizeClasses = computed(() => ({
        sm: 'px-4 py-2 text-sm',
        md: 'px-6 py-3 text-sm',
        lg: 'px-8 py-3.5 text-base',
    }[props.size]))

    const variantStyle = computed(() => ({
        primary: { background: 'var(--color-olive600)', color: '#fff' },
        secondary: { border: '1.5px solid var(--color-olive300)', color: 'var(--color-olive700)', background: 'transparent' },
        ghost: { color: 'var(--color-olive600)', background: 'transparent' },
        danger: { background: '#b83c2c', color: '#fff' },
    }[props.variant]))
</script>

<template>
    <button :type="type" :class="[baseClasses, sizeClasses]" :style="variantStyle" :disabled="disabled">
        <slot />
    </button>
</template>
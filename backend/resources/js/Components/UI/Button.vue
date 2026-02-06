<script setup>
import { computed } from 'vue';

const props = defineProps({
    variant: {
        type: String,
        default: 'primary',
        validator: (value) => ['primary', 'secondary', 'danger', 'success'].includes(value)
    },
    size: {
        type: String,
        default: 'md',
        validator: (value) => ['sm', 'md', 'lg'].includes(value)
    },
    loading: {
        type: Boolean,
        default: false
    },
    disabled: {
        type: Boolean,
        default: false
    },
    type: {
        type: String,
        default: 'button'
    }
});

const buttonClass = computed(() => {
    return [
        'pro-btn',
        `pro-btn-${props.variant}`,
        props.size !== 'md' ? `pro-btn-${props.size}` : ''
    ].filter(Boolean).join(' ');
});

const isDisabled = computed(() => props.disabled || props.loading);
</script>

<template>
    <button 
        :class="buttonClass"
        :disabled="isDisabled"
        :type="type"
    >
        <span v-if="loading" class="pro-spinner"></span>
        <slot v-else></slot>
    </button>
</template>

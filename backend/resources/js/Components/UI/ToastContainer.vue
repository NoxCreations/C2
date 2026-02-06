<script setup>
import { ref } from 'vue';
import Toast from './Toast.vue';

const toasts = ref([]);
let nextId = 0;

const show = (message, type = 'info', duration = 5000) => {
    const id = nextId++;
    toasts.value.push({ id, message, type, duration });
};

const remove = (id) => {
    const index = toasts.value.findIndex(t => t.id === id);
    if (index > -1) {
        toasts.value.splice(index, 1);
    }
};

// Expose methods
defineExpose({
    show,
    success: (message, duration) => show(message, 'success', duration),
    error: (message, duration) => show(message, 'error', duration),
    warning: (message, duration) => show(message, 'warning', duration),
    info: (message, duration) => show(message, 'info', duration),
});
</script>

<template>
    <div class="pro-toast-container">
        <Toast
            v-for="toast in toasts"
            :key="toast.id"
            :type="toast.type"
            :message="toast.message"
            :duration="toast.duration"
            @close="remove(toast.id)"
        />
    </div>
</template>

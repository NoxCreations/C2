import { ref } from 'vue';

const toastContainer = ref(null);

export function useToast() {
    const show = (message, type = 'info', duration = 5000) => {
        if (toastContainer.value) {
            toastContainer.value.show(message, type, duration);
        }
    };

    const success = (message, duration = 5000) => {
        show(message, 'success', duration);
    };

    const error = (message, duration = 5000) => {
        show(message, 'error', duration);
    };

    const warning = (message, duration = 5000) => {
        show(message, 'warning', duration);
    };

    const info = (message, duration = 5000) => {
        show(message, 'info', duration);
    };

    return {
        show,
        success,
        error,
        warning,
        info,
        setContainer: (container) => {
            toastContainer.value = container;
        }
    };
}

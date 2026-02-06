/**
 * Real-time Data Composable
 * Handles auto-polling and real-time updates for the dashboard
 */

import { ref, onMounted, onUnmounted } from 'vue';
import axios from 'axios';
import { APP_CONFIG } from '../config/constants';

export function useRealtime(endpoint, options = {}) {
    const {
        interval = APP_CONFIG.REFRESH_INTERVAL,
        autoStart = true,
        onUpdate = null,
        onError = null,
    } = options;

    const data = ref(null);
    const loading = ref(false);
    const error = ref(null);
    const isPolling = ref(false);
    let intervalId = null;

    const fetchData = async () => {
        try {
            loading.value = true;
            error.value = null;

            const response = await axios.get(endpoint);
            
            if (response.data.success) {
                data.value = response.data;
                
                if (onUpdate) {
                    onUpdate(response.data);
                }
            }
        } catch (err) {
            error.value = err.message;
            console.error('Realtime fetch error:', err);
            
            if (onError) {
                onError(err);
            }
        } finally {
            loading.value = false;
        }
    };

    const startPolling = () => {
        if (isPolling.value) return;
        
        isPolling.value = true;
        fetchData(); // Initial fetch
        
        intervalId = setInterval(fetchData, interval);
    };

    const stopPolling = () => {
        if (intervalId) {
            clearInterval(intervalId);
            intervalId = null;
        }
        isPolling.value = false;
    };

    const refresh = () => {
        return fetchData();
    };

    // Auto-start if enabled
    onMounted(() => {
        if (autoStart) {
            startPolling();
        }
    });

    // Cleanup on unmount
    onUnmounted(() => {
        stopPolling();
    });

    // Pause polling when tab is hidden
    if (typeof document !== 'undefined') {
        const handleVisibilityChange = () => {
            if (document.hidden) {
                stopPolling();
            } else if (autoStart) {
                startPolling();
            }
        };

        document.addEventListener('visibilitychange', handleVisibilityChange);
        
        onUnmounted(() => {
            document.removeEventListener('visibilitychange', handleVisibilityChange);
        });
    }

    return {
        data,
        loading,
        error,
        isPolling,
        startPolling,
        stopPolling,
        refresh,
    };
}

export default useRealtime;

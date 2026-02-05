<script setup>
import { ref, watch, onMounted } from 'vue';

const props = defineProps({
    title: String,
    value: [String, Number],
    subtext: String,
    trend: String, // 'up', 'down', 'neutral'
    clickable: {
        type: Boolean,
        default: false
    }
});

const emit = defineEmits(['click']);
const displayValue = ref(0);
const isExpanded = ref(false);

// Animate number counting
const animateValue = (start, end, duration) => {
    if (typeof end !== 'number') {
        displayValue.value = end;
        return;
    }
    
    const range = end - start;
    const increment = range / (duration / 16);
    let current = start;
    
    const timer = setInterval(() => {
        current += increment;
        if ((increment > 0 && current >= end) || (increment < 0 && current <= end)) {
            displayValue.value = end;
            clearInterval(timer);
        } else {
            displayValue.value = Math.floor(current);
        }
    }, 16);
};

watch(() => props.value, (newVal, oldVal) => {
    if (typeof newVal === 'number' && typeof oldVal === 'number') {
        animateValue(oldVal, newVal, 500);
    } else {
        displayValue.value = newVal;
    }
});

onMounted(() => {
    displayValue.value = props.value;
});

const handleClick = () => {
    if (props.clickable) {
        isExpanded.value = !isExpanded.value;
        emit('click');
    }
};
</script>

<template>
    <div class="stat-card bg-panel p-6 relative overflow-hidden group transition-all duration-300"
         :class="{ 'cursor-pointer': clickable, 'hover:scale-105': clickable }"
         @click="handleClick">
        <div class="flex justify-between items-start mb-2">
            <h3 class="text-sm uppercase tracking-widest text-gray-400">{{ title }}</h3>
            <div class="flex items-center gap-2">
                <div class="status-indicator" :class="{
                    'online': trend === 'up',
                    'offline': trend === 'down',
                    'warning': trend === 'neutral'
                }"></div>
            </div>
        </div>
        
        <div class="text-5xl font-bold text-green-500 group-hover:text-cyan-400 transition-colors duration-300 glitch-text" 
             :data-text="displayValue">
            {{ displayValue }}
        </div>
        
        <div v-if="subtext" class="text-xs text-gray-500 mt-2 font-mono flex items-center">
            <span class="mr-1">></span> {{ subtext }}
        </div>
        
        <!-- Decorative Corners -->
        <div class="absolute bottom-0 right-0 w-4 h-4 border-b-2 border-r-2 border-green-500 group-hover:border-cyan-400 transition-colors"></div>
        <div class="absolute top-0 left-0 w-2 h-2 border-t border-l border-white opacity-20"></div>
        
        <!-- Hover gradient effect -->
        <div class="absolute inset-0 bg-gradient-to-br from-cyan-500/0 to-green-500/0 group-hover:from-cyan-500/10 group-hover:to-green-500/10 transition-all duration-300 pointer-events-none"></div>
    </div>
</template>

<style scoped>
.stat-card {
    border-left: 4px solid var(--neon-green);
    background: rgba(5, 5, 5, 0.8);
    backdrop-filter: blur(5px);
}
.stat-card:hover {
    border-left-color: var(--cyber-secondary);
    box-shadow: var(--shadow-md);
}
</style>

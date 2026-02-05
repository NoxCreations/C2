<script setup>
import { ref, watch, nextTick, computed } from 'vue';

const props = defineProps({
    title: {
        type: String,
        default: 'TERMINAL_V1.0'
    },
    lines: {
        type: Array,
        default: () => []
    }
});

const emit = defineEmits(['submit']);
const input = ref('');
const terminalContent = ref(null);
const commandHistory = ref([]);
const historyIndex = ref(-1);
const isFullscreen = ref(false);

const handleEnter = () => {
    if (!input.value.trim()) return;
    
    // Add to history
    commandHistory.value.push(input.value);
    historyIndex.value = commandHistory.value.length;
    
    // Handle built-in commands
    if (input.value.toLowerCase() === 'clear') {
        emit('submit', 'clear');
        input.value = '';
        return;
    }
    
    emit('submit', input.value);
    input.value = '';
};

const handleKeyUp = (e) => {
    if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (historyIndex.value > 0) {
            historyIndex.value--;
            input.value = commandHistory.value[historyIndex.value];
        }
    } else if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (historyIndex.value < commandHistory.value.length - 1) {
            historyIndex.value++;
            input.value = commandHistory.value[historyIndex.value];
        } else {
            historyIndex.value = commandHistory.value.length;
            input.value = '';
        }
    }
};

const copyOutput = () => {
    const text = props.lines.map(line => 
        `${line.prefix || ''} ${line.content}`
    ).join('\n');
    navigator.clipboard.writeText(text);
};

const toggleFullscreen = () => {
    isFullscreen.value = !isFullscreen.value;
};

const formatTime = () => {
    return new Date().toLocaleTimeString('en-US', { hour12: false });
};

// Auto scroll to bottom
watch(() => props.lines, async () => {
    await nextTick();
    if (terminalContent.value) {
        terminalContent.value.scrollTop = terminalContent.value.scrollHeight;
    }
}, { deep: true });
</script>

<template>
    <div class="terminal-window bg-panel flex flex-col min-h-[300px] border border-green-500/50 shadow-[0_0_10px_rgba(0,255,0,0.2)] transition-all duration-300"
         :class="{ 'fixed inset-4 z-50 min-h-0': isFullscreen }">
        <div class="panel-header flex justify-between items-center bg-green-900/30 p-2 border-b border-green-500">
            <span class="font-bold text-green-400 tracking-wider">>> {{ title }}</span>
            <div class="window-controls flex gap-3 text-xs items-center">
                <button @click="copyOutput" class="hover:text-cyan-400 transition-colors cyber-tooltip">
                    <span class="tooltip-text">Copy Output</span>
                    📋
                </button>
                <button @click="toggleFullscreen" class="hover:text-cyan-400 transition-colors cyber-tooltip">
                    <span class="tooltip-text">{{ isFullscreen ? 'Exit Fullscreen' : 'Fullscreen' }}</span>
                    {{ isFullscreen ? '⊡' : '□' }}
                </button>
                <span class="cursor-pointer hover:text-white">_</span>
                <span class="cursor-pointer text-red-500 hover:text-red-300">X</span>
            </div>
        </div>
        <div class="terminal-body flex-1 p-4 overflow-y-auto font-mono text-sm" ref="terminalContent">
            <div v-for="(line, index) in lines" :key="index" class="terminal-line mb-1 break-all flex items-start gap-2" :class="line.type">
                <span class="text-gray-600 text-xs flex-shrink-0 w-16">{{ formatTime() }}</span>
                <span v-if="line.prefix" class="text-pink-500 flex-shrink-0">{{ line.prefix }}</span>
                <span class="flex-1" v-html="line.content"></span>
            </div>
            <div class="input-line flex mt-2 items-center gap-2">
                <span class="text-gray-600 text-xs w-16">{{ formatTime() }}</span>
                <span class="text-green-500 blink">$</span>
                <input 
                    v-model="input" 
                    @keydown.enter="handleEnter"
                    @keydown="handleKeyUp" 
                    type="text" 
                    class="bg-transparent border-none outline-none text-green-400 flex-1 font-mono focus:ring-0"
                    autofocus
                    spellcheck="false"
                    placeholder="Type 'help' for commands..."
                />
            </div>
        </div>
    </div>
</template>

<style scoped>
.blink {
    animation: blinker 1s linear infinite;
}
@keyframes blinker {
    50% { opacity: 0; }
}
/* Custom Scrollbar */
.terminal-body::-webkit-scrollbar {
    width: 8px;
}
.terminal-body::-webkit-scrollbar-track {
    background: #001100;
}
.terminal-body::-webkit-scrollbar-thumb {
    background: #004400;
    border: 1px solid #00ff00;
} 
.terminal-line.error { @apply text-red-500; }
.terminal-line.success { @apply text-green-400; }
.terminal-line.info { @apply text-blue-400; }
.terminal-line.warning { @apply text-yellow-400; }
</style>

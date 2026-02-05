<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    project: {
        type: Object,
        default: () => ({
             title: 'C2_FRAMEWORK_ALPHA',
             description: `
# SYSTEM ARCHITECTURE
> SECURE COMMAND PROTOCOL IMPLEMENTED

## OBJECTIVES
- Establish persistent access
- Bypass standard perimeter defenses
- Exfiltrate high-value assets

## TECHNICAL DETAILS
Implemented using Laravel 10 for the orchestration layer and Vue 3 for the command interface. 
Communication is encrypted using custom AES-256 implementation rotated daily.

CODE_SNIPPET:
\`\`\`python
def connect():
    socket.connect((HOST, PORT))
    send_beacon()
\`\`\`
             `,
             tags: ['Laravel', 'Vue', 'Python', 'OpSec'],
             date: '2025-01-01'
        })
    }
});
</script>

<template>
    <Head :title="project.title" />

    <div class="min-h-screen bg-black text-green-500 font-mono p-8 relative">
        <div class="scanlines"></div>
        
        <div class="max-w-4xl mx-auto relative z-10">
            <Link href="/" class="btn-cyber text-sm inline-block mb-8">< RETURN_TO_ROOT</Link>
            
            <article class="bg-panel p-8 border-t-4 border-green-500">
                <header class="mb-8 border-b border-green-800 pb-4">
                    <div class="flex justify-between items-start">
                        <h1 class="text-4xl font-bold mb-2 text-pink-500 glitch" :data-text="project.title">{{ project.title }}</h1>
                        <span class="text-sm border border-green-500 px-2 py-1">{{ project.date }}</span>
                    </div>
                    <div class="flex gap-2 mt-4">
                        <span v-for="tag in project.tags" :key="tag" class="text-xs bg-green-900/30 px-2 py-1 text-green-300">
                            {{ tag }}
                        </span>
                    </div>
                </header>
                
                <div class="prose prose-invert prose-p:text-green-400 prose-headings:text-green-500 font-mono max-w-none">
                    <!-- Since we don't have a markdown renderer yet, we'll just display clean text or raw HTML if needed. 
                         For now, preserving whitespace. -->
                    <div class="whitespace-pre-wrap font-code text-sm leading-relaxed">
                        {{ project.description }}
                    </div>
                </div>
                
                <div class="mt-8 pt-8 border-t border-green-800 flex justify-between items-center text-xs text-gray-500">
                    <span>ID: {{ Math.random().toString(36).substr(2, 9).toUpperCase() }}</span>
                    <span>ENCRYPTED_VIEWER_V1.0</span>
                </div>
            </article>
        </div>
    </div>
</template>

<style scoped>
.prose {
    text-shadow: 0 0 2px rgba(0, 255, 0, 0.3);
}
</style>

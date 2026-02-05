<script setup>
import { Head, Link } from '@inertiajs/vue3';
import StatCard from '@/Components/StatCard.vue';
import Terminal from '@/Components/Terminal.vue';
import { ref } from 'vue';

const projects = [
    { title: 'C2_FRAMEWORK', desc: 'Advanced command & control infrastructure.', tags: ['Vue', 'Laravel', 'Python'] },
    { title: 'MALWARE_ANALYSIS', desc: 'Automated sandbox for behavioral analysis.', tags: ['Python', 'C++'] },
    { title: 'ZERO_DAY_HUNT', desc: 'Vulnerability research methodology.', tags: ['Reverse Engineering'] },
];

const skills = [
    { name: 'PENETRATION_TESTING', level: '95%' },
    { name: 'REVERSE_ENGINEERING', level: '80%' },
    { name: 'SECURE_CODING', level: '90%' },
];
</script>

<template>
    <Head title="Portfolio" />

    <div class="min-h-screen bg-black text-green-500 font-mono relative overflow-x-hidden">
        <div class="scanlines"></div>
        
        <!-- Hero Section -->
        <section class="h-screen flex flex-col justify-center items-center relative z-10 p-8">
            <h1 class="text-6xl md:text-8xl font-bold mb-4 glitch text-center" data-text="GERIJACKI">GERIJACKI</h1>
            <p class="text-xl md:text-2xl text-center typewriter mb-8">
                <span class="text-pink-500">root@cybersec:~$</span> ./execute_portfolio.sh
            </p>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 w-full max-w-4xl">
                <StatCard title="PROJECTS_COMPLETED" value="42" trend="up" />
                <StatCard title="VULNS_PATCHED" value="128" trend="up" />
                <StatCard title="FLAGS_CAPTURED" value="315" trend="up" />
            </div>

            <div class="absolute bottom-10 animate-bounce">
                <span class="text-xs">SCROLL_DOWN_FOR_DATA</span>
            </div>
        </section>

        <!-- Projects Grid -->
        <section class="p-8 md:p-16 relative z-10 bg-gray-900/50">
            <h2 class="text-4xl font-bold mb-12 border-l-8 border-green-500 pl-4">ACTIVE_PROJECTS</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div v-for="(project, i) in projects" :key="i" class="bg-panel p-6 hover:shadow-[0_0_20px_rgba(0,255,0,0.3)] transition-all cursor-pointer group">
                    <h3 class="text-2xl font-bold mb-2 group-hover:text-pink-500">{{ project.title }}</h3>
                    <p class="text-gray-400 mb-4">{{ project.desc }}</p>
                    <div class="flex gap-2 flex-wrap">
                        <span v-for="tag in project.tags" :key="tag" class="px-2 py-1 border border-green-500 text-xs">
                            {{ tag }}
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Terminal About -->
        <section class="p-8 md:p-16 relative z-10 max-w-5xl mx-auto">
             <Terminal title="WHOAMI" :lines="[
                 { prefix: '[SYS]', content: 'Retrieving user profile...' },
                 { prefix: '[DAT]', content: 'Name: Gerard' },
                 { prefix: '[DAT]', content: 'Role: Full Stack Cybersec Engineer' },
                 { prefix: '[DAT]', content: 'Mission: Secure the digital frontier.' },
                 { prefix: '[SYS]', content: 'EOF' },
             ]" />
        </section>

        <footer class="text-center p-8 border-t border-green-900 text-gray-600 text-sm z-10 relative">
            NO COPYRIGHT INTENDED. JUST CODE. <br>
            <Link :href="route('login')" class="hover:text-green-500">[ ADMIN_ACCESS ]</Link>
        </footer>
    </div>
</template>

<style scoped>
.typewriter {
    border-right: .15em solid orange;
    white-space: nowrap;
    overflow: hidden;
    animation: typing 3.5s steps(40, end), blink-caret .75s step-end infinite;
}
</style>

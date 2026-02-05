<script setup>
import { Head } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import axios from 'axios';

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            agents: 0,
            pending: 0,
            uptime: '0%'
        })
    }
});

// Real-time stats
const liveStats = ref({ ...props.stats });
const recentCommands = ref([]);
const loading = ref(false);

// Fetch live data
const fetchLiveData = async () => {
    try {
        const [agentsRes, commandsRes] = await Promise.all([
            axios.get('/api/c2/agents'),
            axios.get('/api/c2/commands/recent')
        ]);

        if (agentsRes.data.success) {
            const agents = agentsRes.data.agents;
            liveStats.value.agents = agents.filter(a => a.status === 'active').length;
        }

        if (commandsRes.data.success) {
            recentCommands.value = commandsRes.data.commands.slice(0, 10);
            liveStats.value.pending = commandsRes.data.commands.filter(c => c.status === 'pending').length;
        }
    } catch (error) {
        console.error('Error fetching live data:', error);
    }
};

// Auto-refresh every 10 seconds
let refreshInterval;
onMounted(() => {
    fetchLiveData();
    refreshInterval = setInterval(fetchLiveData, 10000);
});

onUnmounted(() => {
    if (refreshInterval) clearInterval(refreshInterval);
});

const formatTime = (timestamp) => {
    if (!timestamp) return 'Never';
    const date = new Date(timestamp);
    return date.toLocaleString();
};
</script>

<template>
    <Head title="Dashboard - C2 Platform" />

    <div class="min-h-screen bg-gray-50">
        <!-- Header -->
        <header class="bg-white border-b border-gray-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
                <div class="flex justify-between items-center">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">C2 Command & Control</h1>
                        <p class="text-sm text-gray-500 mt-1">Professional Agent Management Platform</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="text-sm text-gray-600">System Uptime: {{ liveStats.uptime }}</span>
                        <a href="/dashboard/agents" class="pro-btn pro-btn-primary">
                            View All Agents
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <!-- Active Agents -->
                <div class="pro-card">
                    <div class="pro-card-header">
                        <span class="pro-card-title">Active Agents</span>
                        <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="pro-card-body">
                        <div class="pro-stat">
                            <div class="pro-stat-value">{{ liveStats.agents }}</div>
                            <div class="pro-stat-label">Connected</div>
                        </div>
                    </div>
                </div>

                <!-- Pending Commands -->
                <div class="pro-card">
                    <div class="pro-card-header">
                        <span class="pro-card-title">Pending Commands</span>
                        <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="pro-card-body">
                        <div class="pro-stat">
                            <div class="pro-stat-value">{{ liveStats.pending }}</div>
                            <div class="pro-stat-label">Queued</div>
                        </div>
                    </div>
                </div>

                <!-- System Status -->
                <div class="pro-card">
                    <div class="pro-card-header">
                        <span class="pro-card-title">System Status</span>
                        <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <div class="pro-card-body">
                        <div class="pro-stat">
                            <div class="pro-stat-value text-green-600">{{ liveStats.uptime }}</div>
                            <div class="pro-stat-label">Uptime</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="pro-card">
                <div class="pro-card-header">
                    <span class="pro-card-title">Recent Command Activity</span>
                    <button @click="fetchLiveData" class="pro-btn pro-btn-sm pro-btn-secondary">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                        Refresh
                    </button>
                </div>
                <div class="pro-card-body">
                    <div v-if="recentCommands.length === 0" class="text-center py-8 text-gray-500">
                        No recent commands
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="pro-table">
                            <thead>
                                <tr>
                                    <th>Agent</th>
                                    <th>Command</th>
                                    <th>Status</th>
                                    <th>Executed At</th>
                                    <th>User</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cmd in recentCommands" :key="cmd.id">
                                    <td>
                                        <div class="font-medium">{{ cmd.agent?.hostname || 'Unknown' }}</div>
                                        <div class="text-xs text-gray-500">{{ cmd.agent?.uuid?.substring(0, 8) }}</div>
                                    </td>
                                    <td>
                                        <code class="text-sm bg-gray-100 px-2 py-1 rounded">{{ cmd.command }}</code>
                                    </td>
                                    <td>
                                        <span 
                                            class="status-indicator"
                                            :class="{
                                                'status-active': cmd.status === 'executed',
                                                'status-offline': cmd.status === 'failed',
                                                'status-lost': cmd.status === 'pending'
                                            }"
                                        >
                                            {{ cmd.status }}
                                        </span>
                                    </td>
                                    <td class="text-sm text-gray-600">{{ formatTime(cmd.executed_at) }}</td>
                                    <td class="text-sm">{{ cmd.user?.username || 'System' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>

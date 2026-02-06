<script setup>
import { Head } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import axios from 'axios';

const props = defineProps({
    agents: {
        type: Array,
        default: () => []
    }
});

// State
const liveAgents = ref([...props.agents]);
const selectedAgent = ref(null);
const showCommandModal = ref(false);
const showHistoryModal = ref(false);
const commandInput = ref('');
const executing = ref(false);
const commandResult = ref(null);
const filterStatus = ref('all');
const commandHistory = ref([]);
const loadingHistory = ref(false);
const showCreateModal = ref(false);
const createForm = ref({ name: '', notes: '' });
const createdAgent = ref(null);
const creating = ref(false);

// Auto-refresh agents
const fetchAgents = async () => {
    try {
        const response = await axios.get('/api/c2/agents');
        if (response.data.success) {
            liveAgents.value = response.data.agents.map(agent => ({
                id: agent.id,
                uuid: agent.uuid,
                hostname: agent.hostname,
                ip: agent.ip_address,
                platform: agent.platform,
                last_seen: formatLastSeen(agent.last_seen_at),
                status: agent.status,
                metadata: agent.metadata
            }));
        }
    } catch (error) {
        console.error('Error fetching agents:', error);
    }
};

let refreshInterval;
onMounted(() => {
    refreshInterval = setInterval(fetchAgents, 10000);
});

onUnmounted(() => {
    if (refreshInterval) clearInterval(refreshInterval);
});

// Computed
const filteredAgents = computed(() => {
    if (filterStatus.value === 'all') return liveAgents.value;
    return liveAgents.value.filter(a => a.status === filterStatus.value);
});

const statusCounts = computed(() => ({
    all: liveAgents.value.length,
    active: liveAgents.value.filter(a => a.status === 'active').length,
    offline: liveAgents.value.filter(a => a.status === 'offline').length,
    lost: liveAgents.value.filter(a => a.status === 'lost').length
}));

// Methods
const formatLastSeen = (timestamp) => {
    if (!timestamp) return 'Never';
    const date = new Date(timestamp);
    const now = new Date();
    const diff = Math.floor((now - date) / 1000);
    
    if (diff < 60) return 'Just now';
    if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
    if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
    return `${Math.floor(diff / 86400)}d ago`;
};

const openCommandModal = (agent) => {
    selectedAgent.value = agent;
    showCommandModal.value = true;
    commandInput.value = '';
    commandResult.value = null;
};

const closeCommandModal = () => {
    showCommandModal.value = false;
    selectedAgent.value = null;
    commandInput.value = '';
    commandResult.value = null;
};

const executeCommand = async () => {
    if (!commandInput.value.trim() || !selectedAgent.value) return;
    
    executing.value = true;
    commandResult.value = null;
    
    try {
        const response = await axios.post('/api/c2/commands/execute', {
            agent_uuid: selectedAgent.value.uuid,
            command: commandInput.value
        });
        
        if (response.data.success) {
            commandResult.value = {
                type: 'success',
                message: 'Command queued successfully. The agent will execute it on next heartbeat.',
                command: response.data.command
            };
            commandInput.value = '';
        }
    } catch (error) {
        commandResult.value = {
            type: 'error',
            message: error.response?.data?.message || 'Failed to execute command'
        };
    } finally {
        executing.value = false;
    }
};

const viewHistory = async (agent) => {
    selectedAgent.value = agent;
    showHistoryModal.value = true;
    loadingHistory.value = true;
    commandHistory.value = [];
    
    try {
        const response = await axios.get(`/api/c2/agents/${agent.uuid}/commands`);
        if (response.data.success) {
            commandHistory.value = response.data.commands;
        }
    } catch (error) {
        console.error('Error fetching command history:', error);
    } finally {
        loadingHistory.value = false;
    }
};

const closeHistoryModal = () => {
    showHistoryModal.value = false;
    selectedAgent.value = null;
    commandHistory.value = [];
};

const deleteAgent = async (agent) => {
    if (!confirm(`Are you sure you want to delete agent "${agent.hostname}"?`)) return;
    
    try {
        const response = await axios.delete(`/api/c2/agents/${agent.uuid}`);
        if (response.data.success) {
            liveAgents.value = liveAgents.value.filter(a => a.uuid !== agent.uuid);
        }
    } catch (error) {
        alert('Failed to delete agent');
    }
};

const openCreateModal = () => {
    showCreateModal.value = true;
    createForm.value = { name: '', notes: '' };
    createdAgent.value = null;
};

const closeCreateModal = () => {
    showCreateModal.value = false;
    createForm.value = { name: '', notes: '' };
    createdAgent.value = null;
};

const createAgent = async () => {
    creating.value = true;
    
    try {
        const response = await axios.post('/api/c2/agents/create', createForm.value);
        
        if (response.data.success) {
            createdAgent.value = response.data.data;
            await fetchAgents(); // Refresh the list
        }
    } catch (error) {
        alert('Failed to create agent: ' + (error.response?.data?.message || error.message));
    } finally {
        creating.value = false;
    }
};

const copyUUID = (uuid) => {
    navigator.clipboard.writeText(uuid);
    alert('UUID copied to clipboard!');
};

const formatTimestamp = (timestamp) => {
    if (!timestamp) return 'N/A';
    return new Date(timestamp).toLocaleString();
};

const getStatusColor = (status) => {
    switch (status) {
        case 'executed': return 'text-green-600 bg-green-50';
        case 'failed': return 'text-red-600 bg-red-50';
        case 'pending': return 'text-yellow-600 bg-yellow-50';
        default: return 'text-gray-600 bg-gray-50';
    }
};
</script>

<template>
    <Head title="Agents - C2 Platform" />

    <div class="min-h-screen bg-gray-50">
        <!-- Header -->
        <header class="bg-white border-b border-gray-200 shadow-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
                <div class="flex justify-between items-center">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Agent Management</h1>
                        <p class="text-sm text-gray-500 mt-1">Monitor and control connected agents</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <button @click="openCreateModal" class="pro-btn pro-btn-success pro-btn-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Create Agent
                        </button>
                        <button @click="fetchAgents" class="pro-btn pro-btn-secondary pro-btn-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                            Refresh
                        </button>
                        <a href="/dashboard" class="pro-btn pro-btn-primary pro-btn-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                            </svg>
                            Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Stats -->
            <div class="grid grid-cols-4 gap-4 mb-6">
                <button 
                    @click="filterStatus = 'all'"
                    class="pro-card cursor-pointer transition-all"
                    :class="{ 'ring-2 ring-blue-500': filterStatus === 'all' }"
                >
                    <div class="text-center">
                        <div class="text-3xl font-bold text-gray-900">{{ statusCounts.all }}</div>
                        <div class="text-sm text-gray-600 mt-1 font-medium">Total Agents</div>
                    </div>
                </button>
                
                <button 
                    @click="filterStatus = 'active'"
                    class="pro-card cursor-pointer transition-all"
                    :class="{ 'ring-2 ring-green-500': filterStatus === 'active' }"
                >
                    <div class="text-center">
                        <div class="text-3xl font-bold text-green-600">{{ statusCounts.active }}</div>
                        <div class="text-sm text-gray-600 mt-1 font-medium">Active</div>
                    </div>
                </button>
                
                <button 
                    @click="filterStatus = 'offline'"
                    class="pro-card cursor-pointer transition-all"
                    :class="{ 'ring-2 ring-red-500': filterStatus === 'offline' }"
                >
                    <div class="text-center">
                        <div class="text-3xl font-bold text-red-600">{{ statusCounts.offline }}</div>
                        <div class="text-sm text-gray-600 mt-1 font-medium">Offline</div>
                    </div>
                </button>
                
                <button 
                    @click="filterStatus = 'lost'"
                    class="pro-card cursor-pointer transition-all"
                    :class="{ 'ring-2 ring-yellow-500': filterStatus === 'lost' }"
                >
                    <div class="text-center">
                        <div class="text-3xl font-bold text-yellow-600">{{ statusCounts.lost }}</div>
                        <div class="text-sm text-gray-600 mt-1 font-medium">Lost</div>
                    </div>
                </button>
            </div>

            <!-- Agents Table -->
            <div class="pro-card">
                <div class="pro-card-header">
                    <span class="pro-card-title">Connected Agents ({{ filteredAgents.length }})</span>
                </div>
                <div class="pro-card-body">
                    <div v-if="filteredAgents.length === 0" class="text-center py-12 text-gray-500">
                        <svg class="w-16 h-16 mx-auto mb-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                        </svg>
                        <p class="font-medium">No agents found</p>
                        <p class="text-sm mt-1">{{ filterStatus !== 'all' ? `No ${filterStatus} agents` : 'Start an agent to see it here' }}</p>
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="pro-table">
                            <thead>
                                <tr>
                                    <th>Hostname</th>
                                    <th>IP Address</th>
                                    <th>Platform</th>
                                    <th>Status</th>
                                    <th>Last Seen</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="agent in filteredAgents" :key="agent.uuid">
                                    <td>
                                        <div class="font-medium text-gray-900">{{ agent.hostname }}</div>
                                        <div class="text-xs text-gray-500 font-mono">{{ agent.uuid.substring(0, 13) }}...</div>
                                    </td>
                                    <td class="text-sm text-gray-700">{{ agent.ip }}</td>
                                    <td class="text-sm text-gray-700">{{ agent.platform }}</td>
                                    <td>
                                        <span 
                                            class="status-indicator"
                                            :class="{
                                                'status-active': agent.status === 'active',
                                                'status-offline': agent.status === 'offline',
                                                'status-lost': agent.status === 'lost'
                                            }"
                                        >
                                            {{ agent.status }}
                                        </span>
                                    </td>
                                    <td class="text-sm text-gray-600">{{ agent.last_seen }}</td>
                                    <td>
                                        <div class="flex gap-2">
                                            <button 
                                                @click="openCommandModal(agent)"
                                                class="pro-btn pro-btn-sm pro-btn-primary"
                                                :disabled="agent.status !== 'active'"
                                                title="Execute Command"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                                </svg>
                                                CMD
                                            </button>
                                            <button 
                                                @click="viewHistory(agent)"
                                                class="pro-btn pro-btn-sm pro-btn-secondary"
                                                title="View Command History"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                                History
                                            </button>
                                            <button 
                                                @click="deleteAgent(agent)"
                                                class="pro-btn pro-btn-sm pro-btn-danger"
                                                title="Delete Agent"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>

        <!-- Command Modal -->
        <div v-if="showCommandModal" class="pro-modal-overlay" @click.self="closeCommandModal">
            <div class="pro-modal">
                <div class="pro-modal-header">
                    <h3 class="pro-modal-title">Execute Command</h3>
                    <button @click="closeCommandModal" class="text-gray-400 hover:text-gray-600 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                <div class="pro-modal-body">
                    <div class="mb-4">
                        <div class="text-sm font-medium text-gray-700 mb-2">Target Agent:</div>
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                            <div class="flex justify-between items-center">
                                <div>
                                    <div class="font-medium text-gray-900">{{ selectedAgent?.hostname }}</div>
                                    <div class="text-xs text-gray-500 mt-1">{{ selectedAgent?.platform }} • {{ selectedAgent?.ip }}</div>
                                </div>
                                <span class="status-indicator status-active">
                                    {{ selectedAgent?.status }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Command:</label>
                        <input 
                            v-model="commandInput"
                            type="text"
                            class="pro-input font-mono"
                            placeholder="Enter command (e.g., whoami, ipconfig, ls -la)"
                            @keyup.enter="executeCommand"
                            :disabled="executing"
                        />
                        <p class="text-xs text-gray-500 mt-1">Press Enter or click Execute to run</p>
                    </div>

                    <div v-if="commandResult" class="pro-alert" :class="{
                        'pro-alert-success': commandResult.type === 'success',
                        'pro-alert-danger': commandResult.type === 'error'
                    }">
                        <div class="font-medium mb-1">{{ commandResult.type === 'success' ? 'Success' : 'Error' }}</div>
                        <div class="text-sm">{{ commandResult.message }}</div>
                    </div>
                </div>
                <div class="pro-modal-footer">
                    <button @click="closeCommandModal" class="pro-btn pro-btn-secondary">
                        Cancel
                    </button>
                    <button 
                        @click="executeCommand" 
                        class="pro-btn pro-btn-primary"
                        :disabled="!commandInput.trim() || executing"
                    >
                        <span v-if="executing" class="flex items-center gap-2">
                            <span class="pro-spinner"></span>
                            Executing...
                        </span>
                        <span v-else class="flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                            </svg>
                            Execute
                        </span>
                    </button>
                </div>
            </div>
        </div>

        <!-- History Modal -->
        <div v-if="showHistoryModal" class="pro-modal-overlay" @click.self="closeHistoryModal">
            <div class="pro-modal" style="max-width: 900px;">
                <div class="pro-modal-header">
                    <h3 class="pro-modal-title">Command History - {{ selectedAgent?.hostname }}</h3>
                    <button @click="closeHistoryModal" class="text-gray-400 hover:text-gray-600 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                <div class="pro-modal-body">
                    <div v-if="loadingHistory" class="text-center py-8">
                        <div class="pro-spinner mx-auto mb-3"></div>
                        <p class="text-gray-500">Loading command history...</p>
                    </div>
                    <div v-else-if="commandHistory.length === 0" class="text-center py-8 text-gray-500">
                        <svg class="w-16 h-16 mx-auto mb-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <p class="font-medium">No commands executed yet</p>
                        <p class="text-sm mt-1">Execute a command to see it here</p>
                    </div>
                    <div v-else class="space-y-3">
                        <div v-for="cmd in commandHistory" :key="cmd.id" class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                            <div class="flex justify-between items-start mb-2">
                                <div class="flex-1">
                                    <code class="text-sm font-mono bg-white px-2 py-1 rounded border border-gray-200">{{ cmd.command }}</code>
                                </div>
                                <span class="ml-3 px-2 py-1 text-xs font-medium rounded" :class="getStatusColor(cmd.status)">
                                    {{ cmd.status }}
                                </span>
                            </div>
                            <div v-if="cmd.output" class="mt-3 bg-gray-900 text-gray-100 p-3 rounded font-mono text-xs overflow-x-auto">
                                <pre class="whitespace-pre-wrap">{{ cmd.output }}</pre>
                            </div>
                            <div class="mt-2 flex justify-between text-xs text-gray-500">
                                <span>Executed: {{ formatTimestamp(cmd.executed_at) }}</span>
                                <span v-if="cmd.user">By: {{ cmd.user.username }}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="pro-modal-footer">
                    <button @click="closeHistoryModal" class="pro-btn pro-btn-secondary">
                        Close
                    </button>
                </div>
            </div>
        </div>

        <!-- Create Agent Modal -->
        <div v-if="showCreateModal" class="pro-modal-overlay" @click.self="closeCreateModal">
            <div class="pro-modal">
                <div class="pro-modal-header">
                    <h3 class="pro-modal-title">Create New Agent</h3>
                    <button @click="closeCreateModal" class="text-gray-400 hover:text-gray-600 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                <div class="pro-modal-body">
                    <div v-if="!createdAgent">
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Agent Name (Optional):</label>
                            <input 
                                v-model="createForm.name"
                                type="text"
                                class="pro-input"
                                placeholder="e.g., My PC Agent"
                                :disabled="creating"
                            />
                            <p class="text-xs text-gray-500 mt-1">A friendly name for this agent</p>
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Notes (Optional):</label>
                            <textarea 
                                v-model="createForm.notes"
                                class="pro-input"
                                rows="3"
                                placeholder="Any additional notes about this agent..."
                                :disabled="creating"
                            ></textarea>
                        </div>
                    </div>

                    <div v-else class="space-y-4">
                        <div class="pro-alert pro-alert-success">
                            <div class="font-medium mb-1">Agent Created Successfully!</div>
                            <div class="text-sm">Copy the UUID below and configure it in your PC agent.</div>
                        </div>

                        <div class="bg-gray-50 border-2 border-green-200 rounded-lg p-4">
                            <div class="text-sm font-medium text-gray-700 mb-2">Agent UUID:</div>
                            <div class="flex items-center gap-2">
                                <code class="flex-1 bg-white px-3 py-2 rounded border border-gray-300 font-mono text-sm">
                                    {{ createdAgent.uuid }}
                                </code>
                                <button 
                                    @click="copyUUID(createdAgent.uuid)"
                                    class="pro-btn pro-btn-sm pro-btn-primary"
                                    title="Copy to clipboard"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                                    </svg>
                                    Copy
                                </button>
                            </div>
                        </div>

                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                            <div class="flex gap-2">
                                <svg class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <div class="text-sm text-blue-800">
                                    <p class="font-medium mb-1">Next Steps:</p>
                                    <ol class="list-decimal list-inside space-y-1">
                                        <li>Copy the UUID above</li>
                                        <li>Configure it in your PC agent</li>
                                        <li>Start the agent - it will appear as "active" once connected</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="pro-modal-footer">
                    <button @click="closeCreateModal" class="pro-btn pro-btn-secondary">
                        {{ createdAgent ? 'Close' : 'Cancel' }}
                    </button>
                    <button 
                        v-if="!createdAgent"
                        @click="createAgent" 
                        class="pro-btn pro-btn-primary"
                        :disabled="creating"
                    >
                        <span v-if="creating" class="flex items-center gap-2">
                            <span class="pro-spinner"></span>
                            Creating...
                        </span>
                        <span v-else class="flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Create Agent
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

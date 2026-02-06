<script setup>
import { Head } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import LanguageSwitcher from '../../Components/LanguageSwitcher.vue';
import { useRealtime } from '../../composables/useRealtime';
import { APP_CONFIG } from '../../config/constants';

const { t } = useI18n();

const props = defineProps({
    agents: {
        type: Array,
        default: () => []
    }
});

// State
const selectedAgent = ref(null);
const searchQuery = ref('');
const commandInput = ref('');
const commandHistory = ref([]);
const terminalOutput = ref([]);
const executing = ref(false);

// Real-time data
const { data: realtimeData, refresh } = useRealtime('/api/c2/agents', {
    interval: 5000, // 5 seconds
    onUpdate: (data) => {
        // Update agents list
        agents.value = data.agents || [];
        
        // Update selected agent if it exists
        if (selectedAgent.value) {
            const updated = agents.value.find(a => a.uuid === selectedAgent.value.uuid);
            if (updated) {
                selectedAgent.value = updated;
            }
        }
    }
});

const agents = ref([...props.agents]);

// Computed
const filteredAgents = computed(() => {
    if (!searchQuery.value) return agents.value;
    
    const query = searchQuery.value.toLowerCase();
    return agents.value.filter(agent => 
        agent.hostname?.toLowerCase().includes(query) ||
        agent.ip?.toLowerCase().includes(query) ||
        agent.platform?.toLowerCase().includes(query) ||
        agent.uuid?.toLowerCase().includes(query)
    );
});

const activeAgents = computed(() => 
    agents.value.filter(a => a.status === 'active').length
);

const offlineAgents = computed(() => 
    agents.value.filter(a => a.status === 'offline').length
);

const lostAgents = computed(() => 
    agents.value.filter(a => a.status === 'lost').length
);

const recentActivity = ref([]);

// Methods
const selectAgent = (agent) => {
    selectedAgent.value = agent;
    commandHistory.value = [];
    terminalOutput.value = [];
    loadAgentCommands(agent.uuid);
};

const loadAgentCommands = async (uuid) => {
    try {
        const response = await axios.get(`/api/c2/agents/${uuid}/commands`);
        if (response.data.success && response.data.commands) {
            commandHistory.value = response.data.commands.slice(0, 20);
            
            // Display recent command results in terminal
            const recentCommands = response.data.commands.slice(0, 5);
            recentCommands.reverse().forEach(cmd => {
                if (cmd.status === 'executed' && cmd.output) {
                    // Check if this command is already in terminal output
                    const alreadyDisplayed = terminalOutput.value.some(
                        output => output.commandId === cmd.id
                    );
                    
                    if (!alreadyDisplayed) {
                        terminalOutput.value.push({
                            type: 'command',
                            content: cmd.command,
                            timestamp: new Date(cmd.created_at),
                            commandId: cmd.id
                        });
                        terminalOutput.value.push({
                            type: cmd.output.includes('error') || cmd.output.includes('Error') ? 'error' : 'result',
                            content: cmd.output,
                            timestamp: new Date(cmd.updated_at),
                            commandId: cmd.id
                        });
                    }
                }
            });
        }
    } catch (error) {
        console.error('Error loading commands:', error);
    }
};

const executeCommand = async () => {
    if (!commandInput.value.trim() || !selectedAgent.value || executing.value) return;
    
    const command = commandInput.value.trim();
    executing.value = true;
    
    // Add to terminal output
    terminalOutput.value.push({
        type: 'command',
        content: command,
        timestamp: new Date()
    });
    
    try {
        const response = await axios.post('/api/c2/commands/execute', {
            agent_uuid: selectedAgent.value.uuid,
            command: command
        });
        
        if (response.data.success) {
            const commandId = response.data.command_id;
            
            terminalOutput.value.push({
                type: 'info',
                content: t('commands.queued_success'),
                timestamp: new Date()
            });
            
            // Clear input
            commandInput.value = '';
            
            // Poll for command result
            pollCommandResult(commandId, selectedAgent.value.uuid);
        }
    } catch (error) {
        terminalOutput.value.push({
            type: 'error',
            content: error.response?.data?.message || t('commands.execution_failed'),
            timestamp: new Date()
        });
    } finally {
        executing.value = false;
    }
};

// Poll for command execution result
const pollCommandResult = (commandId, agentUuid, attempts = 0) => {
    const maxAttempts = 30; // 30 seconds max
    
    if (attempts >= maxAttempts) {
        terminalOutput.value.push({
            type: 'error',
            content: 'Command execution timeout - agent may be offline',
            timestamp: new Date()
        });
        return;
    }
    
    setTimeout(async () => {
        try {
            const response = await axios.get(`/api/c2/commands/${commandId}`);
            
            if (response.data.success && response.data.command) {
                const cmd = response.data.command;
                
                if (cmd.status === 'executed') {
                    // Command completed - show result
                    terminalOutput.value.push({
                        type: 'result',
                        content: cmd.output || 'Command executed successfully (no output)',
                        timestamp: new Date(),
                        commandId: cmd.id
                    });
                    
                    // Reload command history
                    loadAgentCommands(agentUuid);
                } else if (cmd.status === 'failed') {
                    terminalOutput.value.push({
                        type: 'error',
                        content: cmd.output || 'Command execution failed',
                        timestamp: new Date(),
                        commandId: cmd.id
                    });
                } else {
                    // Still pending - poll again
                    pollCommandResult(commandId, agentUuid, attempts + 1);
                }
            }
        } catch (error) {
            console.error('Error polling command result:', error);
            // Continue polling on error
            pollCommandResult(commandId, agentUuid, attempts + 1);
        }
    }, 1000); // Poll every second
};

const handleKeyPress = (event) => {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        executeCommand();
    }
};

const formatTime = (timestamp) => {
    if (!timestamp) return t('common.never');
    const date = new Date(timestamp);
    const now = new Date();
    const diff = Math.floor((now - date) / 1000);
    
    if (diff < 60) return t('common.just_now');
    if (diff < 3600) return t('common.minutes_ago', { count: Math.floor(diff / 60) });
    if (diff < 86400) return t('common.hours_ago', { count: Math.floor(diff / 3600) });
    return t('common.days_ago', { count: Math.floor(diff / 86400) });
};

const getStatusClass = (status) => {
    const classes = {
        active: 'status-active',
        offline: 'status-offline',
        lost: 'status-lost'
    };
    return classes[status] || 'status-offline';
};

// Auto-select first agent if none selected
watch(() => agents.value, (newAgents) => {
    if (!selectedAgent.value && newAgents.length > 0) {
        selectAgent(newAgents[0]);
    }
}, { immediate: true });

// Load recent activity
const loadRecentActivity = async () => {
    try {
        const response = await axios.get('/api/c2/commands/recent');
        if (response.data.success) {
            recentActivity.value = response.data.commands.slice(0, 10);
        }
    } catch (error) {
        console.error('Error loading activity:', error);
    }
};

onMounted(() => {
    loadRecentActivity();
    setInterval(loadRecentActivity, 10000); // Update every 10 seconds
});
</script>

<template>
    <Head :title="t('dashboard.title')" />

    <div class="min-h-screen bg-gray-50">
        <!-- Top Header -->
        <header class="bg-white border-b border-gray-200 h-16 flex items-center px-6 sticky top-0 z-50">
            <div class="flex items-center gap-3 flex-1">
                <div class="w-10 h-10 bg-gradient-to-br from-purple-600 to-purple-800 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"></path>
                    </svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-gray-900">{{ t('dashboard.title') }}</h1>
                    <p class="text-xs text-gray-500">{{ t('dashboard.subtitle') }}</p>
                </div>
            </div>
            
            <div class="flex items-center gap-4">
                <span class="live-indicator">
                    <span class="live-dot"></span>
                    LIVE
                </span>
                <LanguageSwitcher />
            </div>
        </header>

        <!-- Unified Dashboard -->
        <div class="unified-dashboard">
            <!-- Left Panel - Agent List -->
            <div class="agent-list-panel">
                <div class="agent-list-header">
                    <input 
                        v-model="searchQuery"
                        type="text" 
                        :placeholder="t('agents.search_placeholder') || 'Search agents...'"
                        class="agent-search"
                    />
                    
                    <div class="agent-stats">
                        <div class="agent-stat">
                            <div class="agent-stat-value text-green-600">{{ activeAgents }}</div>
                            <div class="agent-stat-label">{{ t('agents.active') }}</div>
                        </div>
                        <div class="agent-stat">
                            <div class="agent-stat-value text-gray-600">{{ offlineAgents }}</div>
                            <div class="agent-stat-label">{{ t('agents.offline') }}</div>
                        </div>
                        <div class="agent-stat">
                            <div class="agent-stat-value text-yellow-600">{{ lostAgents }}</div>
                            <div class="agent-stat-label">{{ t('agents.lost') }}</div>
                        </div>
                    </div>
                </div>

                <div class="agent-list-scroll">
                    <div v-if="filteredAgents.length === 0" class="empty-state">
                        <svg class="empty-state-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                        </svg>
                        <div class="empty-state-title">{{ t('agents.no_agents') }}</div>
                        <div class="empty-state-description">{{ t('agents.no_agents_desc') }}</div>
                    </div>

                    <div 
                        v-for="agent in filteredAgents" 
                        :key="agent.uuid"
                        class="agent-item"
                        :class="{ selected: selectedAgent?.uuid === agent.uuid }"
                        @click="selectAgent(agent)"
                    >
                        <div class="agent-item-header">
                            <span class="agent-hostname">{{ agent.hostname }}</span>
                            <span class="status-indicator" :class="getStatusClass(agent.status)">
                                {{ t(`status.${agent.status}`) }}
                            </span>
                        </div>
                        <div class="agent-item-details">
                            <div class="agent-detail-row">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path>
                                </svg>
                                {{ agent.ip }}
                            </div>
                            <div class="agent-detail-row">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                {{ formatTime(agent.last_seen) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Center Panel - Terminal -->
            <div class="terminal-panel">
                <div v-if="!selectedAgent" class="empty-state">
                    <svg class="empty-state-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <div class="empty-state-title">{{ t('agents.select_agent') || 'Select an agent' }}</div>
                    <div class="empty-state-description">{{ t('agents.select_agent_desc') || 'Choose an agent from the list to view details and execute commands' }}</div>
                </div>

                <template v-else>
                    <!-- Agent Info -->
                    <div class="agent-info-grid">
                        <div class="info-item">
                            <div class="info-label">{{ t('agents.hostname') }}</div>
                            <div class="info-value">{{ selectedAgent.hostname }}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">{{ t('agents.ip_address') }}</div>
                            <div class="info-value">{{ selectedAgent.ip }}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">{{ t('agents.platform') }}</div>
                            <div class="info-value">{{ selectedAgent.platform }}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">{{ t('agents.status') }}</div>
                            <div class="info-value">
                                <span class="status-indicator" :class="getStatusClass(selectedAgent.status)">
                                    {{ t(`status.${selectedAgent.status}`) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Terminal -->
                    <div class="terminal-container">
                        <div class="terminal-output">
                            <div v-if="terminalOutput.length === 0" style="color: #64748b;">
                                {{ t('commands.terminal_ready') || 'Terminal ready. Enter a command below.' }}
                            </div>
                            <div v-for="(output, index) in terminalOutput" :key="index">
                                <div v-if="output.type === 'command'">
                                    <span class="terminal-prompt">$</span>
                                    <span class="terminal-command">{{ output.content }}</span>
                                </div>
                                <div v-else-if="output.type === 'result'" class="terminal-result">
                                    {{ output.content }}
                                </div>
                                <div v-else-if="output.type === 'info'" class="terminal-result" style="color: #60a5fa;">
                                    {{ output.content }}
                                </div>
                                <div v-else-if="output.type === 'error'" class="terminal-result terminal-error">
                                    {{ output.content }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Command Input -->
                    <div class="terminal-input-container">
                        <div class="terminal-input-wrapper">
                            <span class="terminal-prompt" style="color: #10b981;">$</span>
                            <input 
                                v-model="commandInput"
                                type="text"
                                :placeholder="t('commands.command_placeholder')"
                                class="terminal-input"
                                @keypress="handleKeyPress"
                                :disabled="executing"
                            />
                            <button 
                                @click="executeCommand"
                                class="pro-btn pro-btn-primary"
                                :disabled="!commandInput.trim() || executing"
                            >
                                <svg v-if="executing" class="w-4 h-4 pro-spinner" fill="none" stroke="currentColor" viewBox="0 0 24 24"></svg>
                                <span v-else>{{ t('commands.execute_btn') }}</span>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Right Panel - Metrics -->
            <div class="metrics-panel">
                <div class="metrics-header">
                    <h3 class="metrics-title">{{ t('dashboard.system_overview') || 'System Overview' }}</h3>
                </div>

                <div class="metrics-scroll">
                    <!-- Total Agents -->
                    <div class="metric-card">
                        <div class="metric-card-header">
                            <div class="metric-icon success">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                            <div class="flex-1">
                                <div class="metric-label">{{ t('agents.total_agents') }}</div>
                                <div class="metric-value">{{ agents.length }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="metric-card">
                        <div class="metric-label" style="margin-bottom: 0.75rem;">{{ t('dashboard.recent_activity') }}</div>
                        <div class="activity-feed">
                            <div v-if="recentActivity.length === 0" class="text-sm text-gray-500 text-center py-4">
                                {{ t('dashboard.no_recent_commands') }}
                            </div>
                            <div 
                                v-for="activity in recentActivity.slice(0, 5)" 
                                :key="activity.id"
                                class="activity-item"
                                :class="{ success: activity.status === 'executed', error: activity.status === 'failed' }"
                            >
                                <div class="activity-time">{{ formatTime(activity.created_at) }}</div>
                                <div class="activity-message">
                                    <strong>{{ activity.agent?.hostname || 'Unknown' }}</strong>: {{ activity.command }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>



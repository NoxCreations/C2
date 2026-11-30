<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { ref, computed, watch, onMounted } from "vue";
import { useI18n } from "vue-i18n";
import axios from "axios";
import LanguageSwitcher from "../../Components/LanguageSwitcher.vue";
import { useRealtime } from "../../composables/useRealtime";
import { useToast } from "../../composables/useToast";
import { useEncryption } from "../../composables/useEncryption";
import { useCommandPoller } from "../../composables/useCommandPoller";
import { APP_CONFIG } from "../../config/constants";

const { t } = useI18n();
const { showToast } = useToast();
const { encrypt, decrypt, isEncryptionEnabled } = useEncryption();
const commandPoller = useCommandPoller();

const props = defineProps({
    agents: {
        type: Array,
        default: () => [],
    },
});

// State
const selectedAgent = ref(null);
const searchQuery = ref("");
const commandInput = ref("");
const commandHistory = ref([]);
const terminalOutput = ref([]);
const executing = ref(false);
const fileInput = ref(null);
const uploading = ref(false);

// Broadcast to all agents, optionally filtered by platform/distro/family/pkg/arch.
// The target preview comes from the server so the shown count and the real
// fan-out use exactly the same matching rules.
const broadcastCommand = ref("");
const broadcastFilters = ref({
    platform: "",
    distro: "",
    distro_version: "",
    distro_family: "",
    package_manager: "",
    architecture: "",
    kernel_version: "",
    init_system: "",
    container: "",
    hostname: "",
    tags: "",
});
const broadcasting = ref(false);
const confirmingBroadcast = ref(false);
const lastBroadcast = ref(null);
const cancellingBroadcast = ref(false);
const broadcastStagger = ref("");
const broadcastTemplateId = ref(null);
const broadcastTemplates = ref([]);
const broadcastGroups = ref([]);
const broadcastGroup = ref("");
const savingGroup = ref(false);
const previewingBroadcast = ref(false);
const broadcastPreview = ref({
    count: 0,
    skipped: { stale: 0, status: 0 },
    targets: [],
});
let broadcastPreviewTimer = null;

const broadcastFilterPayload = () => {
    const payload = {};

    for (const key of Object.keys(broadcastFilters.value)) {
        const raw = broadcastFilters.value[key];
        const value = typeof raw === "string" ? raw.trim() : raw;

        if (!value) continue;

        if (key === "tags") {
            const tags = value
                .split(",")
                .map((tag) => tag.trim())
                .filter(Boolean);
            if (tags.length) payload.tags = tags;
            continue;
        }

        payload[key] = value;
    }

    if (broadcastStagger.value !== "" && Number(broadcastStagger.value) > 0) {
        payload.stagger_seconds = Number(broadcastStagger.value);
    }

    if (broadcastTemplateId.value) {
        payload.template_id = broadcastTemplateId.value;
    }

    return payload;
};

const broadcastFiltersOnly = () => {
    const { stagger_seconds, template_id, ...filters } = broadcastFilterPayload();

    return filters;
};

const loadBroadcastAssets = async () => {
    try {
        const [templatesResponse, groupsResponse] = await Promise.all([
            axios.get("/api/c2/command-templates"),
            axios.get("/api/c2/target-groups"),
        ]);

        if (templatesResponse.data.success) {
            broadcastTemplates.value = templatesResponse.data.templates;
        }

        if (groupsResponse.data.success) {
            broadcastGroups.value = groupsResponse.data.groups;
        }
    } catch (error) {
        console.error("Error loading broadcast assets:", error);
    }
};

const applyBroadcastTemplate = () => {
    const template = broadcastTemplates.value.find(
        (item) => item.id === Number(broadcastTemplateId.value),
    );

    if (template) {
        broadcastCommand.value = template.command;
    }
};

const applyBroadcastGroup = () => {
    const group = broadcastGroups.value.find(
        (item) => item.name === broadcastGroup.value,
    );

    if (!group) return;

    const { tags, ...filters } = group.filters || {};

    broadcastFilters.value = {
        platform: "",
        distro: "",
        distro_version: "",
        distro_family: "",
        package_manager: "",
        architecture: "",
        kernel_version: "",
        init_system: "",
        container: "",
        hostname: "",
        tags: Array.isArray(tags) ? tags.join(", ") : "",
        ...filters,
    };
};

const saveBroadcastGroup = async () => {
    if (savingGroup.value) return;

    const name = window.prompt(
        t("broadcast.group_name_prompt") || "Name for this target group",
    );

    if (!name || !name.trim()) return;

    savingGroup.value = true;

    try {
        const response = await axios.post("/api/c2/target-groups", {
            name: name.trim(),
            filters: broadcastFiltersOnly(),
        });

        if (response.data.success) {
            showToast(t("broadcast.group_saved") || "Target group saved");
            broadcastGroup.value = response.data.group.name;
            await loadBroadcastAssets();
        }
    } catch (error) {
        showToast(
            error.response?.data?.message ||
                t("broadcast.group_save_failed") ||
                "Failed to save target group",
            "error",
        );
    } finally {
        savingGroup.value = false;
    }
};

const refreshBroadcastPreview = async () => {
    previewingBroadcast.value = true;
    try {
        const response = await axios.post(
            "/api/c2/commands/broadcast/preview",
            broadcastFilterPayload(),
        );
        if (response.data.success) {
            broadcastPreview.value = response.data;
        }
    } catch (error) {
        console.error("Error previewing broadcast targets:", error);
        broadcastPreview.value = {
            count: 0,
            skipped: { stale: 0, status: 0 },
            targets: [],
        };
    } finally {
        previewingBroadcast.value = false;
    }
};

const broadcastSkipped = computed(
    () =>
        (broadcastPreview.value.skipped?.stale || 0) +
        (broadcastPreview.value.skipped?.status || 0),
);

// Values actually reported by the connected agents, offered as filter hints.
const broadcastOptions = computed(() => {
    const distinct = (key) =>
        [
            ...new Set(
                agents.value.map((agent) => agent[key]).filter(Boolean),
            ),
        ].sort();

    return {
        platform: distinct("platform"),
        distro: distinct("distro"),
        distro_version: distinct("distro_version"),
        distro_family: distinct("distro_family"),
        package_manager: distinct("package_manager"),
        architecture: distinct("architecture"),
        kernel_version: distinct("kernel_version"),
        init_system: distinct("init_system"),
        container: distinct("container"),
    };
});

watch(
    broadcastFilters,
    () => {
        confirmingBroadcast.value = false;
        clearTimeout(broadcastPreviewTimer);
        broadcastPreviewTimer = setTimeout(refreshBroadcastPreview, 300);
    },
    { deep: true },
);

const requestBroadcast = () => {
    if (
        !broadcastCommand.value.trim() ||
        broadcasting.value ||
        broadcastPreview.value.count === 0
    )
        return;

    confirmingBroadcast.value = true;
};

const broadcastToAgents = async () => {
    const command = broadcastCommand.value.trim();
    if (!command || broadcasting.value || broadcastPreview.value.count === 0)
        return;

    broadcasting.value = true;

    try {
        let finalCommand = command;
        let isEncrypted = false;

        if (isEncryptionEnabled) {
            finalCommand = await encrypt(command);
            isEncrypted = true;
        }

        const response = await axios.post("/api/c2/commands/broadcast", {
            command: finalCommand,
            is_encrypted: isEncrypted,
            ...broadcastFilterPayload(),
        });

        if (response.data.success) {
            const skipped = response.data.skipped?.stale || 0;
            let message = t("broadcast.queued", {
                count: response.data.count,
            });
            if (skipped > 0) {
                message += ` ${t("broadcast.skipped", { count: skipped })}`;
            }
            showToast(message);
            broadcastCommand.value = "";
            broadcastTemplateId.value = null;
            confirmingBroadcast.value = false;
            loadRecentActivity();
            refreshBroadcastPreview();

            if (response.data.broadcast_id) {
                lastBroadcast.value = {
                    broadcast_id: response.data.broadcast_id,
                };
                await refreshBroadcastSummary();
            }
        }
    } catch (error) {
        showToast(
            error.response?.data?.message ||
                t("broadcast.failed") ||
                "Failed to broadcast command",
            "error",
        );
    } finally {
        broadcasting.value = false;
    }
};

// Delivery state of the last broadcast this session sent, with the option to
// retract whatever no agent has picked up yet.
const refreshBroadcastSummary = async () => {
    const broadcastId = lastBroadcast.value?.broadcast_id;
    if (!broadcastId) return;

    try {
        const response = await axios.get(
            `/api/c2/commands/broadcasts/${broadcastId}`,
        );
        if (response.data.success) {
            lastBroadcast.value = response.data;
        }
    } catch (error) {
        console.error("Error loading broadcast summary:", error);
    }
};

const cancelLastBroadcast = async () => {
    const broadcastId = lastBroadcast.value?.broadcast_id;
    if (!broadcastId || cancellingBroadcast.value) return;

    cancellingBroadcast.value = true;

    try {
        const response = await axios.post(
            `/api/c2/commands/broadcasts/${broadcastId}/cancel`,
        );
        if (response.data.success) {
            showToast(
                t("broadcast.cancel_result", {
                    count: response.data.cancelled,
                }),
            );
            await refreshBroadcastSummary();
            loadRecentActivity();
        }
    } catch (error) {
        showToast(
            error.response?.data?.message ||
                t("broadcast.cancel_failed") ||
                "Failed to cancel pending commands",
            "error",
        );
    } finally {
        cancellingBroadcast.value = false;
    }
};

// Real-time data
const { data: realtimeData, refresh } = useRealtime("/api/c2/agents", {
    interval: 5000, // 5 seconds
    onUpdate: (data) => {
        // Update agents list
        agents.value = data.agents || [];

        // Update selected agent if it exists
        if (selectedAgent.value) {
            const updated = agents.value.find(
                (a) => a.uuid === selectedAgent.value.uuid,
            );
            if (updated) {
                selectedAgent.value = updated;
            }
        }
    },
});

const agents = ref([...props.agents]);

// Computed
const filteredAgents = computed(() => {
    if (!searchQuery.value) return agents.value;

    const query = searchQuery.value.toLowerCase();
    return agents.value.filter(
        (agent) =>
            agent.hostname?.toLowerCase().includes(query) ||
            agent.ip?.toLowerCase().includes(query) ||
            agent.platform?.toLowerCase().includes(query) ||
            agent.uuid?.toLowerCase().includes(query),
    );
});

const activeAgents = computed(
    () => agents.value.filter((a) => a.status === "active").length,
);

const offlineAgents = computed(
    () => agents.value.filter((a) => a.status === "offline").length,
);

const lostAgents = computed(
    () => agents.value.filter((a) => a.status === "lost").length,
);

const recentActivity = ref([]);

// Methods
const selectAgent = (agent) => {
    commandPoller.cancel(); // stop any poll from the previous agent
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
            for (const cmd of recentCommands.reverse()) {
                if (cmd.status === "executed" && cmd.output) {
                    // Check if this command is already in terminal output
                    const alreadyDisplayed = terminalOutput.value.some(
                        (output) => output.commandId === cmd.id,
                    );

                    if (!alreadyDisplayed) {
                        let displayedOutput = cmd.output;
                        let displayedCommand = cmd.command;
                        if (cmd.is_encrypted) {
                            try {
                                displayedCommand = await decrypt(cmd.command);
                            } catch {
                                displayedCommand = "[encrypted command]";
                            }
                            try {
                                displayedOutput = await decrypt(cmd.output);
                            } catch (e) {
                                displayedOutput = `Decryption Error: ${e.message}`;
                            }
                        }

                        terminalOutput.value.push({
                            type: "command",
                            content: displayedCommand,
                            timestamp: new Date(cmd.created_at),
                            commandId: cmd.id,
                        });
                        terminalOutput.value.push({
                            type:
                                displayedOutput.toLowerCase().includes("error")
                                    ? "error"
                                    : "result",
                            content: displayedOutput,
                            timestamp: new Date(cmd.updated_at),
                            commandId: cmd.id,
                        });
                    }
                }
            }
        }
    } catch (error) {
        console.error("Error loading commands:", error);
    }
};

const executeCommand = async () => {
    if (!commandInput.value.trim() || !selectedAgent.value || executing.value)
        return;

    const command = commandInput.value.trim();
    executing.value = true;

    // Add to terminal output
    terminalOutput.value.push({
        type: "command",
        content: command,
        timestamp: new Date(),
    });

    try {
        let finalCommand = command;
        let isEncrypted = false;

        if (isEncryptionEnabled) {
            finalCommand = await encrypt(command);
            isEncrypted = true;
        }

        const response = await axios.post("/api/c2/commands/execute", {
            agent_uuid: selectedAgent.value.uuid,
            command: finalCommand,
            is_encrypted: isEncrypted,
        });

        if (response.data.success) {
            const commandId = response.data.command_id;

            terminalOutput.value.push({
                type: "info",
                content: t("commands.queued_success"),
                timestamp: new Date(),
            });

            // Clear input
            commandInput.value = "";

            // Poll for command result
            pollCommandResult(commandId, selectedAgent.value.uuid);
        }
    } catch (error) {
        terminalOutput.value.push({
            type: "error",
            content:
                error.response?.data?.message || t("commands.execution_failed"),
            timestamp: new Date(),
        });
    } finally {
        executing.value = false;
    }
};

const triggerFileUpload = () => {
    fileInput.value?.click();
};

const handleFileUpload = async (event) => {
    const file = event.target.files[0];
    if (!file || !selectedAgent.value) return;

    uploading.value = true;
    const formData = new FormData();
    formData.append("file", file);
    formData.append("agent_uuid", selectedAgent.value.uuid);

    terminalOutput.value.push({
        type: "info",
        content: `Uploading ${file.name} (${(file.size / 1024).toFixed(2)} KB)...`,
        timestamp: new Date(),
    });

    try {
        const response = await axios.post("/api/c2/files/upload", formData, {
            headers: {
                "Content-Type": "multipart/form-data",
            },
        });

        if (response.data.success) {
            showToast(t("commands.file_upload_success") || "File uploaded successfully. Agent will download it shortly.");
            terminalOutput.value.push({
                type: "info",
                content: `Command queued: DOWNLOAD_FILE ${response.data.file.uuid} ${file.name}`,
                timestamp: new Date(),
            });
        }
    } catch (error) {
        terminalOutput.value.push({
            type: "error",
            content: error.response?.data?.message || "File upload failed",
            timestamp: new Date(),
        });
    } finally {
        uploading.value = false;
        if (event.target) event.target.value = "";
    }
};

const requestFileDownload = () => {
    const path = prompt("Enter path of the file to download from agent:");
    if (path) {
        commandInput.value = `UPLOAD_FILE ${path}`;
        executeCommand();
    }
};

// Poll for command execution result — uses useCommandPoller (exponential backoff, no 429s)
const pollCommandResult = (commandId, agentUuid) => {
    commandPoller.poll(commandId, {
        decrypt: isEncryptionEnabled ? decrypt : null,
        onComplete: (cmd) => {
            const output = cmd.output || "Command executed successfully (no output)";

            terminalOutput.value.push({
                type: cmd.status === "executed" ? "result" : "error",
                content: output,
                timestamp: new Date(),
                commandId: cmd.id,
            });

            // Auto-download: if this was an UPLOAD_FILE command, open the file link
            if (cmd.status === "executed" && cmd.command?.startsWith("UPLOAD_FILE ")) {
                const match = output.match(/\(([a-f0-9-]{36})\)/);
                if (match?.[1]) {
                    setTimeout(() => window.open(`/api/c2/files/download/${match[1]}`, "_blank"), 500);
                }
            }

            loadAgentCommands(agentUuid);
        },
        onError: (msg) => {
            terminalOutput.value.push({
                type: "error",
                content: msg,
                timestamp: new Date(),
            });
        },
    });
};

const handleKeyPress = (event) => {
    if (event.key === "Enter" && !event.shiftKey) {
        event.preventDefault();
        executeCommand();
    }
};

const formatTime = (timestamp) => {
    if (!timestamp) return t("common.never");
    const date = new Date(timestamp);
    const now = new Date();
    const diff = Math.floor((now - date) / 1000);

    if (diff < 60) return t("common.just_now");
    if (diff < 3600)
        return t("common.minutes_ago", { count: Math.floor(diff / 60) });
    if (diff < 86400)
        return t("common.hours_ago", { count: Math.floor(diff / 3600) });
    return t("common.days_ago", { count: Math.floor(diff / 86400) });
};

const confirmDeleteAgent = async (agent) => {
    if (confirm(t("agents.delete_confirm", { hostname: agent.hostname }))) {
        try {
            const response = await axios.delete(`/api/c2/agents/${agent.uuid}`);
            if (response.data.success) {
                showToast(t("agents.delete_success") || "Agent deleted successfully");
                // Refresh agents list
                refresh();
                if (selectedAgent.value?.uuid === agent.uuid) {
                    selectedAgent.value = null;
                }
            }
        } catch (error) {
            showToast(t("agents.delete_error") || "Failed to delete agent", "error");
        }
    }
};

const getStatusClass = (status) => {
    const classes = {
        active: "status-active",
        offline: "status-offline",
        lost: "status-lost",
    };
    return classes[status] || "status-offline";
};

// Auto-select first agent if none selected
watch(
    () => agents.value,
    (newAgents) => {
        if (!selectedAgent.value && newAgents.length > 0) {
            selectAgent(newAgents[0]);
        }
    },
    { immediate: true },
);

// Load recent activity — decrypt encrypted command text so the panel shows readable commands
const loadRecentActivity = async () => {
    try {
        const response = await axios.get("/api/c2/commands/recent");
        if (response.data.success) {
            const commands = response.data.commands.slice(0, 10);
            if (isEncryptionEnabled) {
                for (const cmd of commands) {
                    if (cmd.is_encrypted) {
                        try {
                            cmd.command = await decrypt(cmd.command);
                        } catch {
                            cmd.command = "[encrypted]";
                        }
                    }
                }
            }
            recentActivity.value = commands;
        }
    } catch (error) {
        console.error("Error loading activity:", error);
    }
};

onMounted(() => {
    loadRecentActivity();
    refreshBroadcastPreview();
    loadBroadcastAssets();
    setInterval(loadRecentActivity, 10000); // Update every 10 seconds
});
</script>

<template>
    <Head :title="t('dashboard.title')" />

    <div class="min-h-screen bg-gray-50">
        <!-- Top Header -->
        <header
            class="bg-white border-b border-gray-200 h-16 flex items-center px-6 sticky top-0 z-50"
        >
            <div class="flex items-center gap-3 flex-1">
                <div
                    class="w-10 h-10 bg-gradient-to-br from-purple-600 to-purple-800 rounded-lg flex items-center justify-center"
                >
                    <svg
                        class="w-6 h-6 text-white"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"
                        ></path>
                    </svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-gray-900">
                        {{ t("dashboard.title") }}
                    </h1>
                    <p class="text-xs text-gray-500">
                        {{ t("dashboard.subtitle") }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <span class="live-indicator">
                    <span class="live-dot"></span>
                    LIVE
                </span>
                <LanguageSwitcher />

                <Link
                    href="/logout"
                    method="post"
                    as="button"
                    class="pro-btn pro-btn-secondary pro-btn-sm flex items-center gap-2 group hover:text-red-600 hover:border-red-200 transition-colors"
                >
                    <svg
                        class="w-4 h-4 text-gray-400 group-hover:text-red-500"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"
                        ></path>
                    </svg>
                    {{ t("nav.logout") }}
                </Link>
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
                        placeholder="Search agents..."
                        class="agent-search"
                    />

                    <div class="agent-stats">
                        <div class="agent-stat">
                            <div class="agent-stat-value text-green-600">
                                {{ activeAgents }}
                            </div>
                            <div class="agent-stat-label">
                                {{ t("agents.active") }}
                            </div>
                        </div>
                        <div class="agent-stat">
                            <div class="agent-stat-value text-gray-600">
                                {{ offlineAgents }}
                            </div>
                            <div class="agent-stat-label">
                                {{ t("agents.offline") }}
                            </div>
                        </div>
                        <div class="agent-stat">
                            <div class="agent-stat-value text-yellow-600">
                                {{ lostAgents }}
                            </div>
                            <div class="agent-stat-label">
                                {{ t("agents.lost") }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="agent-list-scroll">
                    <div v-if="filteredAgents.length === 0" class="empty-state">
                        <svg
                            class="empty-state-icon"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                            ></path>
                        </svg>
                        <div class="empty-state-title">
                            {{ t("agents.no_agents") }}
                        </div>
                        <div class="empty-state-description">
                            {{ t("agents.no_agents_desc") }}
                        </div>
                    </div>

                    <div
                        v-for="agent in filteredAgents"
                        :key="agent.uuid"
                        class="agent-item"
                        :class="{
                            selected: selectedAgent?.uuid === agent.uuid,
                        }"
                        @click="selectAgent(agent)"
                    >
                        <div class="agent-item-header">
                            <span class="agent-hostname">{{
                                agent.hostname
                            }}</span>
                            <div class="flex items-center gap-2">
                                <span
                                    class="status-indicator"
                                    :class="getStatusClass(agent.status)"
                                >
                                    {{ t(`status.${agent.status}`) }}
                                </span>
                                <button
                                    @click.stop="confirmDeleteAgent(agent)"
                                    class="delete-agent-btn"
                                    :title="t('common.delete')"
                                >
                                    <svg
                                        class="w-3.5 h-3.5"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                        ></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div class="agent-item-details">
                            <div class="agent-detail-row">
                                <svg
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"
                                    ></path>
                                </svg>
                                {{ agent.ip }}
                            </div>
                            <div class="agent-detail-row">
                                <svg
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                    ></path>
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
                    <svg
                        class="empty-state-icon"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                        ></path>
                    </svg>
                    <div class="empty-state-title">
                        {{ t("agents.select_agent") || "Select an agent" }}
                    </div>
                    <div class="empty-state-description">
                        {{
                            t("agents.select_agent_desc") ||
                            "Choose an agent from the list to view details and execute commands"
                        }}
                    </div>
                </div>

                <template v-else>
                    <!-- Agent Info & Tabs -->
                    <div class="agent-info-grid">
                        <div class="info-item">
                            <div class="info-label">
                                {{ t("agents.hostname") }}
                            </div>
                            <div class="info-value">
                                {{ selectedAgent.hostname }}
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">
                                {{ t("agents.ip_address") }}
                            </div>
                            <div class="info-value">{{ selectedAgent.ip_address || selectedAgent.ip || 'N/A' }}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">
                                {{ t("agents.status") }}
                            </div>
                            <div class="info-value">
                                <span
                                    class="status-indicator"
                                    :class="
                                        getStatusClass(selectedAgent.status)
                                    "
                                >
                                    {{ t(`status.${selectedAgent.status}`) }}
                                </span>
                            </div>
                        </div>
                        <div class="info-item flex items-end justify-end">
                            <span class="text-xs text-gray-400 font-mono">
                                {{
                                    selectedAgent.distro
                                        ? `${selectedAgent.distro} · ${selectedAgent.platform}`
                                        : selectedAgent.platform
                                }}
                            </span>
                        </div>
                    </div>

                    <!-- Terminal -->
                    <div class="flex-grow flex flex-col overflow-hidden">
                        <div class="terminal-container" ref="terminalScroll">
                            <div class="terminal-output">
                                <div
                                    v-if="terminalOutput.length === 0"
                                    style="color: #64748b"
                                >
                                    {{
                                        t("commands.terminal_ready") ||
                                        "Terminal ready. Enter a command below."
                                    }}
                                </div>
                                <div
                                    v-for="(output, index) in terminalOutput"
                                    :key="index"
                                >
                                    <div v-if="output.type === 'command'">
                                        <span class="terminal-prompt">$</span>
                                        <span class="terminal-command">{{
                                            output.content
                                        }}</span>
                                    </div>
                                    <div
                                        v-else-if="output.type === 'result'"
                                        class="terminal-result"
                                    >
                                        {{ output.content }}
                                    </div>
                                    <div
                                        v-else-if="output.type === 'info'"
                                        class="terminal-result"
                                        style="color: #60a5fa"
                                    >
                                        {{ output.content }}
                                    </div>
                                    <div
                                        v-else-if="output.type === 'error'"
                                        class="terminal-result terminal-error"
                                    >
                                        {{ output.content }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Command Input -->
                        <div class="terminal-input-container">
                            <div class="terminal-input-wrapper">
                                <span class="terminal-prompt" style="color: #10b981"
                                    >$</span
                                >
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
                                    <svg
                                        v-if="executing"
                                        class="w-4 h-4 pro-spinner"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    ></svg>
                                    <span v-else>{{
                                        t("commands.execute_btn")
                                    }}</span>
                                </button>
                            </div>
                            <div class="flex items-center gap-2 mt-3">
                                <input
                                    type="file"
                                    ref="fileInput"
                                    class="hidden"
                                    @change="handleFileUpload"
                                />
                                <button
                                    @click="triggerFileUpload"
                                    class="pro-btn pro-btn-secondary pro-btn-sm flex items-center gap-2"
                                    :disabled="uploading || !selectedAgent"
                                    title="Upload file to agent"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                                    </svg>
                                    {{ t('commands.upload_to_agent') || 'Upload' }}
                                </button>
                                <button
                                    @click="requestFileDownload"
                                    class="pro-btn pro-btn-secondary pro-btn-sm flex items-center gap-2"
                                    :disabled="executing || !selectedAgent"
                                    title="Download file from agent"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"></path>
                                    </svg>
                                    {{ t('commands.download_from_agent') || 'Download' }}
                                </button>
                            </div>
                        </div>
                    </div>

                </template>
            </div>

            <!-- Right Panel - Metrics -->
            <div class="metrics-panel">
                <div class="metrics-header">
                    <h3 class="metrics-title">
                        {{
                            t("dashboard.system_overview") || "System Overview"
                        }}
                    </h3>
                </div>

                <div class="metrics-scroll">
                    <!-- Broadcast -->
                    <div class="metric-card">
                        <div
                            class="metric-label"
                            style="margin-bottom: 0.75rem"
                        >
                            {{ t("broadcast.title") || "Broadcast Command" }}
                        </div>
                        <textarea
                            v-model="broadcastCommand"
                            @input="broadcastTemplateId = null"
                            rows="2"
                            :placeholder="
                                t('broadcast.placeholder') ||
                                'Command to run on matching agents...'
                            "
                            class="w-full text-xs font-mono border border-gray-300 rounded px-2 py-1.5 focus:outline-none focus:border-purple-500 resize-none"
                            :disabled="broadcasting"
                        ></textarea>
                        <div class="grid grid-cols-3 gap-2 mt-2">
                            <input
                                v-model="broadcastFilters.platform"
                                list="broadcast-platforms"
                                type="text"
                                :placeholder="t('broadcast.platform') || 'Platform'"
                                class="w-full text-xs border border-gray-300 rounded px-2 py-1 focus:outline-none focus:border-purple-500"
                            />
                            <input
                                v-model="broadcastFilters.distro"
                                list="broadcast-distros"
                                type="text"
                                :placeholder="t('broadcast.distro') || 'Distro'"
                                class="w-full text-xs border border-gray-300 rounded px-2 py-1 focus:outline-none focus:border-purple-500"
                            />
                            <input
                                v-model="broadcastFilters.architecture"
                                list="broadcast-architectures"
                                type="text"
                                :placeholder="t('broadcast.architecture') || 'Arch'"
                                class="w-full text-xs border border-gray-300 rounded px-2 py-1 focus:outline-none focus:border-purple-500"
                            />
                        </div>
                        <div class="grid grid-cols-2 gap-2 mt-2">
                            <input
                                v-model="broadcastFilters.distro_family"
                                list="broadcast-families"
                                type="text"
                                :placeholder="
                                    t('broadcast.distro_family') || 'Family'
                                "
                                class="w-full text-xs border border-gray-300 rounded px-2 py-1 focus:outline-none focus:border-purple-500"
                            />
                            <input
                                v-model="broadcastFilters.package_manager"
                                list="broadcast-package-managers"
                                type="text"
                                :placeholder="
                                    t('broadcast.package_manager') || 'Pkg mgr'
                                "
                                class="w-full text-xs border border-gray-300 rounded px-2 py-1 focus:outline-none focus:border-purple-500"
                            />
                        </div>
                        <div class="grid grid-cols-2 gap-2 mt-2">
                            <input
                                v-model="broadcastFilters.distro_version"
                                list="broadcast-versions"
                                type="text"
                                :placeholder="t('broadcast.version') || 'Version'"
                                class="w-full text-xs border border-gray-300 rounded px-2 py-1 focus:outline-none focus:border-purple-500"
                            />
                            <input
                                v-model="broadcastFilters.kernel_version"
                                list="broadcast-kernels"
                                type="text"
                                :placeholder="t('broadcast.kernel') || 'Kernel'"
                                class="w-full text-xs border border-gray-300 rounded px-2 py-1 focus:outline-none focus:border-purple-500"
                            />
                        </div>
                        <div class="grid grid-cols-2 gap-2 mt-2">
                            <input
                                v-model="broadcastFilters.init_system"
                                list="broadcast-init-systems"
                                type="text"
                                :placeholder="t('broadcast.init') || 'Init'"
                                class="w-full text-xs border border-gray-300 rounded px-2 py-1 focus:outline-none focus:border-purple-500"
                            />
                            <input
                                v-model="broadcastFilters.container"
                                list="broadcast-containers"
                                type="text"
                                :placeholder="
                                    t('broadcast.container') || 'Container'
                                "
                                class="w-full text-xs border border-gray-300 rounded px-2 py-1 focus:outline-none focus:border-purple-500"
                            />
                        </div>
                        <div class="grid grid-cols-2 gap-2 mt-2">
                            <input
                                v-model="broadcastFilters.hostname"
                                type="text"
                                :placeholder="
                                    t('broadcast.hostname') || 'Host glob (web-*)'
                                "
                                class="w-full text-xs border border-gray-300 rounded px-2 py-1 focus:outline-none focus:border-purple-500"
                            />
                            <input
                                v-model="broadcastFilters.tags"
                                type="text"
                                :placeholder="
                                    t('broadcast.tags') || 'Tags (web, prod)'
                                "
                                class="w-full text-xs border border-gray-300 rounded px-2 py-1 focus:outline-none focus:border-purple-500"
                            />
                        </div>
                        <div class="grid grid-cols-2 gap-2 mt-2">
                            <select
                                v-model="broadcastTemplateId"
                                @change="applyBroadcastTemplate"
                                class="w-full text-xs border border-gray-300 rounded px-2 py-1 focus:outline-none focus:border-purple-500"
                            >
                                <option :value="null">
                                    {{ t("broadcast.no_template") || "No template" }}
                                </option>
                                <option
                                    v-for="template in broadcastTemplates"
                                    :key="template.id"
                                    :value="template.id"
                                >
                                    {{ template.name }}
                                </option>
                            </select>
                            <input
                                v-model="broadcastStagger"
                                type="number"
                                min="0"
                                max="3600"
                                :placeholder="
                                    t('broadcast.stagger') || 'Stagger (s)'
                                "
                                class="w-full text-xs border border-gray-300 rounded px-2 py-1 focus:outline-none focus:border-purple-500"
                            />
                        </div>
                        <div class="flex gap-2 mt-2">
                            <select
                                v-model="broadcastGroup"
                                @change="applyBroadcastGroup"
                                class="w-full text-xs border border-gray-300 rounded px-2 py-1 focus:outline-none focus:border-purple-500"
                            >
                                <option value="">
                                    {{ t("broadcast.no_group") || "No saved group" }}
                                </option>
                                <option
                                    v-for="group in broadcastGroups"
                                    :key="group.id"
                                    :value="group.name"
                                >
                                    {{ group.name }}
                                </option>
                            </select>
                            <button
                                class="pro-btn pro-btn-secondary pro-btn-sm whitespace-nowrap"
                                :disabled="savingGroup"
                                @click="saveBroadcastGroup"
                            >
                                {{
                                    savingGroup
                                        ? t("broadcast.saving") || "Saving..."
                                        : t("broadcast.save_group") ||
                                          "Save filters"
                                }}
                            </button>
                        </div>
                        <datalist id="broadcast-platforms">
                            <option
                                v-for="value in broadcastOptions.platform"
                                :key="value"
                                :value="value"
                            />
                        </datalist>
                        <datalist id="broadcast-distros">
                            <option
                                v-for="value in broadcastOptions.distro"
                                :key="value"
                                :value="value"
                            />
                        </datalist>
                        <datalist id="broadcast-architectures">
                            <option
                                v-for="value in broadcastOptions.architecture"
                                :key="value"
                                :value="value"
                            />
                        </datalist>
                        <datalist id="broadcast-families">
                            <option
                                v-for="value in broadcastOptions.distro_family"
                                :key="value"
                                :value="value"
                            />
                        </datalist>
                        <datalist id="broadcast-package-managers">
                            <option
                                v-for="value in broadcastOptions.package_manager"
                                :key="value"
                                :value="value"
                            />
                        </datalist>
                        <datalist id="broadcast-versions">
                            <option
                                v-for="value in broadcastOptions.distro_version"
                                :key="value"
                                :value="value"
                            />
                        </datalist>
                        <datalist id="broadcast-kernels">
                            <option
                                v-for="value in broadcastOptions.kernel_version"
                                :key="value"
                                :value="value"
                            />
                        </datalist>
                        <datalist id="broadcast-init-systems">
                            <option
                                v-for="value in broadcastOptions.init_system"
                                :key="value"
                                :value="value"
                            />
                        </datalist>
                        <datalist id="broadcast-containers">
                            <option
                                v-for="value in broadcastOptions.container"
                                :key="value"
                                :value="value"
                            />
                        </datalist>
                        <div class="flex items-center justify-between mt-2">
                            <span class="text-xs text-gray-500">
                                <template v-if="previewingBroadcast">
                                    {{
                                        t("broadcast.checking") ||
                                        "Checking targets..."
                                    }}
                                </template>
                                <template v-else>
                                    {{ broadcastPreview.count }} /
                                    {{ agents.length }}
                                    {{
                                        t("broadcast.targets") ||
                                        "agents targeted"
                                    }}
                                    <span
                                        v-if="broadcastSkipped > 0"
                                        class="text-yellow-600"
                                    >
                                        ·
                                        {{
                                            t("broadcast.skipped", {
                                                count: broadcastSkipped,
                                            })
                                        }}
                                    </span>
                                </template>
                            </span>
                            <button
                                class="pro-btn pro-btn-primary pro-btn-sm"
                                :disabled="
                                    !broadcastCommand.trim() ||
                                    broadcastPreview.count === 0 ||
                                    broadcasting ||
                                    previewingBroadcast
                                "
                                @click="requestBroadcast"
                            >
                                {{
                                    broadcasting
                                        ? t("broadcast.sending") || "Sending..."
                                        : t("broadcast.send") || "Send to all"
                                }}
                            </button>
                        </div>
                        <div
                            v-if="confirmingBroadcast"
                            class="mt-2 rounded border border-yellow-300 bg-yellow-50 p-2"
                        >
                            <p class="text-xs text-yellow-800">
                                {{
                                    t("broadcast.confirm", {
                                        count: broadcastPreview.count,
                                    })
                                }}
                                <span v-if="broadcastSkipped > 0">
                                    {{
                                        t("broadcast.skipped", {
                                            count: broadcastSkipped,
                                        })
                                    }}
                                </span>
                            </p>
                            <div class="flex gap-2 mt-2">
                                <button
                                    class="pro-btn pro-btn-primary pro-btn-sm"
                                    :disabled="broadcasting"
                                    @click="broadcastToAgents"
                                >
                                    {{
                                        broadcasting
                                            ? t("broadcast.sending") ||
                                              "Sending..."
                                            : t("broadcast.confirm_send") ||
                                              "Confirm send"
                                    }}
                                </button>
                                <button
                                    class="pro-btn pro-btn-secondary pro-btn-sm"
                                    :disabled="broadcasting"
                                    @click="confirmingBroadcast = false"
                                >
                                    {{ t("broadcast.cancel") || "Cancel" }}
                                </button>
                            </div>
                        </div>
                        <div
                            v-if="lastBroadcast"
                            class="mt-2 border-t border-gray-200 pt-2 text-xs text-gray-600"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span>
                                    <strong>
                                        {{
                                            t("broadcast.last_broadcast") ||
                                            "Last broadcast"
                                        }}
                                    </strong>
                                    · {{ lastBroadcast.total }}
                                    {{ t("broadcast.agents") || "agents" }}
                                    · {{ lastBroadcast.executed }}
                                    {{
                                        t("broadcast.executed") ||
                                        "executed"
                                    }}
                                    <template v-if="lastBroadcast.sent">
                                        · {{ lastBroadcast.sent }}
                                        {{ t("broadcast.sent") || "sent" }}
                                    </template>
                                    <template v-if="lastBroadcast.pending">
                                        · {{ lastBroadcast.pending }}
                                        {{
                                            t("broadcast.pending") ||
                                            "pending"
                                        }}
                                    </template>
                                    <template v-if="lastBroadcast.failed">
                                        · {{ lastBroadcast.failed }}
                                        {{
                                            t("broadcast.failed_count") ||
                                            "failed"
                                        }}
                                    </template>
                                    <template v-if="lastBroadcast.expired">
                                        · {{ lastBroadcast.expired }}
                                        {{
                                            t("broadcast.expired") ||
                                            "expired"
                                        }}
                                    </template>
                                    <template v-if="lastBroadcast.cancelled">
                                        · {{ lastBroadcast.cancelled }}
                                        {{
                                            t("broadcast.cancelled") ||
                                            "cancelled"
                                        }}
                                    </template>
                                </span>
                                <button
                                    v-if="lastBroadcast.pending > 0"
                                    class="pro-btn pro-btn-secondary pro-btn-sm"
                                    :disabled="cancellingBroadcast"
                                    @click="cancelLastBroadcast"
                                >
                                    {{
                                        cancellingBroadcast
                                            ? t("broadcast.cancelling") ||
                                              "Cancelling..."
                                            : t("broadcast.cancel_pending") ||
                                              "Cancel pending"
                                    }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Total Agents -->
                    <div class="metric-card">
                        <div class="metric-card-header">
                            <div class="metric-icon success">
                                <svg
                                    class="w-5 h-5"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                                    ></path>
                                </svg>
                            </div>
                            <div class="flex-1">
                                <div class="metric-label">
                                    {{ t("agents.total_agents") }}
                                </div>
                                <div class="metric-value">
                                    {{ agents.length }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="metric-card">
                        <div
                            class="metric-label"
                            style="margin-bottom: 0.75rem"
                        >
                            {{ t("dashboard.recent_activity") }}
                        </div>
                        <div class="activity-feed">
                            <div
                                v-if="recentActivity.length === 0"
                                class="text-sm text-gray-500 text-center py-4"
                            >
                                {{ t("dashboard.no_recent_commands") }}
                            </div>
                            <div
                                v-for="activity in recentActivity.slice(0, 5)"
                                :key="activity.id"
                                class="activity-item"
                                :class="{
                                    success: activity.status === 'executed',
                                    error: activity.status === 'failed',
                                }"
                            >
                                <div class="activity-time">
                                    {{ formatTime(activity.created_at) }}
                                </div>
                                <div class="activity-message">
                                    <strong>{{
                                        activity.agent?.hostname || "Unknown"
                                    }}</strong
                                    >: {{ activity.command }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

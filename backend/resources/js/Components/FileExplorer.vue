<script setup>
import { ref, watch, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';

const { t } = useI18n();

const props = defineProps({
    agent: {
        type: Object,
        required: true
    },
    isEncryptionEnabled: {
        type: Boolean,
        default: false
    },
    encrypt: {
        type: Function,
        required: true
    },
    decrypt: {
        type: Function,
        required: true
    }
});

const currentPath = ref('');
const items = ref([]);
const loading = ref(false);
const error = ref(null);
const lastCommandId = ref(null);

const breadcrumbs = ref([]);

watch(currentPath, (newPath) => {
    if (!newPath) {
        breadcrumbs.value = [];
        return;
    }
    const separator = newPath.includes('\\') ? '\\' : '/';
    const parts = newPath.split(separator).filter(p => p !== '');
    
    let pathAcc = '';
    breadcrumbs.value = parts.map((part, index) => {
        if (index === 0 && newPath.startsWith(separator)) {
            pathAcc = separator + part;
        } else if (index === 0 && newPath.includes(':')) {
             pathAcc = part;
        } else {
            pathAcc += (pathAcc.endsWith(separator) ? '' : separator) + part;
        }
        return { name: part, path: pathAcc };
    });
    
    // Add root if needed
    if (newPath.startsWith('/') && breadcrumbs.value.length > 0 && breadcrumbs.value[0].path !== '/') {
        // Handled by filter above, but let's be careful
    }
}, { immediate: true });

const fetchFiles = async (path = '') => {
    if (!props.agent) return;
    
    loading.value = true;
    error.value = null;
    
    try {
        const targetPath = path || currentPath.value || '.';
        const command = `FS_LIST ${targetPath}`;
        let finalCommand = command;
        let isEncrypted = false;

        if (props.isEncryptionEnabled) {
            finalCommand = await props.encrypt(command);
            isEncrypted = true;
        }

        const response = await axios.post("/api/c2/commands/execute", {
            agent_uuid: props.agent.uuid,
            command: finalCommand,
            is_encrypted: isEncrypted,
        });

        if (response.data.success) {
            lastCommandId.value = response.data.command_id;
            pollForListResult(response.data.command_id);
        }
    } catch (err) {
        error.value = err.message;
        loading.value = false;
    }
};

const refresh = () => fetchFiles(currentPath.value);

const pollForListResult = (commandId, attempts = 0) => {
    if (attempts > 30) {
        error.value = "Timeout waiting for agent response. Is the agent running?";
        loading.value = false;
        return;
    }

    setTimeout(async () => {
        try {
            const response = await axios.get(`/api/c2/commands/${commandId}`);
            if (response.data.success && response.data.command) {
                const cmd = response.data.command;
                if (cmd.status === 'executed') {
                    let output = cmd.output;
                    if (cmd.is_encrypted) {
                        try {
                            const decrypted = await props.decrypt(output);
                            if (decrypted.startsWith('[Decryption Error')) {
                                throw new Error(decrypted);
                            }
                            output = decrypted;
                        } catch (decryptErr) {
                            error.value = "E2E Decryption failed: Ensure keys match.";
                            loading.value = false;
                            return;
                        }
                    }
                    
                    try {
                        const data = JSON.parse(output);
                        currentPath.value = data.path;
                        items.value = data.items.sort((a, b) => {
                            if (a.is_dir === b.is_dir) return a.name.localeCompare(b.name);
                            return a.is_dir ? -1 : 1;
                        });
                        loading.value = false;
                    } catch (e) {
                        error.value = "Failed to parse agent response: " + e.message;
                        loading.value = false;
                    }
                } else if (cmd.status === 'failed') {
                    error.value = cmd.output || "Command execution failed on agent";
                    loading.value = false;
                } else {
                    // Still pending or received, continue polling with exponential backoff or static 2s
                    pollForListResult(commandId, attempts + 1);
                }
            }
        } catch (err) {
            if (err.response && err.response.status === 429) {
                // Rate limited, wait longer
                setTimeout(() => pollForListResult(commandId, attempts + 1), 3000);
            } else {
                pollForListResult(commandId, attempts + 1);
            }
        }
    }, 2000); // Poll every 2 seconds instead of 1
};

const navigateTo = (item) => {
    if (item.is_dir) {
        const separator = currentPath.value.includes('\\') ? '\\' : '/';
        const newPath = currentPath.value.endsWith(separator) 
            ? currentPath.value + item.name 
            : currentPath.value + separator + item.name;
        fetchFiles(newPath);
    }
};

const goBack = () => {
    const separator = currentPath.value.includes('\\') ? '\\' : '/';
    // Handle Windows drive root
    if (currentPath.value.endsWith(':\\') || currentPath.value.endsWith(':')) return;
    
    const parts = currentPath.value.split(separator).filter(p => p !== '');
    if (parts.length > 1) {
        parts.pop();
        let newPath = parts.join(separator);
        if (currentPath.value.startsWith(separator) && !newPath.startsWith(separator)) {
            newPath = separator + newPath;
        }
        fetchFiles(newPath);
    } else if (parts.length === 1 && currentPath.value.startsWith(separator)) {
        fetchFiles(separator);
    }
};

const formatSize = (bytes) => {
    if (bytes === 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
};

const formatDate = (timestamp) => {
    return new Date(timestamp * 1000).toLocaleString();
};

const deleteItem = async (item) => {
    if (!confirm(`Are you sure you want to delete ${item.name}?`)) return;
    
    const fullPath = getFullPath(item.name);
    await executeFsAction(`FS_DELETE ${fullPath}`);
};

const downloadItem = (item) => {
    if (item.is_dir) return;
    const fullPath = getFullPath(item.name);
    // Request agent to upload file to server
    executeFsAction(`UPLOAD_FILE ${fullPath}`);
};

const getFullPath = (name) => {
    const separator = currentPath.value.includes('\\') ? '\\' : '/';
    return currentPath.value.endsWith(separator) 
        ? currentPath.value + name 
        : currentPath.value + separator + name;
};

const executeFsAction = async (command) => {
    try {
        let finalCommand = command;
        let isEncrypted = false;
        if (props.isEncryptionEnabled) {
            finalCommand = await props.encrypt(command);
            isEncrypted = true;
        }
        await axios.post("/api/c2/commands/execute", {
            agent_uuid: props.agent.uuid,
            command: finalCommand,
            is_encrypted: isEncrypted,
        });
        
        // Show a message suggesting manual refresh or do it once after a longer delay
        // The user specifically asked for manual refresh to avoid rate limits
        // but we can give feedback that the command was sent.
        loading.value = true;
        setTimeout(() => {
            loading.value = false;
            // We don't auto-fetch to respect the "manual refresh" request
        }, 1500);
    } catch (err) {
        alert("Action failed: " + err.message);
    }
};

watch(() => props.agent, (newAgent) => {
    if (newAgent) fetchFiles();
}, { immediate: true });

</script>

<template>
    <div class="file-explorer h-full flex flex-column bg-white rounded-lg overflow-hidden border border-gray-200">
        <!-- Explorer Header -->
        <div class="p-3 border-bottom bg-white flex flex-column gap-2">
            <div class="flex items-center gap-2">
                <button @click="goBack" class="btn btn-xs btn-outline-secondary" :disabled="loading" title="Go Back">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                </button>
                
                <!-- Breadcrumbs -->
                <nav class="flex-grow flex items-center overflow-hidden text-sm bg-gray-50 rounded px-2 py-1 border border-gray-100">
                    <span 
                        @click="fetchFiles('/')" 
                        class="cursor-pointer hover:text-primary text-gray-400 flex items-center"
                        title="Root"
                    >
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
                    </span>
                    <template v-for="(bc, index) in breadcrumbs" :key="bc.path">
                        <span class="mx-1 text-gray-300">/</span>
                        <span 
                            @click="fetchFiles(bc.path)" 
                            class="cursor-pointer hover:text-primary whitespace-nowrap overflow-hidden text-ellipsis max-w-[150px]"
                            :class="{'font-bold text-primary': index === breadcrumbs.length - 1}"
                        >
                            {{ bc.name }}
                        </span>
                    </template>
                </nav>

                <button @click="refresh" class="btn btn-xs btn-primary flex items-center gap-1" :disabled="loading">
                    <svg :class="{'animate-spin': loading}" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    <span>{{ loading ? t('common.loading') : t('common.refresh') }}</span>
                </button>
            </div>
            
            <div class="flex items-center gap-2">
                <input 
                    v-model="currentPath" 
                    @keyup.enter="fetchFiles(currentPath)"
                    class="form-control form-control-xs bg-gray-50 border-gray-200" 
                    placeholder="Enter path manually..."
                    :disabled="loading"
                />
            </div>
        </div>

        <!-- Explorer Content -->
        <div class="flex-grow overflow-auto p-0">
            <table class="table table-hover table-sm mb-0">
                <thead class="bg-light sticky-top">
                    <tr>
                        <th class="px-3 py-2 border-0">Name</th>
                        <th class="px-3 py-2 border-0 text-right">Size</th>
                        <th class="px-3 py-2 border-0 text-right">Modified</th>
                        <th class="px-3 py-2 border-0 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="loading && items.length === 0">
                        <td colspan="4" class="text-center py-5 text-gray-400">Loading files...</td>
                    </tr>
                    <tr v-else-if="error" class="bg-red-50">
                        <td colspan="4" class="text-center py-5 text-red-500">{{ error }}</td>
                    </tr>
                    <tr v-else-if="items.length === 0" class="text-center py-5 text-gray-400">
                        <td colspan="4" class="py-5">No files found</td>
                    </tr>
                    <tr v-for="item in items" :key="item.name" class="group cursor-pointer hover:bg-gray-50 align-middle">
                        <td @click="navigateTo(item)" class="px-3 py-2 flex items-center gap-2">
                            <span v-if="item.is_dir" class="text-yellow-500">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M10 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z"/></svg>
                            </span>
                            <span v-else class="text-blue-400">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg>
                            </span>
                            <span class="text-sm font-medium">{{ item.name }}</span>
                        </td>
                        <td class="px-3 py-2 text-right text-xs text-gray-500">{{ item.is_dir ? '--' : formatSize(item.size) }}</td>
                        <td class="px-3 py-2 text-right text-xs text-gray-500">{{ formatDate(item.modified) }}</td>
                        <td class="px-3 py-2 text-right opacity-0 group-hover:opacity-100 transition-opacity">
                            <div class="flex justify-end gap-1">
                                <button v-if="!item.is_dir" @click="downloadItem(item)" class="p-1 hover:text-blue-600 rounded" title="Download">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                </button>
                                <button @click="deleteItem(item)" class="p-1 hover:text-red-600 rounded" title="Delete">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

<style scoped>
.file-explorer {
    height: 100%;
}
.table thead th {
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #6b7280;
}
</style>

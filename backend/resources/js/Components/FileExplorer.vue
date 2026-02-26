<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import { useCommandPoller } from '../composables/useCommandPoller';
import { useToast } from '../composables/useToast';

const { t } = useI18n();
const toast = useToast();

const props = defineProps({
    agent: { type: Object, required: true },
    isEncryptionEnabled: { type: Boolean, default: false },
    encrypt: { type: Function, required: true },
    decrypt: { type: Function, required: true },
});

// ---------------------------------------------------------------------------
// State
// ---------------------------------------------------------------------------
const currentPath  = ref('');
const items        = ref([]);
const loading      = ref(false);
const error        = ref(null);
// Tracks which path we last submitted a command for, so duplicate calls are ignored
const inflightPath = ref(null);

// Path cache: Map<absolutePath, items[]> — shows cached listing instantly
const pathCache = new Map();

// Sort
const sortKey = ref('name');   // 'name' | 'size' | 'modified'
const sortAsc = ref(true);

// Context menu
const ctxMenu = ref({ visible: false, x: 0, y: 0, item: null });

// Rename
const renaming       = ref(null);   // the item object being renamed
const renameValue    = ref('');
const renameInputEl  = ref(null);

// New folder
const creatingFolder    = ref(false);
const newFolderName     = ref('');
const newFolderInputEl  = ref(null);

// File preview modal
const preview = ref({ visible: false, title: '', content: '', loading: false, error: null });

// Three independent pollers so they never cancel each other
const navPoller     = useCommandPoller();   // directory listing
const actionPoller  = useCommandPoller();   // delete / rename / mkdir / download
const previewPoller = useCommandPoller();   // file content preview

// ---------------------------------------------------------------------------
// Computed
// ---------------------------------------------------------------------------
const sep = computed(() => currentPath.value.includes('\\') ? '\\' : '/');

const isWindows = computed(() =>
    props.agent?.platform?.toLowerCase().includes('windows')
);

const breadcrumbs = computed(() => {
    if (!currentPath.value) return [];
    const s = sep.value;
    const parts = currentPath.value.split(/[/\\]/).filter(Boolean);
    let acc = currentPath.value.startsWith('/') ? '/' : '';
    return parts.map((part) => {
        if (acc && !acc.endsWith(s)) acc += s;
        acc += part;
        return { name: part, path: acc };
    });
});

const sortedItems = computed(() => {
    return [...items.value].sort((a, b) => {
        // Directories always first
        if (a.is_dir !== b.is_dir) return a.is_dir ? -1 : 1;
        let va = a[sortKey.value] ?? '';
        let vb = b[sortKey.value] ?? '';
        if (typeof va === 'string') va = va.toLowerCase();
        if (typeof vb === 'string') vb = vb.toLowerCase();
        const cmp = va < vb ? -1 : va > vb ? 1 : 0;
        return sortAsc.value ? cmp : -cmp;
    });
});

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------
const getFullPath = (name) => {
    const s = sep.value;
    return currentPath.value.endsWith(s)
        ? currentPath.value + name
        : currentPath.value + s + name;
};

const sortIndicator = (key) => {
    if (sortKey.value !== key) return '';
    return sortAsc.value ? ' ↑' : ' ↓';
};

const formatSize = (bytes) => {
    if (!bytes) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
};

const formatDate = (ts) =>
    ts ? new Date(ts * 1000).toLocaleString([], { dateStyle: 'short', timeStyle: 'short' }) : '—';

const encryptIfNeeded = async (cmd) => {
    if (!props.isEncryptionEnabled) return { command: cmd, is_encrypted: false };
    return { command: await props.encrypt(cmd), is_encrypted: true };
};

// ---------------------------------------------------------------------------
// Navigation
// ---------------------------------------------------------------------------
const fetchFiles = async (path = '') => {
    const targetPath = path || currentPath.value || '.';

    // Guard: skip if we already have a live request in flight for this exact path
    if (loading.value && inflightPath.value === targetPath) return;

    navPoller.cancel();
    inflightPath.value = targetPath;

    // Show cached listing immediately for a snappy feel, then refresh silently
    if (pathCache.has(targetPath)) {
        items.value = pathCache.get(targetPath);
        currentPath.value = targetPath;
    }

    loading.value = true;
    error.value = null;

    try {
        const { command, is_encrypted } = await encryptIfNeeded(`FS_LIST ${targetPath}`);
        const res = await axios.post('/api/c2/commands/execute', {
            agent_uuid: props.agent.uuid,
            command,
            is_encrypted,
        });
        if (!res.data.success) throw new Error(res.data.message || 'Failed to queue command');

        navPoller.poll(res.data.command_id, {
            decrypt: props.isEncryptionEnabled ? props.decrypt : null,
            onComplete: (cmd) => {
                inflightPath.value = null;
                if (cmd.status === 'failed') {
                    error.value = cmd.output || 'Command failed on agent';
                    loading.value = false;
                    return;
                }
                try {
                    const data = JSON.parse(cmd.output);
                    currentPath.value = data.path;
                    items.value = data.items;
                    pathCache.set(data.path, data.items);
                    error.value = null;
                } catch {
                    error.value = 'Failed to parse agent response';
                } finally {
                    loading.value = false;
                }
            },
            onError: (msg) => {
                inflightPath.value = null;
                error.value = msg;
                loading.value = false;
            },
        });
    } catch (err) {
        inflightPath.value = null;
        error.value = err.message;
        loading.value = false;
    }
};

const refresh = () => {
    pathCache.delete(currentPath.value);
    fetchFiles(currentPath.value);
};

const navigateTo = (item) => {
    if (!item.is_dir) return;
    fetchFiles(getFullPath(item.name));
};

const goBack = () => {
    const s = sep.value;
    // Windows drive root (C:\) or Unix root (/)
    if (/^[A-Z]:\\?$/i.test(currentPath.value) || currentPath.value === '/') return;
    const parts = currentPath.value.replace(/[/\\]+$/, '').split(/[/\\]/).filter(Boolean);
    if (parts.length <= 1) {
        fetchFiles(currentPath.value.startsWith('/') ? '/' : parts[0] + s);
        return;
    }
    parts.pop();
    const newPath = (currentPath.value.startsWith('/') ? '/' : '') + parts.join(s);
    fetchFiles(newPath || s);
};

const handlePathEnter = () => fetchFiles(currentPath.value);

// ---------------------------------------------------------------------------
// Sort
// ---------------------------------------------------------------------------
const setSort = (key) => {
    if (sortKey.value === key) {
        sortAsc.value = !sortAsc.value;
    } else {
        sortKey.value = key;
        sortAsc.value = true;
    }
};

// ---------------------------------------------------------------------------
// Context menu
// ---------------------------------------------------------------------------
const showCtxMenu = (e, item) => {
    e.preventDefault();
    // Adjust if menu would go off-screen (rough check)
    const menuW = 160, menuH = 200;
    const x = e.clientX + menuW > window.innerWidth  ? e.clientX - menuW : e.clientX;
    const y = e.clientY + menuH > window.innerHeight ? e.clientY - menuH : e.clientY;
    ctxMenu.value = { visible: true, x, y, item };
};

const hideCtxMenu = () => { ctxMenu.value.visible = false; };

const onDocClick = (e) => {
    if (!e.target.closest?.('.ctx-menu')) hideCtxMenu();
};
onMounted(() => document.addEventListener('mousedown', onDocClick));
onUnmounted(() => document.removeEventListener('mousedown', onDocClick));

// ---------------------------------------------------------------------------
// Actions — all go through executeAction() which uses actionPoller
// ---------------------------------------------------------------------------
const executeAction = async (fsCommand, successMsg, refreshAfter = false) => {
    actionPoller.cancel();
    loading.value = true;
    try {
        const { command, is_encrypted } = await encryptIfNeeded(fsCommand);
        const res = await axios.post('/api/c2/commands/execute', {
            agent_uuid: props.agent.uuid,
            command,
            is_encrypted,
        });
        if (!res.data.success) throw new Error(res.data.message);

        actionPoller.poll(res.data.command_id, {
            decrypt: props.isEncryptionEnabled ? props.decrypt : null,
            onComplete: (cmd) => {
                loading.value = false;
                if (cmd.status === 'executed') {
                    toast.success(successMsg);
                    if (refreshAfter) fetchFiles(currentPath.value);
                } else {
                    toast.error(cmd.output || t('explorer.action_failed'));
                }
            },
            onError: (msg) => { loading.value = false; toast.error(msg); },
        });
    } catch (err) {
        loading.value = false;
        toast.error(err.message);
    }
};

const copyPath = (item) => {
    const path = item ? getFullPath(item.name) : currentPath.value;
    navigator.clipboard.writeText(path);
    toast.success(t('explorer.path_copied'));
    hideCtxMenu();
};

const copyCurrentPath = () => {
    navigator.clipboard.writeText(currentPath.value);
    toast.success(t('explorer.path_copied'));
};

// --- Rename ---
const startRename = (item) => {
    hideCtxMenu();
    renaming.value = item;
    renameValue.value = item.name;
    nextTick(() => renameInputEl.value?.focus());
};

const confirmRename = async () => {
    if (!renaming.value) return;
    const newName = renameValue.value.trim();
    const oldItem = renaming.value;
    renaming.value = null;
    if (!newName || newName === oldItem.name) return;
    const src = getFullPath(oldItem.name);
    const dst = getFullPath(newName);
    await executeAction(`FS_MOVE ${src} ${dst}`, t('explorer.rename_success'), true);
};

const cancelRename = () => { renaming.value = null; };

// --- New Folder ---
const startNewFolder = () => {
    hideCtxMenu();
    creatingFolder.value = true;
    newFolderName.value = '';
    nextTick(() => newFolderInputEl.value?.focus());
};

const confirmNewFolder = async () => {
    const name = newFolderName.value.trim();
    creatingFolder.value = false;
    if (!name) return;
    await executeAction(`FS_MKDIR ${getFullPath(name)}`, t('explorer.folder_created'), true);
};

// --- Delete ---
const deleteItem = async (item) => {
    hideCtxMenu();
    if (!confirm(t('explorer.delete_confirm', { name: item.name }))) return;
    await executeAction(`FS_DELETE ${getFullPath(item.name)}`, t('explorer.delete_success'), true);
};

// --- Download (agent → server → browser) ---
const downloadItem = async (item) => {
    hideCtxMenu();
    if (item.is_dir) return;
    actionPoller.cancel();
    loading.value = true;
    try {
        const { command, is_encrypted } = await encryptIfNeeded(`UPLOAD_FILE ${getFullPath(item.name)}`);
        const res = await axios.post('/api/c2/commands/execute', {
            agent_uuid: props.agent.uuid,
            command,
            is_encrypted,
        });
        if (!res.data.success) throw new Error(res.data.message);

        actionPoller.poll(res.data.command_id, {
            decrypt: props.isEncryptionEnabled ? props.decrypt : null,
            onComplete: (cmd) => {
                loading.value = false;
                if (cmd.status === 'executed') {
                    const match = cmd.output?.match(/\(([a-f0-9-]{36})\)/);
                    if (match?.[1]) window.open(`/api/c2/files/download/${match[1]}`, '_blank');
                    toast.success(t('explorer.download_ready'));
                } else {
                    toast.error(cmd.output || t('explorer.action_failed'));
                }
            },
            onError: (msg) => { loading.value = false; toast.error(msg); },
        });
    } catch (err) {
        loading.value = false;
        toast.error(err.message);
    }
};

// ---------------------------------------------------------------------------
// File Preview (NEW FEATURE)
// Opens a modal with the file content using cat/type on the agent
// ---------------------------------------------------------------------------
const MAX_PREVIEW_BYTES = 512 * 1024; // 512 KB

const previewFile = async (item) => {
    hideCtxMenu();
    if (item.is_dir) return;

    if (item.size > MAX_PREVIEW_BYTES) {
        toast.error(t('explorer.preview_too_large'));
        return;
    }

    preview.value = { visible: true, title: item.name, content: '', loading: true, error: null };
    previewPoller.cancel();

    const path = getFullPath(item.name);
    // Use platform-aware read command
    const readCmd = isWindows.value ? `type "${path}"` : `cat "${path}"`;

    try {
        const { command, is_encrypted } = await encryptIfNeeded(readCmd);
        const res = await axios.post('/api/c2/commands/execute', {
            agent_uuid: props.agent.uuid,
            command,
            is_encrypted,
        });
        if (!res.data.success) throw new Error(res.data.message);

        previewPoller.poll(res.data.command_id, {
            decrypt: props.isEncryptionEnabled ? props.decrypt : null,
            onComplete: (cmd) => {
                preview.value.loading = false;
                if (cmd.status === 'executed') {
                    preview.value.content = cmd.output;
                } else {
                    preview.value.error = cmd.output || t('explorer.preview_error');
                }
            },
            onError: (msg) => {
                preview.value.loading = false;
                preview.value.error = msg;
            },
        });
    } catch (err) {
        preview.value.loading = false;
        preview.value.error = err.message;
    }
};

const closePreview = () => {
    previewPoller.cancel();
    preview.value.visible = false;
};

// Close preview on Escape key
const onKeyDown = (e) => {
    if (e.key === 'Escape') {
        if (preview.value.visible) { closePreview(); return; }
        if (renaming.value) { cancelRename(); return; }
        if (creatingFolder.value) { creatingFolder.value = false; }
    }
};
onMounted(() => document.addEventListener('keydown', onKeyDown));
onUnmounted(() => document.removeEventListener('keydown', onKeyDown));

// ---------------------------------------------------------------------------
// Watch agent changes — reset state when switching agents
// ---------------------------------------------------------------------------
watch(() => props.agent, (agent) => {
    if (!agent) return;
    navPoller.cancel();
    actionPoller.cancel();
    previewPoller.cancel();
    pathCache.clear();
    inflightPath.value = null;
    currentPath.value = '';
    items.value = [];
    error.value = null;
    preview.value.visible = false;
    renaming.value = null;
    creatingFolder.value = false;
    fetchFiles();
}, { immediate: true });
</script>

<template>
    <div class="explorer-root" @contextmenu.prevent>

        <!-- ── Toolbar ─────────────────────────────────────────────────── -->
        <div class="explorer-toolbar">
            <button class="explorer-btn" :disabled="loading" @click="goBack" :title="t('common.back')">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </button>

            <!-- Breadcrumbs -->
            <nav class="explorer-breadcrumbs" @click.stop>
                <span class="bc-home" @click="fetchFiles('/')" :title="t('explorer.root')">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/>
                    </svg>
                </span>
                <template v-for="(bc, i) in breadcrumbs" :key="bc.path">
                    <span class="bc-sep">/</span>
                    <span class="bc-item" :class="{ active: i === breadcrumbs.length - 1 }" @click="fetchFiles(bc.path)">
                        {{ bc.name }}
                    </span>
                </template>
            </nav>

            <button class="explorer-btn ml-1" :disabled="loading" @click="refresh" :title="t('common.refresh')">
                <svg :class="{ 'animate-spin': loading }" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
            </button>

            <button class="explorer-btn-primary" :disabled="loading" @click="startNewFolder" :title="t('explorer.new_folder')">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m-9 1V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                </svg>
                <span class="hidden sm:inline">{{ t('explorer.new_folder') }}</span>
            </button>
        </div>

        <!-- Path input bar -->
        <div class="explorer-path-bar">
            <input
                v-model="currentPath"
                @keyup.enter="handlePathEnter"
                class="explorer-path-input"
                :placeholder="t('explorer.path_placeholder')"
                :disabled="loading"
                spellcheck="false"
            />
            <button class="explorer-copy-path" @click="copyCurrentPath" :title="t('explorer.copy_path_btn')">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                </svg>
            </button>
        </div>

        <!-- ── File table ──────────────────────────────────────────────── -->
        <div class="explorer-table-wrap">
            <!-- Loading overlay (shown when refreshing a cached directory) -->
            <div v-if="loading && items.length > 0" class="explorer-overlay">
                <svg class="w-5 h-5 animate-spin text-purple-500" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                </svg>
            </div>

            <table class="explorer-table">
                <thead>
                    <tr>
                        <th class="th-name" @click="setSort('name')">
                            {{ t('explorer.col_name') }}<span class="sort-arrow">{{ sortIndicator('name') }}</span>
                        </th>
                        <th class="th-size" @click="setSort('size')">
                            {{ t('explorer.col_size') }}<span class="sort-arrow">{{ sortIndicator('size') }}</span>
                        </th>
                        <th class="th-date" @click="setSort('modified')">
                            {{ t('explorer.col_modified') }}<span class="sort-arrow">{{ sortIndicator('modified') }}</span>
                        </th>
                        <th class="th-actions">{{ t('explorer.col_actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- New folder input row -->
                    <tr v-if="creatingFolder" class="new-folder-row">
                        <td colspan="4">
                            <div class="flex items-center gap-2 px-3 py-1">
                                <svg class="w-5 h-5 text-yellow-400 shrink-0" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M10 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z"/>
                                </svg>
                                <input
                                    ref="newFolderInputEl"
                                    v-model="newFolderName"
                                    @keyup.enter="confirmNewFolder"
                                    @keyup.escape="creatingFolder = false"
                                    @blur="confirmNewFolder"
                                    class="inline-edit-input"
                                    :placeholder="t('explorer.folder_name_placeholder')"
                                />
                            </div>
                        </td>
                    </tr>

                    <!-- States -->
                    <tr v-if="loading && items.length === 0">
                        <td colspan="4" class="state-cell">
                            <div class="flex flex-col items-center gap-2 text-gray-400">
                                <svg class="w-6 h-6 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                                </svg>
                                <span class="text-xs">{{ t('explorer.waiting_agent') }}</span>
                            </div>
                        </td>
                    </tr>
                    <tr v-else-if="error">
                        <td colspan="4" class="state-cell">
                            <div class="text-red-500 text-sm text-center px-4">
                                <svg class="w-5 h-5 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                {{ error }}
                            </div>
                        </td>
                    </tr>
                    <tr v-else-if="!loading && sortedItems.length === 0">
                        <td colspan="4" class="state-cell text-gray-400 text-sm">{{ t('explorer.empty_dir') }}</td>
                    </tr>

                    <!-- File rows -->
                    <tr
                        v-for="item in sortedItems"
                        :key="item.name"
                        class="file-row"
                        :class="{ 'is-dir': item.is_dir }"
                        @dblclick="item.is_dir ? navigateTo(item) : previewFile(item)"
                        @contextmenu.prevent.stop="showCtxMenu($event, item)"
                    >
                        <!-- Name -->
                        <td class="td-name" @click="item.is_dir && navigateTo(item)">
                            <!-- Folder icon -->
                            <svg v-if="item.is_dir" class="file-icon dir-icon" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M10 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z"/>
                            </svg>
                            <!-- File icon -->
                            <svg v-else class="file-icon" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/>
                            </svg>

                            <!-- Name or rename input -->
                            <span v-if="renaming?.name !== item.name" class="file-name">{{ item.name }}</span>
                            <input
                                v-else
                                ref="renameInputEl"
                                v-model="renameValue"
                                @keyup.enter="confirmRename"
                                @keyup.escape="cancelRename"
                                @blur="confirmRename"
                                class="inline-edit-input"
                                @click.stop
                            />
                        </td>

                        <!-- Size -->
                        <td class="td-size">{{ item.is_dir ? '—' : formatSize(item.size) }}</td>

                        <!-- Modified -->
                        <td class="td-date">{{ formatDate(item.modified) }}</td>

                        <!-- Actions -->
                        <td class="td-actions">
                            <div class="row-actions">
                                <button v-if="!item.is_dir" @click.stop="previewFile(item)" class="action-btn" :title="t('explorer.preview')">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </button>
                                <button v-if="!item.is_dir" @click.stop="downloadItem(item)" class="action-btn" :title="t('explorer.download')">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                    </svg>
                                </button>
                                <button @click.stop="startRename(item)" class="action-btn" :title="t('explorer.rename')">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </button>
                                <button @click.stop="deleteItem(item)" class="action-btn action-btn-danger" :title="t('explorer.delete')">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- ── Context menu ────────────────────────────────────────────── -->
        <Teleport to="body">
            <div
                v-if="ctxMenu.visible"
                class="ctx-menu"
                :style="{ top: ctxMenu.y + 'px', left: ctxMenu.x + 'px' }"
                @mousedown.stop
            >
                <button v-if="ctxMenu.item?.is_dir" class="ctx-item" @click="navigateTo(ctxMenu.item); hideCtxMenu()">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M10 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z"/></svg>
                    {{ t('explorer.ctx_open') }}
                </button>
                <button v-if="!ctxMenu.item?.is_dir" class="ctx-item" @click="previewFile(ctxMenu.item)">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    {{ t('explorer.preview') }}
                </button>
                <button v-if="!ctxMenu.item?.is_dir" class="ctx-item" @click="downloadItem(ctxMenu.item)">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    {{ t('explorer.download') }}
                </button>
                <div class="ctx-divider"/>
                <button class="ctx-item" @click="copyPath(ctxMenu.item)">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                    </svg>
                    {{ t('explorer.copy_path') }}
                </button>
                <button class="ctx-item" @click="startRename(ctxMenu.item)">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    {{ t('explorer.rename') }}
                </button>
                <button class="ctx-item" @click="startNewFolder">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m-9 1V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                    </svg>
                    {{ t('explorer.new_folder') }}
                </button>
                <div class="ctx-divider"/>
                <button class="ctx-item ctx-item-danger" @click="deleteItem(ctxMenu.item)">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    {{ t('explorer.delete') }}
                </button>
            </div>
        </Teleport>

        <!-- ── File Preview Modal (NEW FEATURE) ───────────────────────── -->
        <Teleport to="body">
            <div v-if="preview.visible" class="preview-backdrop" @mousedown.self="closePreview">
                <div class="preview-modal">
                    <!-- Header -->
                    <div class="preview-header">
                        <div class="flex items-center gap-2 min-w-0">
                            <svg class="w-4 h-4 text-blue-400 shrink-0" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/>
                            </svg>
                            <span class="preview-title">{{ preview.title }}</span>
                        </div>
                        <button class="preview-close" @click="closePreview">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Body -->
                    <div class="preview-body">
                        <div v-if="preview.loading" class="preview-state">
                            <svg class="w-6 h-6 animate-spin text-purple-400" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                            </svg>
                            <span class="text-sm text-gray-400 mt-2">{{ t('explorer.loading_preview') }}</span>
                        </div>
                        <div v-else-if="preview.error" class="preview-state text-red-400 text-sm">
                            {{ preview.error }}
                        </div>
                        <pre v-else class="preview-content">{{ preview.content }}</pre>
                    </div>

                    <!-- Footer -->
                    <div class="preview-footer">
                        <span class="text-xs text-gray-400">{{ t('explorer.preview_hint') }}</span>
                        <button class="explorer-btn-primary text-xs py-1 px-3" @click="closePreview">
                            {{ t('common.close') }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

    </div>
</template>

<style scoped>
/* ── Root ─────────────────────────────────────────────────────────────────── */
.explorer-root {
    display: flex;
    flex-direction: column;
    height: 100%;
    background: #fff;
    border-radius: 0.5rem;
    overflow: hidden;
    border: 1px solid #e5e7eb;
    font-size: 0.8125rem;
    position: relative;
}

/* ── Toolbar ──────────────────────────────────────────────────────────────── */
.explorer-toolbar {
    display: flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.5rem 0.75rem;
    border-bottom: 1px solid #f3f4f6;
    background: #fafafa;
    flex-shrink: 0;
}

.explorer-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0.3rem;
    border: 1px solid #e5e7eb;
    border-radius: 0.375rem;
    background: #fff;
    color: #6b7280;
    cursor: pointer;
    transition: background 0.1s, color 0.1s;
    flex-shrink: 0;
}
.explorer-btn:hover:not(:disabled) { background: #f3f4f6; color: #111827; }
.explorer-btn:disabled { opacity: 0.4; cursor: not-allowed; }

.explorer-btn-primary {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.3rem 0.6rem;
    border: none;
    border-radius: 0.375rem;
    background: #7c3aed;
    color: #fff;
    font-size: 0.75rem;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.1s;
    flex-shrink: 0;
}
.explorer-btn-primary:hover:not(:disabled) { background: #6d28d9; }
.explorer-btn-primary:disabled { opacity: 0.4; cursor: not-allowed; }

/* ── Breadcrumbs ──────────────────────────────────────────────────────────── */
.explorer-breadcrumbs {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 0;
    overflow: hidden;
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 0.375rem;
    padding: 0.25rem 0.5rem;
    min-width: 0;
}
.bc-home {
    color: #9ca3af;
    cursor: pointer;
    display: flex;
    align-items: center;
    flex-shrink: 0;
    transition: color 0.1s;
}
.bc-home:hover { color: #7c3aed; }
.bc-sep { color: #d1d5db; margin: 0 0.2rem; flex-shrink: 0; }
.bc-item {
    color: #6b7280;
    cursor: pointer;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 120px;
    transition: color 0.1s;
    font-size: 0.75rem;
}
.bc-item:hover { color: #7c3aed; }
.bc-item.active { color: #111827; font-weight: 600; }

/* ── Path bar ─────────────────────────────────────────────────────────────── */
.explorer-path-bar {
    display: flex;
    align-items: center;
    padding: 0.375rem 0.75rem;
    border-bottom: 1px solid #f3f4f6;
    gap: 0.375rem;
    background: #fff;
    flex-shrink: 0;
}
.explorer-path-input {
    flex: 1;
    padding: 0.25rem 0.5rem;
    border: 1px solid #e5e7eb;
    border-radius: 0.375rem;
    font-family: 'Courier New', monospace;
    font-size: 0.75rem;
    color: #374151;
    background: #f9fafb;
    outline: none;
    transition: border-color 0.15s;
}
.explorer-path-input:focus { border-color: #7c3aed; background: #fff; }
.explorer-copy-path {
    display: flex;
    align-items: center;
    padding: 0.3rem;
    border: 1px solid #e5e7eb;
    border-radius: 0.375rem;
    background: #fff;
    color: #9ca3af;
    cursor: pointer;
    transition: color 0.1s;
}
.explorer-copy-path:hover { color: #7c3aed; }

/* ── Table ────────────────────────────────────────────────────────────────── */
.explorer-table-wrap {
    flex: 1;
    overflow-y: auto;
    position: relative;
}
.explorer-overlay {
    position: absolute;
    inset: 0;
    background: rgba(255,255,255,0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 10;
}
.explorer-table {
    width: 100%;
    border-collapse: collapse;
}
.explorer-table thead {
    position: sticky;
    top: 0;
    background: #f9fafb;
    z-index: 5;
}
.explorer-table thead th {
    padding: 0.5rem 0.75rem;
    text-align: left;
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #9ca3af;
    border-bottom: 1px solid #e5e7eb;
    cursor: pointer;
    user-select: none;
    white-space: nowrap;
}
.explorer-table thead th:hover { color: #7c3aed; }
.th-size, .th-date, .th-actions { text-align: right; }
.th-actions { cursor: default; }
.th-actions:hover { color: #9ca3af; }
.sort-arrow { color: #7c3aed; margin-left: 0.25rem; }

.file-row { border-bottom: 1px solid #f9fafb; transition: background 0.1s; }
.file-row:hover { background: #f5f3ff; }
.file-row.is-dir .td-name { cursor: pointer; }

.td-name {
    padding: 0.5rem 0.75rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    min-width: 0;
}
.td-size, .td-date {
    padding: 0.5rem 0.75rem;
    text-align: right;
    color: #9ca3af;
    white-space: nowrap;
    vertical-align: middle;
}
.td-actions {
    padding: 0.375rem 0.75rem;
    text-align: right;
    vertical-align: middle;
}

.file-icon { width: 1.125rem; height: 1.125rem; flex-shrink: 0; color: #93c5fd; }
.dir-icon { color: #fbbf24; }
.file-name {
    font-size: 0.8125rem;
    color: #111827;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.row-actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.125rem;
    opacity: 0;
    transition: opacity 0.15s;
}
.file-row:hover .row-actions { opacity: 1; }

.action-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0.25rem;
    border-radius: 0.25rem;
    border: none;
    background: transparent;
    color: #6b7280;
    cursor: pointer;
    transition: background 0.1s, color 0.1s;
}
.action-btn:hover { background: #ede9fe; color: #7c3aed; }
.action-btn-danger:hover { background: #fee2e2; color: #ef4444; }

.state-cell { padding: 2.5rem; text-align: center; }

.new-folder-row { background: #faf5ff; border-bottom: 1px solid #ede9fe; }
.inline-edit-input {
    flex: 1;
    padding: 0.2rem 0.4rem;
    border: 1px solid #7c3aed;
    border-radius: 0.25rem;
    font-size: 0.8125rem;
    outline: none;
    background: #fff;
    color: #111827;
}

/* ── Context Menu ─────────────────────────────────────────────────────────── */
.ctx-menu {
    position: fixed;
    z-index: 9999;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 0.5rem;
    box-shadow: 0 10px 25px rgba(0,0,0,0.12);
    padding: 0.25rem;
    min-width: 160px;
}
.ctx-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    width: 100%;
    padding: 0.4rem 0.75rem;
    border: none;
    background: transparent;
    color: #374151;
    font-size: 0.8rem;
    text-align: left;
    cursor: pointer;
    border-radius: 0.375rem;
    transition: background 0.1s, color 0.1s;
}
.ctx-item:hover { background: #f5f3ff; color: #7c3aed; }
.ctx-item-danger { color: #ef4444; }
.ctx-item-danger:hover { background: #fee2e2; color: #dc2626; }
.ctx-divider { height: 1px; background: #f3f4f6; margin: 0.25rem 0; }

/* ── Preview Modal ────────────────────────────────────────────────────────── */
.preview-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9998;
    padding: 1rem;
}
.preview-modal {
    background: #1e1e2e;
    border-radius: 0.75rem;
    width: min(900px, 100%);
    max-height: 80vh;
    display: flex;
    flex-direction: column;
    box-shadow: 0 25px 50px rgba(0,0,0,0.4);
    overflow: hidden;
}
.preview-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.75rem 1rem;
    border-bottom: 1px solid #2d2d3f;
    background: #16162a;
    gap: 0.5rem;
}
.preview-title {
    font-family: 'Courier New', monospace;
    font-size: 0.8rem;
    color: #a5b4fc;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.preview-close {
    display: flex;
    align-items: center;
    padding: 0.25rem;
    border: none;
    background: transparent;
    color: #6b7280;
    cursor: pointer;
    border-radius: 0.25rem;
    flex-shrink: 0;
    transition: color 0.1s;
}
.preview-close:hover { color: #ef4444; }
.preview-body {
    flex: 1;
    overflow-y: auto;
    min-height: 0;
}
.preview-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 3rem;
}
.preview-content {
    margin: 0;
    padding: 1rem;
    font-family: 'Courier New', Courier, monospace;
    font-size: 0.8rem;
    line-height: 1.6;
    color: #d4d4d4;
    white-space: pre-wrap;
    word-break: break-word;
    tab-size: 4;
}
.preview-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.5rem 1rem;
    border-top: 1px solid #2d2d3f;
    background: #16162a;
}
</style>

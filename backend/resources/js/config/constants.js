/**
 * Application Constants
 * Centralized configuration for the C2 Platform
 */

export const APP_CONFIG = {
    // Application Info
    APP_NAME: 'C2 Command & Control',
    APP_VERSION: '1.0.0',
    
    // Timing
    REFRESH_INTERVAL: 10000, // 10 seconds
    HEARTBEAT_INTERVAL: 10000, // 10 seconds
    COMMAND_TIMEOUT: 30000, // 30 seconds
    TOAST_DURATION: 5000, // 5 seconds
    DEBOUNCE_DELAY: 300, // 300ms
    
    // Pagination
    ITEMS_PER_PAGE: 25,
    MAX_COMMAND_HISTORY: 100,
    
    // Agent Status
    AGENT_STATUS: {
        ACTIVE: 'active',
        OFFLINE: 'offline',
        LOST: 'lost',
    },
    
    // Command Status
    COMMAND_STATUS: {
        PENDING: 'pending',
        EXECUTED: 'executed',
        FAILED: 'failed',
    },
    
    // Thresholds
    AGENT_TIMEOUT_THRESHOLD: 30, // seconds
    AGENT_LOST_THRESHOLD: 300, // seconds (5 minutes)
    
    // API
    API_BASE_URL: '/api',
    API_VERSION: 'v1',
    
    // Local Storage Keys
    STORAGE_KEYS: {
        LANGUAGE: 'c2_language',
        THEME: 'c2_theme',
        USER_PREFERENCES: 'c2_user_preferences',
    },
    
    // Supported Languages
    SUPPORTED_LANGUAGES: ['en', 'es'],
    DEFAULT_LANGUAGE: 'en',
    
    // Theme
    THEMES: {
        LIGHT: 'light',
        DARK: 'dark',
    },
    DEFAULT_THEME: 'light',
};

export const ROUTES = {
    DASHBOARD: '/dashboard',
    AGENTS: '/dashboard/agents',
    COMMANDS: '/dashboard/commands',
    SETTINGS: '/dashboard/settings',
};

export const API_ENDPOINTS = {
    // Agents
    AGENTS: '/api/c2/agents',
    AGENT_REGISTER: '/api/c2/agents/register',
    AGENT_CREATE: '/api/c2/agents/create',
    AGENT_HEARTBEAT: (uuid) => `/api/c2/agents/${uuid}/heartbeat`,
    AGENT_COMMANDS: (uuid) => `/api/c2/agents/${uuid}/commands`,
    AGENT_DELETE: (uuid) => `/api/c2/agents/${uuid}`,
    
    // Commands
    COMMANDS: '/api/c2/commands',
    COMMANDS_RECENT: '/api/c2/commands/recent',
    COMMAND_EXECUTE: '/api/c2/commands/execute',
    COMMAND_RESULT: (agentUuid, commandId) => `/api/c2/agents/${agentUuid}/commands/${commandId}/result`,
};

export const KEYBOARD_SHORTCUTS = {
    CLOSE_MODAL: 'Escape',
    SUBMIT_FORM: 'Enter',
    REFRESH: 'F5',
    SEARCH: 'ctrl+k',
};

export default APP_CONFIG;

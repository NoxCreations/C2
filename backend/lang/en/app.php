<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Application Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used throughout the application.
    |
    */

    // Navigation
    'nav' => [
        'dashboard' => 'Dashboard',
        'agents' => 'Agents',
        'commands' => 'Commands',
        'settings' => 'Settings',
        'logout' => 'Logout',
    ],

    // Dashboard
    'dashboard' => [
        'title' => 'C2 Command & Control',
        'subtitle' => 'Professional Agent Management Platform',
        'active_agents' => 'Active Agents',
        'pending_commands' => 'Pending Commands',
        'system_status' => 'System Status',
        'uptime' => 'Uptime',
        'connected' => 'Connected',
        'queued' => 'Queued',
        'recent_activity' => 'Recent Command Activity',
        'no_recent_commands' => 'No recent commands',
        'refresh' => 'Refresh',
        'view_all_agents' => 'View All Agents',
    ],

    // Agents
    'agents' => [
        'title' => 'Agent Management',
        'subtitle' => 'Monitor and control connected agents',
        'create_agent' => 'Create Agent',
        'total_agents' => 'Total Agents',
        'active' => 'Active',
        'offline' => 'Offline',
        'lost' => 'Lost',
        'no_agents' => 'No agents found',
        'no_agents_desc' => 'Start an agent to see it here',
        'hostname' => 'Hostname',
        'ip_address' => 'IP Address',
        'platform' => 'Platform',
        'status' => 'Status',
        'last_seen' => 'Last Seen',
        'actions' => 'Actions',
        'delete_confirm' => 'Are you sure you want to delete agent ":hostname"?',
    ],

    // Commands
    'commands' => [
        'execute' => 'Execute Command',
        'execute_btn' => 'Execute',
        'executing' => 'Executing...',
        'target_agent' => 'Target Agent',
        'command' => 'Command',
        'command_placeholder' => 'Enter command (e.g., whoami, ipconfig, ls -la)',
        'press_enter' => 'Press Enter or click Execute to run',
        'success' => 'Success',
        'error' => 'Error',
        'queued_success' => 'Command queued successfully. The agent will execute it on next heartbeat.',
        'execution_failed' => 'Failed to execute command',
        'history' => 'Command History',
        'view_history' => 'History',
        'no_history' => 'No commands executed yet',
        'no_history_desc' => 'Execute a command to see it here',
        'executed_at' => 'Executed At',
        'executed_by' => 'By',
        'output' => 'Output',
        'user' => 'User',
        'agent' => 'Agent',
    ],

    // Create Agent Modal
    'create_agent' => [
        'title' => 'Create New Agent',
        'name_label' => 'Agent Name (Optional)',
        'name_placeholder' => 'e.g., My PC Agent',
        'name_help' => 'A friendly name for this agent',
        'notes_label' => 'Notes (Optional)',
        'notes_placeholder' => 'Any additional notes about this agent...',
        'creating' => 'Creating...',
        'create' => 'Create Agent',
        'success_title' => 'Agent Created Successfully!',
        'success_message' => 'Copy the UUID below and configure it in your PC agent.',
        'uuid_label' => 'Agent UUID',
        'copy' => 'Copy',
        'next_steps' => 'Next Steps:',
        'step_1' => 'Copy the UUID above',
        'step_2' => 'Configure it in your PC agent',
        'step_3' => 'Start the agent - it will appear as "active" once connected',
    ],

    // Common
    'common' => [
        'cancel' => 'Cancel',
        'close' => 'Close',
        'save' => 'Save',
        'delete' => 'Delete',
        'edit' => 'Edit',
        'loading' => 'Loading...',
        'never' => 'Never',
        'just_now' => 'Just now',
        'minutes_ago' => ':count minutes ago',
        'hours_ago' => ':count hours ago',
        'days_ago' => ':count days ago',
        'unknown' => 'Unknown',
        'system' => 'System',
        'copied' => 'Copied to clipboard!',
    ],

    // Status
    'status' => [
        'active' => 'Active',
        'offline' => 'Offline',
        'lost' => 'Lost',
        'pending' => 'Pending',
        'executed' => 'Executed',
        'failed' => 'Failed',
    ],

    // Messages
    'messages' => [
        'success' => 'Operation completed successfully',
        'error' => 'An error occurred',
        'not_found' => 'Resource not found',
        'unauthorized' => 'Unauthorized access',
        'validation_error' => 'Please check your input',
    ],
];

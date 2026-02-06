<?php

// Path: config/validation.php
// Validation rules for all the api endpoints

return [
    'auth' => [
        'login' => [
            'user' => 'required',
            'password' => 'required',
        ],
        'register' => [
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|email|unique:users',
            // Modificar especificacions de password
            'password' => 'required|confirmed|min:8',
            'password_confirmation' => 'required',
            'phone' => 'nullable|string|max:20',
        ],
        'reset_password' => [
            'email' => 'required|email|exists:users,email',
            // Modificar especificacions de password
            'password' => 'required|confirmed|min:8',
            'password_confirmation' => 'required',
        ],
        'send_reset_code' => [
            'email' => 'required|email|exists:users,email',
        ],
        'send_email_verification_code' => [
            'email' => 'required|email|exists:users,email',
        ],
        'verify_email' => [
            'email' => 'required|email|exists:users,email',
            'verification_code' => 'required|integer',
        ],
    ],
    'users' => [
        'store' => [
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            // Modificar especificacions de password
            'password' => 'required|string|min:8',
            'phone' => 'nullable|string',
        ],
        'update' => [
            'username' => 'required|string|max:255|unique:users,username,{id}',
            'email' => 'required|string|email|max:255|unique:users,email,{id}',
            // Modificar especificacions de password
            'password' => 'nullable|string|min:8',
            'phone' => 'nullable|string',
        ],
        'patch' => [
            'username' => 'nullable|string|max:255|unique:users,username,{id}',
            'email' => 'nullable|string|email|max:255|unique:users,email,{id}',
            // Modificar especificacions de password
            'password' => 'nullable|string|min:8',
            'phone' => 'nullable|string',
        ],
        'unBan' => [
            'reason' => 'nullable|string',
        ],
        'avatar' => [
            'avatar' => 'required|string',
        ],
    ],

    'errors' => [
        'store' => [
            'error_code' => 'required|string',
            'error_message' => 'required|string',
            'stack_trace' => 'required|string',
            'user_id' => 'nullable|exists:users,id',
            'session_id' => 'nullable|integer',
            'occurred_at' => 'required|date',
        ],
        'update' => [
            'error_code' => 'required|string',
            'error_message' => 'required|string',
            'stack_trace' => 'required|string',
            'user_id' => 'nullable|exists:users,id',
            'session_id' => 'nullable|integer',
            'occurred_at' => 'required|date',
        ],
    ],

    'posts' => [
        'store' => [
            'user_id' => 'required|exists:users,id',
            'title' => 'required|string|max:255',
            'content' => 'required|string',
        ],
        'update' => [
            'title' => 'nullable|string|max:255',
            'content' => 'nullable|string',
        ],
        'patch' => [
            'title' => 'nullable|string|max:255',
            'content' => 'nullable|string',
        ],
    ],
    'agents' => [
        'register' => [
            'uuid' => 'required|string|unique:agents,uuid',
            'hostname' => 'required|string|max:255',
            'ip_address' => 'required|ip',
            'mac_address' => 'required|string|max:17|regex:/^([0-9A-F]{2}[:-]){5}([0-9A-F]{2})$/',
            'architecture' => 'required|string|max:50',
            'kernel_version' => 'required|string|max:100',
            'country' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'agent_name' => 'required|string|max:255',
            'os' => 'required|string|max:100',
            'agent_version' => 'required|string|max:50',
            'status' => 'nullable|in:active,inactive,error',
            'notes' => 'nullable|string|max:1000',
        ],

        'checkin' => [
            'uuid' => 'required|string|exists:agents,uuid',
        ],

        'create' => [
            'name' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ],

        'update' => [
            'uuid' => 'nullable|string|unique:agents,uuid',
            'hostname' => 'nullable|string|max:255',
            'ip_address' => 'nullable|ip',
            'mac_address' => 'nullable|string|max:17|regex:/^([0-9A-F]{2}[:-]){5}([0-9A-F]{2})$/',
            'architecture' => 'nullable|string|max:50',
            'kernel_version' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'agent_name' => 'nullable|string|max:255',
            'os' => 'nullable|string|max:100',
            'agent_version' => 'nullable|string|max:50',
            'status' => 'nullable|in:active,inactive,error',
            'notes' => 'nullable|string|max:1000',
        ],
    ],
    'commands' => [
        'send' => [
            'uuid' => 'required|uuid|exists:agents,uuid',
            'command_text' => 'required|string|max:10000',
            'command_type' => 'nullable|string'
        ],
        'result' => [
            'id' => 'required|integer|exists:commands,id',
            'status' => 'required|string',
            'output' => 'nullable|string',
            'error_message' => 'nullable|string'
        ]
    ],
];

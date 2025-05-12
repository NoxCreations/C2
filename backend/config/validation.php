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
        'bulkUsers' => [
            'users' => 'required|array',
            'users.*.username' => 'required|string|unique:users,username',
            'users.*.phone' => 'nullable|string',
            'users.*.email' => 'required|email|unique:users,email',
            'users.*.status' => 'nullable|integer|in:0,1',
            'users.*.password' => 'required|string|min:6',
            'users.*.childs' => 'nullable|array',
            'users.*.childs.*.dni' => 'required|string|unique:childs,dni',
            'users.*.childs.*.first_name' => 'required|string',
            'users.*.childs.*.last_name' => 'required|string',
            'users.*.childs.*.birth_date' => 'required|date',
            'users.*.childs.*.group_id' => 'nullable|integer',
            'users.*.childs.*.profile_picture_url' => 'nullable|string',
            'users.*.childs.*.profile_extra_info' => 'nullable|string',
            'users.*.childs.*.gender' => 'nullable|string|in:male,female,other',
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
];

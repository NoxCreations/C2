<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $projects = [
            [
                'slug' => 'custom-c2-framework',
                'title' => 'Custom C2 Framework',
                'description' => 'Professional command and control platform for cybersecurity operations',
                'content' => '# Custom C2 Framework

A professional-grade command and control framework built with Laravel and Vue.js, featuring real-time agent monitoring, command execution, and comprehensive logging.

## Features
- Real-time agent status monitoring
- Cross-platform agent support (Windows, Linux, macOS)
- Secure command execution
- Comprehensive audit logging
- Professional cyber-themed UI

## Tech Stack
- Laravel 12
- Vue.js 3 with Inertia.js
- Tailwind CSS with custom cyberpunk theme
- WebSockets for real-time updates',
                'tags' => json_encode(['Laravel', 'Vue.js', 'Cybersecurity', 'C2', 'Real-time']),
                'thumbnail' => null,
                'is_published' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'slug' => 'agent-deployment-system',
                'title' => 'Agent Deployment System',
                'description' => 'Automated agent deployment and management across multiple platforms',
                'content' => '# Agent Deployment System

Cross-platform agent deployment with automatic updates and configuration management.

## Capabilities
- Automated deployment to Windows, Linux, and macOS
- Remote configuration updates
- Self-updating agents
- Encrypted communication channels

## Technologies
- Python for agent core
- Go for performance-critical components
- Ansible for deployment automation',
                'tags' => json_encode(['Python', 'Go', 'Automation', 'DevOps']),
                'thumbnail' => null,
                'is_published' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'slug' => 'real-time-monitoring',
                'title' => 'Real-time Monitoring Dashboard',
                'description' => 'Live monitoring and analytics for distributed systems',
                'content' => '# Real-time Monitoring Dashboard

WebSocket-based real-time monitoring with advanced analytics and visualization.

## Features
- Live agent status updates
- Command execution tracking
- Performance metrics visualization
- Alert system for critical events

## Stack
- WebSockets (Laravel Echo)
- Chart.js for data visualization
- Vue.js reactive components',
                'tags' => json_encode(['WebSockets', 'Vue.js', 'Charts', 'Analytics']),
                'thumbnail' => null,
                'is_published' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'slug' => 'secure-communication-protocol',
                'title' => 'Secure Communication Protocol',
                'description' => 'End-to-end encrypted communication for C2 operations',
                'content' => '# Secure Communication Protocol

Custom encryption protocol for secure C2 communications.

## Security Features
- AES-256 encryption
- RSA key exchange
- Certificate pinning
- Traffic obfuscation

## Implementation
- OpenSSL for cryptography
- Custom protocol design
- Zero-knowledge architecture',
                'tags' => json_encode(['Security', 'Encryption', 'Networking', 'Protocol']),
                'thumbnail' => null,
                'is_published' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'slug' => 'ctf-challenges-platform',
                'title' => 'CTF Challenges Platform',
                'description' => 'Capture The Flag challenges for cybersecurity training',
                'content' => '# CTF Challenges Platform

Platform for hosting and solving cybersecurity challenges.

## Features
- Multiple challenge categories
- Real-time scoring
- Team competitions
- Challenge validation system

## Categories
- Web exploitation
- Binary exploitation
- Cryptography
- Forensics
- Reverse engineering',
                'tags' => json_encode(['CTF', 'Cybersecurity', 'Training', 'Education']),
                'thumbnail' => null,
                'is_published' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('projects')->insert($projects);
        echo "✅ Created " . count($projects) . " portfolio projects\n";
    }
}

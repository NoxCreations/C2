# C2 Agent

Professional Python agent for the C2 Command & Control platform.

## Requirements

- Python 3.7+
- `requests` library

## Installation

```bash
pip install requests
```

## Usage

### Basic Usage

```bash
python c2_agent.py
```

This will connect to the default server at `http://127.0.0.1:8001`

### Custom Server

```bash
python c2_agent.py http://your-server:8001
```

## Features

- ✅ Automatic registration with C2 server
- ✅ Periodic heartbeat (every 10 seconds)
- ✅ Command execution
- ✅ Result submission
- ✅ Cross-platform support (Windows, Linux, macOS)
- ✅ System metadata collection

## How It Works

1. **Registration**: Agent registers with the C2 server, sending system information
2. **Heartbeat**: Every 10 seconds, agent checks in and retrieves pending commands
3. **Execution**: Commands are executed in a shell environment
4. **Reporting**: Results are sent back to the C2 server

## Security Notes

⚠️ **This is a demonstration tool for educational purposes**

- Commands are executed with the same privileges as the agent
- No authentication is required for agent operations
- Use only in controlled environments
- Do not expose the C2 server to the internet without proper security

## Example Output

```
============================================================
C2 Agent - Professional Command & Control
============================================================
[i] Server: http://127.0.0.1:8001
[i] Starting agent...

[✓] Agent registered successfully
[i] UUID: 550e8400-e29b-41d4-a716-446655440000
[i] Hostname: DESKTOP-PROD-01
[i] Platform: Windows 11

[i] Agent is now active. Press Ctrl+C to stop.
------------------------------------------------------------
[i] Received 1 pending command(s)
[>] Executing: whoami
[✓] Command executed
[✓] Result submitted for command 123

```

## Configuration

Edit the `SERVER_URL` in `c2_agent.py` to change the default server:

```python
SERVER_URL = "http://127.0.0.1:8001"
```

## Stopping the Agent

Press `Ctrl+C` to gracefully stop the agent.

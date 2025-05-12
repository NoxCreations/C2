# cmd-ctl


# Api endpoints:
## Auth: 
| Method | Endpoint      | Description              |
| ------ | ------------- | ------------------------ |
| POST   | `/api/login`  | Login admin/operator     |
| POST   | `/api/logout` | Logout user              |
| GET    | `/api/me`     | Get current user profile |

## 🤖 Agent Endpoints

| Method | Endpoint               | Description                                 |
| ------ | ---------------------- | ------------------------------------------- |
| POST   | `/api/agents/register` | Register a new agent                        |
| POST   | `/api/agents/checkin`  | Agent sends heartbeat and asks for commands |
| GET    | `/api/agents`          | Get list of all agents                      |
| GET    | `/api/agents/{uuid}`   | Get detailed agent info                     |
| PUT    | `/api/agents/{uuid}`   | Update agent notes or status                |
| DELETE | `/api/agents/{uuid}`   | Delete an agent                             |


## 🧠 Agent Metadata

| Method | Endpoint                      | Description                           |
| ------ | ----------------------------- | ------------------------------------- |
| GET    | `/api/agents/{uuid}/metadata` | Get agent metadata                    |
| POST   | `/api/agents/{uuid}/metadata` | Set/update agent metadata (key/value) |

## 💓 Heartbeats

| Method | Endpoint                        | Description          |
| ------ | ------------------------------- | -------------------- |
| GET    | `/api/agents/{uuid}/heartbeats` | Get recent check-ins |

## 📥 Commands (C2 Functionality)

| Method | Endpoint               | Description                              |
| ------ | ---------------------- | ---------------------------------------- |
| POST   | `/api/commands/send`   | Admin sends command to an agent          |
| GET    | `/api/commands/{uuid}` | Get command history for a specific agent |
| GET    | `/api/commands/{id}`   | Get a specific command’s status/output   |
| POST   | `/api/commands/result` | Agent submits execution result           |

## 📦 Files

| Method | Endpoint                         | Description                       |
| ------ | -------------------------------- | --------------------------------- |
| POST   | `/api/files/upload`              | Upload a file to be sent to agent |
| GET    | `/api/files/agent/{uuid}`        | List agent files                  |
| GET    | `/api/files/download/{filename}` | Download a file                   |


## 📝 Logs

| Method | Endpoint                 | Description               |
| ------ | ------------------------ | ------------------------- |
| GET    | `/api/logs`              | Get all logs (filterable) |
| GET    | `/api/logs/agent/{uuid}` | Get logs for one agent    |
| GET    | `/api/logs/user/{id}`    | Get logs from one user    |

# C2 Backend (Laravel 12)

The server side of the C2 platform. It exposes a small REST API that Python agents
poll for commands, stores agents/commands/files in a database, and ships a Vue 3 +
Inertia dashboard for driving everything from a browser.

> **Educational project.** The API currently has **no authentication** (see
> [Security notes](#security-notes)) and agents execute whatever command they are
> given, with their own privileges. Run it on a lab machine only, never on the
> open internet.

- [Stack](#stack)
- [Requirements](#requirements)
- [Quick start](#quick-start)
- [Default accounts](#default-accounts)
- [Configuration](#configuration)
- [End-to-end encryption](#end-to-end-encryption)
- [Database](#database)
- [Web interface](#web-interface)
- [HTTP API](#http-api)
- [Connecting an agent](#connecting-an-agent)
- [Command lifecycle](#command-lifecycle)
- [Testing and code style](#testing-and-code-style)
- [Docker](#docker)
- [Troubleshooting](#troubleshooting)
- [Project layout](#project-layout)

## Stack

| Layer | Technology |
| --- | --- |
| Runtime | PHP 8.2+, Laravel 12 |
| Frontend | Vue 3 + Inertia 2, Tailwind CSS, Vite 6, `vue-i18n` (en/es) |
| Database | MySQL (default), PostgreSQL/SQLite also configured; SQLite in-memory for tests |
| Auth | Laravel session auth + Sanctum (API group is stateful, no route guards yet) |
| Extras | Laravel Telescope, `maatwebsite/excel`, `league/csv`, Predis |

Commands are **not** pushed over a queue: `QUEUE_CONNECTION=sync` and agents pull
work by calling the heartbeat endpoint. No queue worker is needed.

## Requirements

- PHP **8.2+** with `pdo_mysql` (or `pdo_sqlite`), `mbstring`, `xml`, `ctype`,
  `bcmath`, `zip`, `gd`
- [Composer](https://getcomposer.org/) 2.x
- Node.js **18+** and npm
- MySQL 8 (or SQLite for a quick local run)

## Quick start

```bash
cd backend

# 1. PHP and JS dependencies
composer install
npm install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Database – create it first, then match these values in .env
#    DB_CONNECTION=mysql DB_DATABASE=cmd_ctl DB_USERNAME=root DB_PASSWORD=
php artisan migrate --seed

# 4. Optional: E2E encryption key (see the encryption section)
php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
#    paste the result into .env as C2_ENCRYPTION_KEY

# 5. Two terminals
npm run dev        # Vite dev server / HMR on 127.0.0.1:5173
php artisan serve  # Laravel on http://localhost:8000
```

Open <http://localhost:8000/login> and sign in with an account from
[Default accounts](#default-accounts). The seeded dashboard already contains demo
agents when `APP_ENV=local`.

**SQLite instead of MySQL** (fastest way to try it):

```bash
touch database/database.sqlite
# .env
# DB_CONNECTION=sqlite
# DB_DATABASE=/absolute/path/to/backend/database/database.sqlite
php artisan migrate --seed
```

**Production build:** `npm run build` writes the compiled assets to `public/build`;
`php artisan serve` is for development only — use Nginx/Apache + PHP-FPM (or the
bundled Docker image) for anything else.

## Default accounts

`php artisan db:seed` (`UserSeeder`) creates two users. Credentials live in
`config/services.php` and can be overridden from `.env`:

| Role | Email env var | Default email | Password env var | Default password |
| --- | --- | --- | --- | --- |
| admin | `ADMIN_EMAIL` | `admin@c2.local` | `ADMIN_PASSWORD` | `Password123` |
| user | `OPERATOR_EMAIL` | `operator@c2.local` | `OPERATOR_PASSWORD` | `Password123` |

The seeder uses `User::create`, so running it twice fails on the unique email.
Use `php artisan migrate:fresh --seed` to rebuild from scratch.

In `APP_ENV=local` the seeder also runs `AgentSeeder` (15 demo agents) and
`CommandSeeder` (30 demo commands). Those are skipped in every other environment.

## Configuration

Everything lives in `.env` (template: `.env.example`). The values that matter:

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_URL` | `http://localhost:8000` | Base URL used by the app and Inertia |
| `APP_PORT` / `APP_PORT_SSL` / `FORWARD_DB_PORT` | `8000` / `8100` / `8108` | Port hints used by the Docker setup |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL `cmd_ctl` on `127.0.0.1:3306` | Database connection |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | `admin@c2.local` / `Password123` | Seeded admin account |
| `OPERATOR_EMAIL`, `OPERATOR_PASSWORD` | `operator@c2.local` / `Password123` | Seeded operator account |
| `C2_ENCRYPTION_KEY` | empty | Base64 AES-GCM key shared with agents; empty disables E2E encryption |
| `TELESCOPE_ENABLED` | `true` | Turns Telescope on/off (`TELESCOPE_USER`/`TELESCOPE_PASSWORD` are declared but the `/telescope` route is explicitly blocked with a 403 in `routes/web.php`) |
| `QUEUE_CONNECTION` | `sync` | No worker required |
| `SESSION_DRIVER`, `CACHE_DRIVER`, `FILESYSTEM_DISK` | `file`, `file`, `local` | Defaults are fine for a single machine |
| `MAIL_MAILER` | `array` | Mail is swallowed in development |

Laravel caches config in long-running deployments — after editing `.env` on a
server run `php artisan config:clear` (or `optimize:clear`).

Uploaded files are stored on the `local` disk under `storage/app/c2/files` and
served back through `FileController`, so they never go into `public/` and no
`storage:link` is needed.

## End-to-end encryption

Command payloads and outputs can be encrypted with **AES-256-GCM** between the
browser, the agent and back. The server only stores ciphertext plus an
`is_encrypted` flag; it never decrypts.

1. Generate a key: `php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"`
   (32 random bytes, base64-encoded — the browser's WebCrypto and the Python
   agent both require a valid AES key length of 16, 24 or 32 bytes).
2. Put it in `backend/.env` as `C2_ENCRYPTION_KEY=...`.
3. Put the **same** value in the `ENCRYPTION_KEY` constant at the top of
   `agent/c2_agent.py`.
4. Restart `php artisan serve` and the agent.

How it works:

- `HandleInertiaRequests` shares `c2_encryption_key` with logged-in pages only;
  `resources/js/composables/useEncryption.js` imports it with `crypto.subtle`.
- The dashboard encrypts the command string and posts `is_encrypted: true`.
- The agent decrypts with `AESGCM`, executes, encrypts the output and submits
  `is_encrypted: true`.
- `useCommandPoller.js` decrypts the output before displaying it.

If the key is empty everything still works, in plaintext, and the agent prints a
warning at startup. A wrong/mismatched key produces `Decryption Error` output
instead of results.

## Database

Migrations live in `database/migrations`:

| Table | Contents |
| --- | --- |
| `users` | Dashboard accounts (`role` = `admin`/`user`, `status` 1 = active) |
| `agents` | One row per agent: `uuid`, hostname, IP, platform, architecture, JSON metadata, `last_seen_at`, `status` (`active`/`offline`/`lost`) |
| `commands` | Queued/executed commands: `agent_id`, nullable `user_id`, `command`, `output`, `status` (`pending`/`sent`/`executed`/`failed`), `is_encrypted`, timestamps |
| `files` | File transfers: `uuid`, `agent_id`, stored `name`/`original_name`/`path`, `size`, `type` (`upload`/`download`), `status` |
| `personal_access_tokens`, `password_reset_tokens`, `failed_jobs`, `telescope_entries*` | Framework/Telescope tables |

Useful commands:

```bash
php artisan migrate            # apply pending migrations
php artisan migrate:fresh --seed   # drop everything and rebuild + seed
php artisan db:seed            # seed only
php artisan tinker             # REPL, e.g. App\Models\Agent::count()
```

Agent status is derived from `last_seen_at` whenever the dashboard or
`GET /api/c2/agents` loads: **active** ≤ 30 s, **offline** 30 s–5 min,
**lost** > 5 min. There is also an Artisan command that applies the same rules
without a request:

```bash
php artisan agents:update-status
```

It is not scheduled by default (`app/Console/Kernel.php`); add it to the schedule
or a cron entry if you want statuses to change while nobody is watching.

## Web interface

| Route | Description |
| --- | --- |
| `GET /` | Public landing page (Inertia `Welcome`) |
| `GET /login`, `POST /login` | Login form (throttled to 6 attempts/minute) |
| `POST /logout` | Sign out |
| `GET /dashboard` | Unified dashboard: agent list, live polling, terminal, file explorer |
| `/admin/login`, `/admin/dashboard`, `/admin/logout` | Blade-based admin area guarded by the `admin.auth` middleware (session flag set for admins) |

The dashboard polls `GET /api/c2/agents` on an interval and command results with
capped exponential backoff, so it stays current without WebSockets. Pusher/Broadcast
variables exist in `.env.example` but are unused.

## HTTP API

Base path: `/api/c2`. All responses are JSON and include a `success` boolean.
Routes live in `routes/api.php`; the `api` middleware group applies Sanctum's
stateful middleware, the `api` rate limiter (60 requests/minute by default) and
route-model binding — **no `auth` middleware** is attached to any route yet.

### Agents

| Method | Path | Body / Notes |
| --- | --- | --- |
| `POST` | `/agents/register` | `hostname`, `platform`, `architecture` required; `uuid` (UUID), `ip_address`, `metadata` (object) optional. Upserts by `uuid`, generates one if omitted, sets `last_seen_at` and **fails all of that agent's `pending`/`sent` commands** (new session). |
| `POST` | `/agents/{uuid}/heartbeat` | No body. Marks the agent active and returns `commands` — its `pending`/`sent` commands, oldest first. Commands older than **15 minutes** are auto-failed before returning. |
| `POST` | `/agents/{uuid}/commands/{commandId}/result` | `output` (string), `status` (`executed`\|`failed`), `is_encrypted` (bool, optional). Sets `executed_at`. |
| `GET` | `/agents` | All agents, newest `last_seen_at` first; refreshes statuses. |
| `POST` | `/agents/create` | `name`, `notes` optional. Creates an idle agent (`status: lost`) and returns its `uuid` so you can pre-provision it. |
| `GET` | `/agents/{uuid}` | Single agent. |
| `DELETE` | `/agents/{uuid}` | Deletes the agent; its commands and files cascade. |

### Commands

| Method | Path | Body / Notes |
| --- | --- | --- |
| `POST` | `/commands/execute` | `agent_uuid` (UUID), `command` (string), `is_encrypted` (bool, optional). Creates a `pending` command (HTTP 201). `user_id` comes from the session when logged in, otherwise `null`. |
| `GET` | `/commands/recent` | Latest 50 commands with agent and user. |
| `GET` | `/commands/{id}` | One command with agent/user; used by the dashboard poller. |
| `GET` | `/commands/{id}/status` | Same command payload, lighter intent. |
| `GET` | `/agents/{uuid}/commands` | Full command history for an agent, newest first. |

### Files

| Method | Path | Body / Notes |
| --- | --- | --- |
| `POST` | `/files/upload` | `multipart/form-data`: `agent_uuid`, `file` (≤ 10 MB). Stores the file and queues `DOWNLOAD_FILE <file_uuid> <original_name>` for the agent. |
| `GET` | `/files/download/{uuid}` | Streams the stored file. |
| `POST` | `/agents/{uuid}/files/upload` | `multipart/form-data`: `file`, `command_id`. Agent → server upload; marks that command `executed` with a summary. |

Example session:

```bash
# Register an agent (the response echoes the generated uuid)
curl -X POST http://localhost:8000/api/c2/agents/register \
  -H 'Content-Type: application/json' \
  -d '{"hostname":"lab-01","platform":"Linux 6.8","architecture":"x86_64"}'

# Queue a command for it
curl -X POST http://localhost:8000/api/c2/commands/execute \
  -H 'Content-Type: application/json' \
  -d '{"agent_uuid":"<uuid>","command":"whoami"}'

# The agent picks it up here
curl -X POST http://localhost:8000/api/c2/agents/<uuid>/heartbeat

# Poll for the result
curl http://localhost:8000/api/c2/commands/<id>
```

## Connecting an agent

The Python client lives in [`../agent`](../agent) and only needs the server URL:

```bash
cd ../agent
python -m venv .venv && source .venv/bin/activate
pip install -r requirements.txt
python c2_agent.py http://127.0.0.1:8000
```

The agent has **no separate config file**: `SERVER_URL`, `ENCRYPTION_KEY`,
`HEARTBEAT_INTERVAL` and the Tor settings are constants at the top of
`c2_agent.py` — edit them in place, or pass a server URL as the first argument.
It registers, saves the assigned UUID in `agent/.agent_uuid`, then sends a
heartbeat every ~10 s and executes whatever comes back. Because the UUID is
persisted, restarting the agent reuses the same record (and cancels anything it
left pending).

`requirements.txt` also pulls the native `torv3` client (Python 3.12+); when
`SERVER_URL` is a `.onion` address, C2 traffic is routed over Tor instead of
plain HTTP. The agent README covers the remaining options.

## Command lifecycle

```
POST /commands/execute
        │
        ▼
     pending ──► (heartbeat delivers it, agent runs it)
        │                     │
        │                     ├──► executed  (output + executed_at set)
        │                     └──► failed    (error/timeout/decryption problem)
        │
        ├──► failed  if still pending after 15 minutes (expired at next heartbeat)
        └──► failed  if the agent re-registers with a new session
```

The server never sets `sent` itself; it exists for clients that want to mark
delivery. "Executed" only means the agent reported success — the output field may
still contain command-specific errors for shell commands.

The agent also understands a few pseudo-commands that the server stores as
ordinary strings. Anything it does not recognise is run through the system shell:

| Command | Meaning |
| --- | --- |
| `DOWNLOAD_FILE <file_uuid> <local_name>` | Download a server file (queued automatically by `POST /files/upload`) |
| `UPLOAD_FILE <local_path>` | Upload a file from the agent to the server |
| `FS_LIST <path>` | JSON directory listing, used by the dashboard file explorer |
| `FS_DELETE <path>`, `FS_MOVE <src> <dst>`, `FS_COPY <src> <dst>`, `FS_MKDIR <path>` | Filesystem actions |
| anything else | Executed with `shell=True`, 30 s timeout |

## Testing and code style

Tests use an isolated SQLite in-memory database (configured in `phpunit.xml`), so
they never touch your development data. You need the `pdo_sqlite` extension.

```bash
php artisan test               # all unit + feature tests
php artisan test --filter=AgentRegistrationTest
./vendor/bin/pint              # format PHP (Laravel preset)
./vendor/bin/pint --test       # check only, as CI does
```

Feature tests cover agent registration/heartbeat/result submission, agent
management, commands and auth. CI (`.github/workflows/ci.yml` and
`backend/.github/workflows/pipeline.yml`) runs on PHP 8.2: `php artisan test` plus
`pint --test`, the pipeline variant against MySQL.

## Docker

`docker-compose-example.yml` starts three services, but it expects an **external**
Docker network named `environment` and `APP_HOSTNAME` in the environment:

```bash
docker network create environment
APP_HOSTNAME=c2.local docker compose -f docker-compose-example.yml up -d --build
```

| Service | Ports | Notes |
| --- | --- | --- |
| `app-api` | `8080` → 80, `8180` → 443 | Built from `docker/Dockerfile`, mounts the repo at `/var/www/html`, `AUTORUN_ENABLED=false` |
| `mysql` | `2000` → 3306 | root/root, database `laravel` |
| `phpmyadmin` | `8081` → 80 | Connects to `mysql` |

The stack only starts PHP/Apache and MySQL; it does not install dependencies or
run migrations. After the first `up`:

```bash
docker compose -f docker-compose-example.yml exec app-api composer install
docker compose -f docker-compose-example.yml exec app-api npm install
docker compose -f docker-compose-example.yml exec app-api php artisan key:generate
docker compose -f docker-compose-example.yml exec app-api php artisan migrate --seed
docker compose -f docker-compose-example.yml exec app-api npm run dev   # or npm run build
```

Set `DB_HOST=mysql`, `DB_DATABASE=laravel`, `DB_USERNAME=root`,
`DB_PASSWORD=root` in `.env` to match the compose file, and expose port `5173`
from the container if you want Vite HMR in the browser.

> The `Dockerfile` still pins `serversideup/php:8.1-fpm-apache` while
> `composer.json` requires PHP `^8.2`. Bump the image tag (or use the `8.4`/`8.3`
> variants) before relying on it.

## Troubleshooting

| Symptom | Likely cause / fix |
| --- | --- |
| `419 Page Expired` on dashboard actions | Laravel CSRF token missing; the bundled axios/Inertia setup reads `<meta name="csrf-token">` from `resources/views/app.blade.php`, so don't remove it. Clear cookies and reload after `php artisan key:generate`. |
| `429 Too Many Requests` | The `api` rate limiter (60/min). The command poller already backs off; avoid extra manual polling loops. |
| `could not find driver` | Missing `pdo_mysql`/`pdo_sqlite` PHP extension. |
| `Vite manifest not found` | Run `npm run build` (production) or keep `npm run dev` running (development). |
| Blank page / `npm run dev` unreachable | `vite.config.js` pins host `127.0.0.1` and port `5173` (`strictPort`). Change both if the app or containers live on another host. |
| Agent stays `lost` | No heartbeat reaching the server: check `C2_SERVER_URL`, firewall, and that `php artisan serve` is listening on `0.0.0.0:8000` when the agent is remote. |
| `Decryption Error` in the dashboard | The key differs between `C2_ENCRYPTION_KEY` in `backend/.env` and `ENCRYPTION_KEY` in `agent/c2_agent.py`, or is not valid base64/32 bytes. Restart both after fixing it. |
| Login fails for seeded users | Seeder passwords come from `ADMIN_PASSWORD`/`OPERATOR_PASSWORD`; reseed with `migrate:fresh --seed` after changing them. |
| Changes to `.env` ignored | `php artisan config:clear` (config caching). |

## Security notes

This codebase is a teaching project and is **not hardened**:

- Every `/api/c2/*` route (registration, heartbeats, command creation, agent
  deletion, file download) is unauthenticated. The routes file even says
  "temporarily no auth for debugging". Add `auth:sanctum`/signed agent tokens
  before exposing it anywhere.
- Agent traffic is plain HTTP unless you terminate TLS yourself.
- Commands run with the agent's privileges and no sandboxing, allow-listing or
  auditing. The file transfer endpoints have no ownership checks.
- Use it only on machines you own, in an isolated lab network.

## Project layout

```
backend/
├── app/
│   ├── Console/Commands/       # agents:update-status
│   ├── Http/Controllers/Api/   # AgentController, CommandController, FileController
│   ├── Http/Controllers/       # Dashboard + auth controllers
│   ├── Http/Middleware/        # AdminAuth, HandleInertiaRequests
│   ├── Models/                 # Agent, Command, File, User
│   └── Services/               # Auth/User/Export helpers
├── database/migrations|seeders
├── docker/Dockerfile
├── resources/js/               # Vue pages, components, composables (polling, encryption)
├── routes/api.php              # /api/c2/* endpoints
├── routes/web.php              # dashboard + auth routes
└── tests/                      # PHPUnit unit + feature tests
```

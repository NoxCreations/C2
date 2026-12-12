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
| `agents` | One row per agent: `uuid`, hostname, IP, platform, distro, architecture, JSON metadata, `last_seen_at`, `status` (`active`/`offline`/`lost`) |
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
route-model binding. Agent routes and command polling stay open; the broadcast
routes require an authenticated session, which is what the dashboard provides.

### Agents

| Method | Path | Body / Notes |
| --- | --- | --- |
| `POST` | `/agents/register` | `hostname`, `platform`, `architecture` required; `uuid` (UUID), `distro`, `distro_version`, `distro_family`, `package_manager`, `kernel_version`, `init_system`, `container`, `ip_address`, `metadata` (object) optional. Upserts by `uuid`, generates one if omitted, sets `last_seen_at` and **fails all of that agent's `pending`/`sent` commands** (new session). Text fields are lowercased and trimmed, `distro_family` has its whitespace collapsed (`rhel fedora`), and `architecture` is canonicalized (`AMD64` → `x86_64`). Agents that omit these fields keep whatever was stored before. |
| `POST` | `/agents/{uuid}/heartbeat` | No body. Marks the agent active and returns `commands` — its `pending`/`sent` commands whose `available_at` has passed, oldest first; the returned rows are marked `sent` with `sent_at` set. Commands whose 15 minute window (from creation, or from `available_at` for staggered sends) has passed are auto-failed before returning. |
| `POST` | `/agents/{uuid}/commands/{commandId}/result` | `output` (string), `status` (`executed`\|`failed`), `is_encrypted` (bool, optional). Sets `executed_at`. |
| `GET` | `/agents` | All agents, newest `last_seen_at` first; refreshes statuses. |
| `POST` | `/agents/create` | `name`, `notes` optional. Creates an idle agent (`status: lost`) and returns its `uuid` so you can pre-provision it. |
| `GET` | `/agents/{uuid}` | Single agent. |
| `DELETE` | `/agents/{uuid}` | Deletes the agent; its commands, files and tags cascade. |
| `POST` | `/agents/{uuid}/tags` | Auth required. `tags` (array of strings, 50 chars each). Replaces the agent's operator tags (lowercased, deduplicated) and returns them. Used by broadcast `tags` filtering. |

### Commands

| Method | Path | Body / Notes |
| --- | --- | --- |
| `POST` | `/commands/execute` | `agent_uuid` (UUID), `command` (string), `is_encrypted` (bool, optional). Creates a `pending` command (HTTP 201). `user_id` comes from the session when logged in, otherwise `null`. |
| `POST` | `/commands/broadcast` | Auth required. `command` (string) required unless `template_id` is given; optional filters `platform`, `distro`, `distro_version`, `distro_family`, `package_manager`, `architecture`, `kernel_version`, `init_system`, `container`, `status`, `last_seen_within`, `hostname` (glob), `tags` (array), `include_uuids`, `exclude_uuids`; plus `group`, `template_id`, `stagger_seconds`, `is_encrypted`, `dry_run` and `idempotency_key` (or an `Idempotency-Key` header). Creates one `pending` command **per matching agent** (rendered per agent when a template is used), all sharing a `broadcast_id`, writes an audit row to `broadcasts`, and returns `count`, `targets`, `skipped` and `freshness_minutes` (HTTP 201, or HTTP 200 for a dry run). Repeating an idempotency key returns the original fan-out with `replayed: true`. Rejects fan-outs above `C2_BROADCAST_MAX_TARGETS` with HTTP 422. `count` is `0` when nothing matched, with `hints` describing the values that do exist. |
| `POST` | `/commands/broadcast/preview` | Auth required. Same filters as broadcast, no `command` needed. Returns `count`, `targets`, `skipped` and `freshness_minutes` without creating anything (HTTP 200). |
| `GET` | `/commands/broadcasts/{broadcastId}` | Auth required. Aggregate for one broadcast: `total`, `pending`/`sent`/`executed`/`failed`, `expired`, `cancelled`, a per-distro breakdown, the audit metadata (`filters`, `queued_by`) and the per-agent rows with `sent_at`/`executed_at` (HTTP 404 for an unknown id). |
| `POST` | `/commands/broadcasts/{broadcastId}/cancel` | Auth required. Fails the `pending` commands of one broadcast (`Cancelled: …` output) and returns how many were cancelled. Rows already `sent`/`executed`/`failed` are untouched (HTTP 404 for an unknown id). |
| `GET` | `/target-groups` | Auth required. Saved groups and their filters. |
| `POST` | `/target-groups` | Auth required. `name` (unique) and `filters` (only targeting keys are kept). |
| `DELETE` | `/target-groups/{id}` | Auth required. |
| `GET` | `/command-templates` | Auth required. Saved command templates. |
| `POST` | `/command-templates` | Auth required. `name` (unique), `command`, optional `description`. |
| `DELETE` | `/command-templates/{id}` | Auth required. |
| `GET` | `/scheduled-broadcasts` | Auth required. Recurring definitions with their template name. |
| `POST` | `/scheduled-broadcasts` | Auth required. `name`, `cron`, and either `command` or `template_id`; optional `filters`, `stagger_seconds`, `is_encrypted`, `enabled`. |
| `PATCH` | `/scheduled-broadcasts/{id}` | Auth required. `enabled`, `cron`, `stagger_seconds`. |
| `DELETE` | `/scheduled-broadcasts/{id}` | Auth required. |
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

### Broadcasting and targeting

`POST /commands/broadcast` queues the same command on every agent, or only on
agents that match the optional filters. Matching is case-insensitive and works
on the values reported at registration:

| Filter | Matches | Example |
| --- | --- | --- |
| `platform` | Prefix of the reported OS string (`platform.system()` + release) | `linux` matches `Linux 6.8.0-45-generic` |
| `distro` | Prefix of the normalized distro id from `/etc/os-release` | `ubuntu` matches `ubuntu` and `ubuntu 22.04` |
| `distro_family` | Family from `ID_LIKE`, matched as a word; falls back to the distro id | `debian` matches ubuntu/debian/kali, `fedora` matches `rhel fedora` |
| `package_manager` | Exact package manager the agent found on `PATH` | `apt`, `dnf`, `pacman`, `apk` |
| `architecture` | Exact value, alias-aware | `amd64` also matches `x86_64`, `arm64` matches `aarch64` |
| `status` | Exact agent status (`any` to ignore it) | `active`, `offline`, `lost` |
| `last_seen_within` | Only agents seen in the last N minutes; `0` disables the check | `60` |
| `distro_version` | Prefix of the reported `VERSION_ID` | `22.04` matches `22.04.4 LTS` |
| `kernel_version` | Prefix of `platform.release()` | `6.8` matches `6.8.0-45-generic` |
| `init_system` | Exact detected init system | `systemd`, `openrc`, `runit`, `s6`, `sysvinit`, `launchd` |
| `container` | Exact container runtime, `none` for bare metal | `docker`, `podman`, `lxc`, `kubepods` |
| `hostname` | Glob on the hostname (`*` and `?`) | `web-*` |
| `tags` | Every listed operator tag must be present | `["web", "prod"]` |
| `include_uuids` / `exclude_uuids` | Explicit allow / deny list | `["<uuid>", …]` |

Filters combine with AND, so a distro-specific command can be sent to, say,
only x86_64 Debian machines. Leave a filter out (or empty) to ignore it. `%`
and `_` in a filter are literal characters, not SQL wildcards.

Agents that have not checked in for 15 minutes are skipped by default: the
heartbeat expires commands after that (see the lifecycle below), so queuing to
a silent agent would only create a false failure later. The response reports
what was left out in `skipped` and repeats the window in `freshness_minutes`:

```json
{ "count": 12, "skipped": { "stale": 3, "status": 0 }, "freshness_minutes": 15 }
```

Send `last_seen_within: 0` to include silent agents anyway (their commands will
still expire if the agent never comes back). `status` filters on the stored
status column, which is refreshed when the dashboard or `/agents` is loaded.

Every call also writes a `broadcast_id` shared by all of its command rows, so a
fan-out can be inspected as one unit later:

```bash
# Aggregate result of one broadcast (per status and per distro)
curl http://localhost:8000/api/c2/commands/broadcasts/<broadcast_id>
```

```json
{
  "success": true,
  "broadcast_id": "8f14e45f-…",
  "total": 12,
  "pending": 3,
  "sent": 1,
  "executed": 7,
  "failed": 1,
  "statuses": { "pending": 3, "sent": 1, "executed": 7, "failed": 1 },
  "distros": [{ "distro": "ubuntu", "total": 8, "pending": 2, "sent": 1, "executed": 4, "failed": 1 }],
  "commands": [{ "id": 41, "agent_uuid": "…", "hostname": "lab-01", "distro": "ubuntu", "architecture": "x86_64", "status": "executed", "executed_at": "…" }]
}
```

`POST /commands/broadcast/preview` takes the same filters and returns the
target list without creating anything; the dashboard uses it so the previewed
count always matches the real fan-out. `dry_run: true` on the real endpoint does
the same. A single send is capped by `C2_BROADCAST_MAX_TARGETS` (500 by
default, HTTP 422 above it), and a dry run is always allowed so a large
selection can be inspected before it is narrowed.

Broadcasting requires a logged-in session (the dashboard supplies it). The audit
row written to `broadcasts` records the actor, the filters and the resolved
counts, and the command rows are inserted with it in one transaction. Send an
`Idempotency-Key` header (or an `idempotency_key` field) so a retried request
returns the original fan-out with `"replayed": true` instead of queueing
everything a second time. The dashboard keeps the last broadcast of the session
visible with its pending/sent/executed/failed counts and a **Cancel pending**
button that calls the cancel endpoint.

A zero-match preview or broadcast also returns `hints` with the values the fleet
actually reports and the closest match to what was typed:

```json
{ "count": 0, "hints": { "distro": { "known": ["debian", "ubuntu"], "closest": "ubuntu" } } }
```

```bash
# Every agent (general purpose scripts)
curl -X POST http://localhost:8000/api/c2/commands/broadcast \
  -H 'Content-Type: application/json' \
  -d '{"command":"uptime"}'

# Only Debian-family agents
curl -X POST http://localhost:8000/api/c2/commands/broadcast \
  -H 'Content-Type: application/json' \
  -d '{"command":"apt-get update","distro_family":"debian"}'

# Only agents whose package manager is dnf
curl -X POST http://localhost:8000/api/c2/commands/broadcast \
  -H 'Content-Type: application/json' \
  -d '{"command":"dnf -y upgrade","package_manager":"dnf"}'

# Preview a fan-out without queueing anything
curl -X POST http://localhost:8000/api/c2/commands/broadcast/preview \
  -H 'Content-Type: application/json' \
  -d '{"distro_family":"debian"}'

# Only 64-bit Linux agents
curl -X POST http://localhost:8000/api/c2/commands/broadcast \
  -H 'Content-Type: application/json' \
  -d '{"command":"uname -a","platform":"linux","architecture":"x86_64"}'
```

The response reports what happened so scripts can check the fan-out:

```json
{
  "success": true,
  "broadcast_id": "8f14e45f-…",
  "count": 2,
  "skipped": { "stale": 1, "status": 0 },
  "freshness_minutes": 15,
  "commands": [{ "id": 41, "agent_id": 7, "broadcast_id": "8f14e45f-…", "status": "pending" }],
  "targets": [{ "uuid": "…", "hostname": "lab-01", "platform": "Linux 6.8.0", "distro": "debian", "distro_family": "debian", "package_manager": "apt", "architecture": "x86_64", "status": "active" }],
  "message": "Command queued for execution on matching agents"
}
```

Each target gets its own command row, so results and outputs stay per-agent in
`/commands/recent` and `/agents/{uuid}/commands`, while `broadcast_id` keeps the
fan-out together. The dashboard exposes the same feature in the **Broadcast
Command** card (platform/distro/version/family/package-manager/arch/kernel/init/
container/host/tag filters, a server-side target count that also reports skipped
agents, and a confirmation step before sending).

### Staggering, templates and saved groups

`stagger_seconds` releases the queued commands over time instead of making the
whole fleet act at once: the first target becomes available immediately, the
second after `stagger_seconds`, and so on. `available_at` is stored per command
and `heartbeat` only returns commands that are due. The 15 minute expiry window
starts when a command becomes available, so a staggered release is not expired
before its turn.

`template_id` sends a saved command template instead of an inline `command`.
Placeholders are rendered per target before the row is stored: `{{hostname}}`,
`{{uuid}}`, `{{ip}}`, `{{platform}}`, `{{distro}}`, `{{distro_version}}`,
`{{distro_family}}`, `{{package_manager}}`, `{{architecture}}`,
`{{kernel_version}}`, `{{init_system}}` and `{{container}}`. Templates are
rendered server-side, so they cannot be combined with `is_encrypted`; `preview`
returns the rendered `command` for every target.

`group` applies a saved target group by name; explicit filters in the request
win over the group's defaults. Agents that already hold
`C2_BROADCAST_MAX_QUEUE_PER_AGENT` outstanding commands (default 25) are skipped
and counted in `skipped.queue`, so a broadcast cannot pile up behind a long
script.

```bash
# Save the current targeting as a group, then reuse it
curl -X POST http://localhost:8000/api/c2/target-groups \
  -H 'Content-Type: application/json' \
  -d '{"name":"debian-web","filters":{"distro_family":"debian","tags":["web"]}}'

curl -X POST http://localhost:8000/api/c2/commands/broadcast \
  -H 'Content-Type: application/json' \
  -d '{"command":"apt-get update","group":"debian-web"}'

# Save a template and send it (each host sees its own hostname)
curl -X POST http://localhost:8000/api/c2/command-templates \
  -H 'Content-Type: application/json' \
  -d '{"name":"greet","command":"echo hello from {{hostname}}"}'
```

### Scheduled broadcasts

Recurring broadcasts reuse the same targeting pipeline. The scheduler queues
every enabled row whose `next_run_at` has passed, records `last_broadcast_id`
and computes the next date from the cron expression.

```bash
# Queue anything that is due (the console kernel runs it every minute)
php artisan broadcasts:run
```

```bash
# Every Monday at 03:00 on the Debian family, staggered by 30 seconds
curl -X POST http://localhost:8000/api/c2/scheduled-broadcasts \
  -H 'Content-Type: application/json' \
  -d '{"name":"weekly-patch","command":"apt-get -y upgrade","filters":{"distro_family":"debian"},"cron":"0 3 * * 1","stagger_seconds":30}'
```

Scheduled rows only run while the Laravel scheduler runs: `php artisan
schedule:work` locally, or a cron entry calling `php artisan schedule:run` every
minute. Invalid cron expressions are rejected at creation time.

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

On Linux the agent also reports its distro id from `/etc/os-release` (`ubuntu`,
`debian`, `arch`, …), the family from `ID_LIKE` (`debian`, `rhel fedora`, …),
the package manager it finds on `PATH` (`apt`, `dnf`, `pacman`, …), the
`VERSION_ID`, the kernel release, the init system (`systemd`, `openrc`, `runit`,
`s6`, `sysvinit`, `launchd`) and the container runtime it detects (`docker`,
`podman`, `lxc`, `kubepods`), so broadcasts can target it; other systems report
their OS name as the distro and no package manager.

`requirements.txt` also pulls the native `torv3` client (Python 3.12+); when
`SERVER_URL` is a `.onion` address, C2 traffic is routed over Tor instead of
plain HTTP. The agent README covers the remaining options.

## Command lifecycle

```
POST /commands/execute  (or /commands/broadcast, one row per target)
        │
        ▼
     pending ──► sent  (heartbeat hands it over and sets sent_at)
                     │
                     ├──► executed  (output + executed_at set)
                     └──► failed    (error/timeout/decryption problem)
        │
        ├──► failed  if still pending/sent after 15 minutes (expired at next heartbeat)
        ├──► failed  if the agent re-registers with a new session
        └──► failed  if an operator cancels the broadcast before delivery
```

`sent` is written by the heartbeat: `pending` means no agent has picked the
command up, `sent` means this agent has it, and `executed`/`failed` are the
outcomes. A staggered command stays `pending` with a future `available_at`
until the heartbeat is allowed to deliver it. Expired and cancelled commands are stored as `failed` with an
`Expired:` / `Cancelled:` output prefix, which is how the broadcast summary
counts them. "Executed" only means the agent reported success — the output field
may still contain command-specific errors for shell commands.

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
management, tags, commands, broadcasts (targeting, capabilities, groups,
templates, staggering, freshness, idempotency, cancellation, audit), scheduled
broadcasts and auth. CI (`.github/workflows/ci.yml` and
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

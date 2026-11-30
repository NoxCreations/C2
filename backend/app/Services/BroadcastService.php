<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\Broadcast;
use App\Models\Command;
use App\Models\CommandTemplate;
use App\Models\TargetGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Target resolution, per-agent rendering and queuing for broadcasts.
 *
 * Both the HTTP API and the scheduled-broadcast runner go through here so a
 * filter can never mean two different things depending on who asked.
 */
class BroadcastService
{
    /**
     * Targeting filters that can be stored in a saved group.
     */
    public const FILTER_KEYS = [
        'platform',
        'distro',
        'distro_version',
        'distro_family',
        'package_manager',
        'architecture',
        'kernel_version',
        'init_system',
        'container',
        'status',
        'last_seen_within',
        'hostname',
        'tags',
        'include_uuids',
        'exclude_uuids',
    ];

    public function rules(): array
    {
        return [
            'command' => 'nullable|string|required_without:template_id',
            'template_id' => 'nullable|integer|exists:command_templates,id',
            'is_encrypted' => 'nullable|boolean',
            'dry_run' => 'nullable|boolean',
            'idempotency_key' => 'nullable|string|max:255',
            'stagger_seconds' => 'nullable|integer|min:0|max:3600',
            'group' => 'nullable|string|max:100',
            'platform' => 'nullable|string|max:255',
            'distro' => 'nullable|string|max:100',
            'distro_version' => 'nullable|string|max:50',
            'distro_family' => 'nullable|string|max:100',
            'package_manager' => 'nullable|string|max:50',
            'architecture' => 'nullable|string|max:50',
            'kernel_version' => 'nullable|string|max:100',
            'init_system' => 'nullable|string|max:30',
            'container' => 'nullable|string|max:30',
            'status' => 'nullable|string|in:any,active,offline,lost',
            'last_seen_within' => 'nullable|integer|min:0|max:1440',
            'hostname' => 'nullable|string|max:255',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:50',
            'include_uuids' => 'nullable|array',
            'include_uuids.*' => 'string|uuid',
            'exclude_uuids' => 'nullable|array',
            'exclude_uuids.*' => 'string|uuid',
        ];
    }

    /**
     * Preview rules: same filters, but a command is not needed.
     */
    public function previewRules(): array
    {
        $rules = $this->rules();
        $rules['command'] = 'nullable|string';

        return $rules;
    }

    /**
     * Merge a saved group's filters into a request. Explicit request filters
     * win over the group's defaults.
     */
    public function applyGroup(array $validated): array
    {
        $name = trim((string) ($validated['group'] ?? ''));

        if ($name === '') {
            return $validated;
        }

        $group = TargetGroup::where('name', $name)->first();

        if (!$group) {
            throw ValidationException::withMessages([
                'group' => 'Unknown target group.',
            ]);
        }

        foreach ($group->filters ?? [] as $key => $value) {
            if (!in_array($key, self::FILTER_KEYS, true)) {
                continue;
            }

            $current = $validated[$key] ?? null;

            if ($current === null || $current === '' || $current === []) {
                $validated[$key] = $value;
            }
        }

        return $validated;
    }

    /**
     * The targeting filters that were actually used, stored with the audit row.
     */
    public function filterSnapshot(array $validated): array
    {
        $filters = [];

        foreach (self::FILTER_KEYS as $field) {
            $value = $validated[$field] ?? null;

            if ($value !== null && $value !== '' && $value !== []) {
                $filters[$field] = $value;
            }
        }

        return $filters;
    }

    /**
     * Resolve the agents a broadcast targets, plus what was skipped and why.
     */
    public function resolve(array $filters): array
    {
        $query = Agent::query();

        $platform = trim((string) ($filters['platform'] ?? ''));
        if ($platform !== '') {
            // "linux" matches the reported "Linux 6.8.0-45-generic"
            $query->whereRaw("lower(platform) like ? escape '\\'", [$this->likePrefix($platform)]);
        }

        $distro = trim((string) ($filters['distro'] ?? ''));
        if ($distro !== '') {
            $query->whereRaw("lower(distro) like ? escape '\\'", [$this->likePrefix($distro)]);
        }

        $distroVersion = trim((string) ($filters['distro_version'] ?? ''));
        if ($distroVersion !== '') {
            // "22.04" matches "22.04.4 LTS"
            $query->whereRaw("lower(distro_version) like ? escape '\\'", [$this->likePrefix($distroVersion)]);
        }

        $family = trim((string) ($filters['distro_family'] ?? ''));
        if ($family !== '') {
            // ID_LIKE is a space separated list ("rhel fedora"), so match the
            // family as a word and fall back to the distro id for agents that
            // do not report ID_LIKE at all.
            $prefix = $this->escapeLike($family);
            $query->where(function ($inner) use ($prefix, $family) {
                $inner->whereRaw("lower(distro_family) like ? escape '\\'", [$prefix.'%'])
                    ->orWhereRaw("lower(distro_family) like ? escape '\\'", ['% '.$prefix.'%'])
                    ->orWhereRaw('lower(distro) = ?', [strtolower($family)]);
            });
        }

        $packageManager = trim((string) ($filters['package_manager'] ?? ''));
        if ($packageManager !== '') {
            $query->whereRaw('lower(package_manager) = ?', [strtolower($packageManager)]);
        }

        $architecture = trim((string) ($filters['architecture'] ?? ''));
        if ($architecture !== '') {
            // amd64/x86_64 and arm64/aarch64 are the same machine to an operator.
            $aliases = Agent::architectureAliases($architecture);
            $query->where(function ($inner) use ($aliases) {
                foreach ($aliases as $alias) {
                    $inner->orWhereRaw('lower(architecture) = ?', [$alias]);
                }
            });
        }

        $kernel = trim((string) ($filters['kernel_version'] ?? ''));
        if ($kernel !== '') {
            // "6.8" matches "6.8.0-45-generic"
            $query->whereRaw("lower(kernel_version) like ? escape '\\'", [$this->likePrefix($kernel)]);
        }

        $initSystem = trim((string) ($filters['init_system'] ?? ''));
        if ($initSystem !== '') {
            $query->whereRaw('lower(init_system) = ?', [strtolower($initSystem)]);
        }

        $container = trim((string) ($filters['container'] ?? ''));
        if ($container !== '') {
            if (strtolower($container) === 'none') {
                // Agents on bare metal report no container at all.
                $query->where(function ($inner) {
                    $inner->whereNull('container')->orWhere('container', '');
                });
            } else {
                $query->whereRaw('lower(container) = ?', [strtolower($container)]);
            }
        }

        $hostname = trim((string) ($filters['hostname'] ?? ''));
        if ($hostname !== '') {
            // "web-*" matches web-01, web-02, ...
            $query->whereRaw("lower(hostname) like ? escape '\\'", [$this->globLike($hostname)]);
        }

        $tags = array_values(array_filter(
            array_map(fn ($tag) => strtolower(trim((string) $tag)), $filters['tags'] ?? []),
            fn ($tag) => $tag !== ''
        ));

        if ($tags !== []) {
            // Every requested tag must be present, so the relation needs at
            // least one row per tag.
            $query->whereHas('tags', fn ($inner) => $inner->whereIn('tag', $tags), '>=', count($tags));
        }

        $include = array_values($filters['include_uuids'] ?? []);
        if ($include !== []) {
            $query->whereIn('uuid', $include);
        }

        $exclude = array_values($filters['exclude_uuids'] ?? []);
        if ($exclude !== []) {
            $query->whereNotIn('uuid', $exclude);
        }

        $matched = $query->orderBy('id')->get();

        $freshness = $this->freshnessMinutes($filters);
        $cutoff = $freshness > 0 ? now()->subMinutes($freshness) : null;
        $status = strtolower(trim((string) ($filters['status'] ?? '')));

        $stale = 0;
        $statusSkipped = 0;

        $targets = $matched->filter(function (Agent $agent) use ($cutoff, $status, &$stale, &$statusSkipped) {
            // Commands only live for 15 minutes (see AgentController::heartbeat),
            // so agents that have been quiet longer than that cannot run them.
            if ($cutoff !== null && ($agent->last_seen_at === null || $agent->last_seen_at->lt($cutoff))) {
                $stale++;

                return false;
            }

            if ($status !== '' && $status !== 'any' && $agent->status !== $status) {
                $statusSkipped++;

                return false;
            }

            return true;
        })->values();

        [$targets, $queueSkipped] = $this->applyQueueCap($targets);

        return [
            'agents' => $targets,
            'count' => $targets->count(),
            'skipped' => ['stale' => $stale, 'status' => $statusSkipped, 'queue' => $queueSkipped],
            'freshness_minutes' => $freshness,
        ];
    }

    /**
     * Drop agents that already have too many outstanding commands, so a
     * broadcast cannot pile up behind a long-running script.
     *
     * @return array{0: \Illuminate\Support\Collection, 1: int}
     */
    private function applyQueueCap($targets): array
    {
        $cap = (int) config('c2.broadcast.max_queue_per_agent', 25);

        if ($cap <= 0 || $targets->isEmpty()) {
            return [$targets, 0];
        }

        $loads = Command::query()
            ->whereIn('agent_id', $targets->pluck('id'))
            ->whereIn('status', ['pending', 'sent'])
            ->selectRaw('agent_id, count(*) as aggregate')
            ->groupBy('agent_id')
            ->pluck('aggregate', 'agent_id');

        $skipped = 0;

        $targets = $targets->filter(function (Agent $agent) use ($loads, $cap, &$skipped) {
            if ((int) ($loads[$agent->id] ?? 0) >= $cap) {
                $skipped++;

                return false;
            }

            return true;
        })->values();

        return [$targets, $skipped];
    }

    /**
     * Write the audit row and every per-agent command row in one transaction.
     */
    public function queue(
        array $validated,
        array $resolution,
        ?int $userId,
        ?string $idempotencyKey,
        ?CommandTemplate $template,
        string $command
    ): Broadcast {
        $broadcastId = (string) Str::uuid();
        $stagger = max(0, (int) ($validated['stagger_seconds'] ?? 0));
        $encrypted = (bool) ($validated['is_encrypted'] ?? false);
        $filters = $this->filterSnapshot($validated);
        $now = now();

        DB::transaction(function () use (
            $broadcastId,
            $userId,
            $validated,
            $resolution,
            $filters,
            $idempotencyKey,
            $template,
            $command,
            $stagger,
            $encrypted,
            $now
        ) {
            Broadcast::create([
                'broadcast_id' => $broadcastId,
                'user_id' => $userId,
                'command' => $template ? $template->command : $command,
                'filters' => $filters,
                'target_count' => $resolution['count'],
                'skipped_stale' => $resolution['skipped']['stale'],
                'skipped_status' => $resolution['skipped']['status'],
                'freshness_minutes' => $resolution['freshness_minutes'],
                'stagger_seconds' => $stagger,
                'template_id' => $template?->id,
                'idempotency_key' => $idempotencyKey,
            ]);

            $rows = [];

            foreach ($resolution['agents']->values() as $index => $agent) {
                $rows[] = [
                    'agent_id' => $agent->id,
                    'user_id' => $userId,
                    'broadcast_id' => $broadcastId,
                    'command' => $template ? $this->render($template->command, $agent) : $command,
                    'is_encrypted' => $encrypted,
                    'status' => 'pending',
                    'available_at' => $stagger > 0 ? $now->copy()->addSeconds($index * $stagger) : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                Command::insert($chunk);
            }
        });

        return Broadcast::where('broadcast_id', $broadcastId)->firstOrFail();
    }

    /**
     * Render {{placeholders}} for one agent.
     */
    public function render(string $template, Agent $agent): string
    {
        $values = [
            'hostname' => $agent->hostname,
            'uuid' => $agent->uuid,
            'ip' => $agent->ip_address,
            'platform' => $agent->platform,
            'distro' => $agent->distro,
            'distro_version' => $agent->distro_version,
            'distro_family' => $agent->distro_family,
            'package_manager' => $agent->package_manager,
            'architecture' => $agent->architecture,
            'kernel_version' => $agent->kernel_version,
            'init_system' => $agent->init_system,
            'container' => $agent->container,
        ];

        return preg_replace_callback(
            '/\{\{\s*([a-z_]+)\s*\}\}/',
            fn ($matches) => (string) ($values[$matches[1]] ?? ''),
            $template
        );
    }

    /**
     * Known values and the closest match for each filter that was set, so a
     * typo ("ubunty") shows what the fleet actually reports.
     */
    public function hints(array $filters): array
    {
        $hints = [];

        $fields = [
            'platform',
            'distro',
            'distro_version',
            'distro_family',
            'package_manager',
            'architecture',
            'kernel_version',
            'init_system',
            'container',
        ];

        foreach ($fields as $field) {
            $needle = strtolower(trim((string) ($filters[$field] ?? '')));

            if ($needle === '') {
                continue;
            }

            $known = Agent::query()
                ->whereNotNull($field)
                ->where($field, '!=', '')
                ->distinct()
                ->orderBy($field)
                ->limit(25)
                ->pluck($field)
                ->all();

            if ($known === []) {
                continue;
            }

            $closest = null;
            $distance = PHP_INT_MAX;

            foreach ($known as $value) {
                $current = levenshtein($needle, strtolower((string) $value));

                if ($current < $distance) {
                    $distance = $current;
                    $closest = $value;
                }
            }

            $hints[$field] = [
                'known' => $known,
                'closest' => $distance <= 3 ? $closest : null,
            ];
        }

        return $hints;
    }

    /**
     * Freshness window in minutes; 0 disables the check.
     */
    public function freshnessMinutes(array $filters): int
    {
        $requested = $filters['last_seen_within'] ?? null;

        if ($requested !== null && $requested !== '') {
            return max(0, (int) $requested);
        }

        return max(0, (int) config('c2.broadcast.freshness_minutes', 15));
    }

    /**
     * Upper bound on how many agents one broadcast may target.
     */
    public function maxTargets(): int
    {
        return max(1, (int) config('c2.broadcast.max_targets', 500));
    }

    /**
     * Escape LIKE wildcards so "%" or "_" in a filter stay literal.
     */
    public function escapeLike(string $value): string
    {
        return str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\\%', '\\_'],
            strtolower(trim($value))
        );
    }

    /**
     * Escaped LIKE pattern matching everything that starts with the filter.
     */
    public function likePrefix(string $value): string
    {
        return $this->escapeLike($value).'%';
    }

    /**
     * Escaped LIKE pattern for a hostname glob ("web-*", "db-??").
     */
    public function globLike(string $glob): string
    {
        // escapeLike() neutralizes % and _; the glob characters are then turned
        // into their LIKE equivalents.
        return str_replace(
            ['*', '?'],
            ['%', '_'],
            $this->escapeLike($glob)
        );
    }
}

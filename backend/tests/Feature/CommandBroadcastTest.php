<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\AgentTag;
use App\Models\Broadcast;
use App\Models\Command;
use App\Models\CommandTemplate;
use App\Models\TargetGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommandBroadcastTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    // --- broadcasting to all agents ---

    public function test_broadcast_queues_command_for_every_agent(): void
    {
        Agent::factory()->count(3)->create();

        $response = $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'uptime',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('count', 3)
            ->assertJsonCount(3, 'targets');

        $this->assertEquals(
            3,
            Command::where('command', 'uptime')->where('status', 'pending')->count()
        );
    }

    public function test_broadcast_creates_one_command_per_agent(): void
    {
        $agents = Agent::factory()->count(2)->create();

        $this->postJson('/api/c2/commands/broadcast', ['command' => 'id'])
            ->assertStatus(201);

        foreach ($agents as $agent) {
            $this->assertEquals(1, $agent->commands()->where('command', 'id')->count());
        }
    }

    public function test_broadcast_stores_is_encrypted_flag(): void
    {
        Agent::factory()->create();

        $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'base64encryptedpayload==',
            'is_encrypted' => true,
        ])->assertStatus(201);

        $this->assertDatabaseHas('commands', [
            'command' => 'base64encryptedpayload==',
            'is_encrypted' => true,
        ]);
    }

    // --- broadcast identity and results ---

    public function test_broadcast_groups_commands_under_one_broadcast_id(): void
    {
        Agent::factory()->count(3)->create();

        $broadcastId = $this->postJson('/api/c2/commands/broadcast', ['command' => 'uptime'])
            ->assertStatus(201)
            ->json('broadcast_id');

        $this->assertNotNull($broadcastId);
        $this->assertEquals(3, Command::where('broadcast_id', $broadcastId)->count());
    }

    public function test_broadcast_summary_aggregates_results_by_distro(): void
    {
        $ubuntuA = Agent::factory()->create(['distro' => 'ubuntu', 'distro_family' => 'debian']);
        $ubuntuB = Agent::factory()->create(['distro' => 'ubuntu', 'distro_family' => 'debian']);
        $debian = Agent::factory()->create(['distro' => 'debian', 'distro_family' => 'debian']);

        $broadcastId = $this->postJson('/api/c2/commands/broadcast', ['command' => 'apt-get update'])
            ->json('broadcast_id');

        Command::where('agent_id', $ubuntuA->id)->update(['status' => 'executed']);
        Command::where('agent_id', $ubuntuB->id)->update(['status' => 'failed']);

        $this->getJson("/api/c2/commands/broadcasts/{$broadcastId}")
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('broadcast_id', $broadcastId)
            ->assertJsonPath('command', 'apt-get update')
            ->assertJsonPath('total', 3)
            ->assertJsonPath('executed', 1)
            ->assertJsonPath('failed', 1)
            ->assertJsonPath('pending', 1)
            ->assertJsonPath('distros.0.distro', 'ubuntu')
            ->assertJsonPath('distros.0.total', 2)
            ->assertJsonPath('distros.0.executed', 1)
            ->assertJsonPath('distros.0.failed', 1)
            ->assertJsonCount(3, 'commands');
    }

    public function test_broadcast_summary_returns_404_for_unknown_id(): void
    {
        $this->getJson('/api/c2/commands/broadcasts/00000000-0000-0000-0000-000000000000')
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    public function test_preview_returns_targets_without_queueing_commands(): void
    {
        $target = Agent::factory()->create(['distro' => 'ubuntu', 'distro_family' => 'debian']);
        Agent::factory()->create(['distro' => 'fedora', 'distro_family' => 'rhel fedora']);

        $this->postJson('/api/c2/commands/broadcast/preview', ['distro' => 'ubuntu'])
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('dry_run', true)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('targets.0.uuid', $target->uuid);

        $this->assertEquals(0, Command::count());
    }

    public function test_dry_run_returns_targets_without_queueing_commands(): void
    {
        Agent::factory()->count(2)->create();

        $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'uptime',
            'dry_run' => true,
        ])->assertStatus(200)
            ->assertJsonPath('dry_run', true)
            ->assertJsonPath('count', 2)
            ->assertJsonPath('broadcast_id', null);

        $this->assertEquals(0, Command::count());
    }

    // --- filtering ---

    public function test_broadcast_filters_by_platform(): void
    {
        $linux = Agent::factory()->create(['platform' => 'Linux 6.8.0-45-generic', 'distro' => 'ubuntu']);
        Agent::factory()->create(['platform' => 'Windows 10', 'distro' => 'windows']);

        $response = $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'uname -a',
            'platform' => 'linux',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('targets.0.uuid', $linux->uuid);

        $this->assertEquals(1, Command::where('command', 'uname -a')->count());
    }

    public function test_broadcast_filters_by_distro(): void
    {
        $ubuntu = Agent::factory()->create(['platform' => 'Linux 6.8.0', 'distro' => 'ubuntu']);
        Agent::factory()->create(['platform' => 'Linux 6.1.0', 'distro' => 'debian']);
        Agent::factory()->create(['platform' => 'Linux 6.9.0', 'distro' => 'arch']);

        $response = $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'apt-get update',
            'distro' => 'Ubuntu',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('targets.0.uuid', $ubuntu->uuid);
    }

    public function test_broadcast_treats_like_wildcards_as_literal(): void
    {
        Agent::factory()->count(3)->create(['distro' => 'ubuntu']);

        // "%" must not behave like "match everything".
        $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'uptime',
            'distro' => '%',
        ])->assertStatus(201)->assertJsonPath('count', 0);

        $this->postJson('/api/c2/commands/broadcast/preview', [
            'distro' => 'ub_ntu',
        ])->assertStatus(200)->assertJsonPath('count', 0);

        $this->assertEquals(0, Command::count());
    }

    public function test_broadcast_filters_by_architecture(): void
    {
        $x64 = Agent::factory()->create(['architecture' => 'x86_64']);
        Agent::factory()->create(['architecture' => 'aarch64']);

        $response = $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'proot --version',
            'architecture' => 'x86_64',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('targets.0.uuid', $x64->uuid);
    }

    public function test_broadcast_matches_architecture_aliases(): void
    {
        $x64 = Agent::factory()->create(['architecture' => 'x86_64']);
        Agent::factory()->create(['architecture' => 'aarch64']);

        $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'uname -m',
            'architecture' => 'AMD64',
        ])->assertStatus(201)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('targets.0.uuid', $x64->uuid);

        $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'uname -m',
            'architecture' => 'arm64',
        ])->assertStatus(201)->assertJsonPath('count', 1);
    }

    public function test_broadcast_filters_by_distro_family(): void
    {
        $ubuntu = Agent::factory()->create(['distro' => 'ubuntu', 'distro_family' => 'debian']);
        Agent::factory()->create(['distro' => 'fedora', 'distro_family' => 'rhel fedora']);
        Agent::factory()->create(['distro' => 'arch', 'distro_family' => 'arch']);

        $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'apt-get update',
            'distro_family' => 'debian',
        ])->assertStatus(201)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('targets.0.uuid', $ubuntu->uuid);

        // "rhel fedora" lists the family second, which must still match.
        $this->postJson('/api/c2/commands/broadcast/preview', ['distro_family' => 'fedora'])
            ->assertStatus(200)
            ->assertJsonPath('count', 1);
    }

    public function test_broadcast_family_matches_distro_when_family_is_missing(): void
    {
        $debian = Agent::factory()->create(['distro' => 'debian', 'distro_family' => null]);

        $this->postJson('/api/c2/commands/broadcast/preview', ['distro_family' => 'debian'])
            ->assertStatus(200)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('targets.0.uuid', $debian->uuid);
    }

    public function test_broadcast_filters_by_package_manager(): void
    {
        Agent::factory()->create(['package_manager' => 'apt']);
        Agent::factory()->create(['package_manager' => 'dnf']);

        $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'apt-get upgrade -y',
            'package_manager' => 'DNF',
        ])->assertStatus(201)->assertJsonPath('count', 1);
    }

    public function test_broadcast_combines_filters(): void
    {
        $target = Agent::factory()->create([
            'platform' => 'Linux 6.8.0',
            'distro' => 'debian',
            'distro_family' => 'debian',
            'package_manager' => 'apt',
            'architecture' => 'x86_64',
        ]);
        // Same distro, different platform/arch: must not be targeted.
        Agent::factory()->create([
            'platform' => 'Windows 11',
            'distro' => 'debian',
            'architecture' => 'x86_64',
        ]);
        Agent::factory()->create([
            'platform' => 'Linux 6.8.0',
            'distro' => 'ubuntu',
            'distro_family' => 'debian',
            'architecture' => 'aarch64',
        ]);

        $response = $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'dpkg -l',
            'platform' => 'Linux',
            'distro' => 'debian',
            'distro_family' => 'debian',
            'package_manager' => 'apt',
            'architecture' => 'amd64',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('targets.0.uuid', $target->uuid);
    }

    // --- freshness and status ---

    public function test_broadcast_skips_stale_agents_and_reports_them(): void
    {
        $live = Agent::factory()->create(['distro' => 'ubuntu']);
        Agent::factory()->create(['distro' => 'ubuntu', 'last_seen_at' => now()->subHours(2)]);

        $response = $this->postJson('/api/c2/commands/broadcast', ['command' => 'uptime']);

        $response->assertStatus(201)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('skipped.stale', 1)
            ->assertJsonPath('freshness_minutes', 15)
            ->assertJsonPath('targets.0.uuid', $live->uuid);

        $this->assertEquals(1, Command::count());
    }

    public function test_broadcast_can_include_stale_agents_explicitly(): void
    {
        Agent::factory()->create(['last_seen_at' => now()->subHours(2)]);

        $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'uptime',
            'last_seen_within' => 0,
        ])->assertStatus(201)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('freshness_minutes', 0);
    }

    public function test_broadcast_filters_by_status(): void
    {
        Agent::factory()->create(['status' => 'active', 'last_seen_at' => now()->subMinutes(20)]);
        Agent::factory()->create(['status' => 'offline', 'last_seen_at' => now()->subMinutes(3)]);

        $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'uptime',
            'status' => 'offline',
        ])->assertStatus(201)->assertJsonPath('count', 1);
    }

    public function test_broadcast_returns_zero_when_no_agent_matches(): void
    {
        Agent::factory()->create(['distro' => 'ubuntu']);

        $response = $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'pacman -Syu',
            'distro' => 'arch',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('count', 0)
            ->assertJsonPath('message', 'No agents matched the given filters');

        // The empty attempt is still audited, and its broadcast_id is usable.
        $this->assertDatabaseHas('broadcasts', ['target_count' => 0]);
        $this->assertNotNull($response->json('broadcast_id'));
        $this->assertEquals(0, Command::count());
    }

    // --- target ceiling ---

    public function test_broadcast_rejects_more_targets_than_the_configured_limit(): void
    {
        config(['c2.broadcast.max_targets' => 2]);
        Agent::factory()->count(3)->create();

        $this->postJson('/api/c2/commands/broadcast', ['command' => 'uptime'])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('count', 3)
            ->assertJsonPath('limit', 2);

        $this->assertEquals(0, Command::count());

        // A dry run is still allowed so the fan-out can be inspected first.
        $this->postJson('/api/c2/commands/broadcast', ['command' => 'uptime', 'dry_run' => true])
            ->assertStatus(200)
            ->assertJsonPath('count', 3);
    }

    // --- validation ---

    public function test_broadcast_requires_command(): void
    {
        $this->postJson('/api/c2/commands/broadcast', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['command']);
    }

    public function test_broadcast_validates_filter_values(): void
    {
        $this->postJson('/api/c2/commands/broadcast/preview', ['status' => 'sleeping'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'uptime',
            'last_seen_within' => -1,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['last_seen_within']);
    }

    // --- authentication and audit ---

    public function test_broadcast_requires_authentication(): void
    {
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/c2/commands/broadcast', ['command' => 'uptime'])
            ->assertStatus(401);

        $this->postJson('/api/c2/commands/broadcast/preview', [])
            ->assertStatus(401);

        $this->assertEquals(0, Command::count());
    }

    public function test_broadcast_records_actor_filters_and_counts(): void
    {
        Agent::factory()->create(['distro' => 'ubuntu', 'distro_family' => 'debian']);
        Agent::factory()->create([
            'distro' => 'debian',
            'distro_family' => 'debian',
            'last_seen_at' => now()->subHour(),
        ]);

        $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'apt-get update',
            'distro_family' => 'debian',
        ])->assertStatus(201);

        $broadcast = Broadcast::first();

        $this->assertNotNull($broadcast);
        $this->assertEquals($this->user->id, $broadcast->user_id);
        $this->assertEquals(['distro_family' => 'debian'], $broadcast->filters);
        $this->assertEquals(1, $broadcast->target_count);
        $this->assertEquals(1, $broadcast->skipped_stale);
        $this->assertEquals(15, $broadcast->freshness_minutes);
        $this->assertEquals($this->user->id, Command::first()->user_id);
    }

    // --- idempotency ---

    public function test_broadcast_replays_the_same_idempotency_key(): void
    {
        Agent::factory()->count(2)->create();

        $first = $this->postJson('/api/c2/commands/broadcast', ['command' => 'uptime'], [
            'Idempotency-Key' => 'job-42',
        ])->assertStatus(201);

        $second = $this->postJson('/api/c2/commands/broadcast', ['command' => 'uptime'], [
            'Idempotency-Key' => 'job-42',
        ])->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('replayed', true)
            ->assertJsonPath('broadcast_id', $first->json('broadcast_id'))
            ->assertJsonPath('count', 2);

        $this->assertEquals(1, Broadcast::count());
        $this->assertEquals(2, Command::count());
        $this->assertEquals($first->json('broadcast_id'), $second->json('broadcast_id'));
    }

    public function test_broadcast_accepts_the_idempotency_key_in_the_body(): void
    {
        Agent::factory()->create();

        $first = $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'uptime',
            'idempotency_key' => 'body-key',
        ])->assertStatus(201);

        $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'uptime',
            'idempotency_key' => 'body-key',
        ])->assertStatus(200)->assertJsonPath('replayed', true);

        $this->assertEquals($first->json('broadcast_id'), Broadcast::first()->broadcast_id);
        $this->assertEquals(1, Command::count());
    }

    public function test_different_idempotency_keys_queue_separately(): void
    {
        Agent::factory()->create();

        $this->postJson('/api/c2/commands/broadcast', ['command' => 'uptime'], ['Idempotency-Key' => 'a'])
            ->assertStatus(201);
        $this->postJson('/api/c2/commands/broadcast', ['command' => 'uptime'], ['Idempotency-Key' => 'b'])
            ->assertStatus(201);

        $this->assertEquals(2, Broadcast::count());
        $this->assertEquals(2, Command::count());
    }

    // --- cancellation ---

    public function test_cancel_retracts_only_undelivered_commands(): void
    {
        $agents = Agent::factory()->count(3)->create();

        $broadcastId = $this->postJson('/api/c2/commands/broadcast', ['command' => 'reboot'])
            ->json('broadcast_id');

        Command::where('agent_id', $agents[0]->id)->update(['status' => 'executed']);
        Command::where('agent_id', $agents[1]->id)->update(['status' => 'sent']);

        $this->postJson("/api/c2/commands/broadcasts/{$broadcastId}/cancel")
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('cancelled', 1);

        $cancelled = Command::where('agent_id', $agents[2]->id)->first();
        $this->assertEquals('failed', $cancelled->status);
        $this->assertStringContainsString('Cancelled', $cancelled->output);

        // Commands already delivered or finished are left untouched.
        $this->assertEquals('executed', Command::where('agent_id', $agents[0]->id)->first()->status);
        $this->assertEquals('sent', Command::where('agent_id', $agents[1]->id)->first()->status);

        // A second cancel has nothing left to do.
        $this->postJson("/api/c2/commands/broadcasts/{$broadcastId}/cancel")
            ->assertStatus(200)
            ->assertJsonPath('cancelled', 0);
    }

    public function test_cancel_returns_404_for_unknown_broadcast(): void
    {
        $this->postJson('/api/c2/commands/broadcasts/00000000-0000-0000-0000-000000000000/cancel')
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    // --- summary detail and diagnostics ---

    public function test_broadcast_summary_reports_expired_cancelled_and_audit_metadata(): void
    {
        $agents = Agent::factory()->count(3)->create(['distro' => 'ubuntu']);

        $broadcastId = $this->postJson('/api/c2/commands/broadcast', ['command' => 'uptime'])
            ->json('broadcast_id');

        Command::where('agent_id', $agents[0]->id)->update([
            'status' => 'failed',
            'output' => 'Expired: command was pending for more than 15 minutes.',
        ]);
        Command::where('agent_id', $agents[1]->id)->update([
            'status' => 'failed',
            'output' => 'Cancelled: broadcast cancelled by operator.',
        ]);

        $this->getJson("/api/c2/commands/broadcasts/{$broadcastId}")
            ->assertStatus(200)
            ->assertJsonPath('expired', 1)
            ->assertJsonPath('cancelled', 1)
            ->assertJsonPath('queued_by', $this->user->username)
            ->assertJsonPath('filters', []);
    }

    public function test_zero_match_broadcast_suggests_known_values(): void
    {
        Agent::factory()->create(['distro' => 'ubuntu']);

        $response = $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'pacman -Syu',
            'distro' => 'ubunty',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('count', 0)
            ->assertJsonPath('hints.distro.known.0', 'ubuntu')
            ->assertJsonPath('hints.distro.closest', 'ubuntu');
    }

    // --- capabilities ---

    public function test_broadcast_filters_by_distro_version_and_kernel(): void
    {
        $target = Agent::factory()->create([
            'distro' => 'ubuntu',
            'distro_version' => '22.04',
            'kernel_version' => '6.8.0-45-generic',
        ]);
        Agent::factory()->create([
            'distro' => 'ubuntu',
            'distro_version' => '24.04',
            'kernel_version' => '6.8.0-45-generic',
        ]);
        Agent::factory()->create([
            'distro' => 'ubuntu',
            'distro_version' => '22.04',
            'kernel_version' => '5.15.0',
        ]);

        $this->postJson('/api/c2/commands/broadcast/preview', [
            'distro_version' => '22.04',
            'kernel_version' => '6.8',
        ])->assertStatus(200)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('targets.0.uuid', $target->uuid);
    }

    public function test_broadcast_filters_by_init_system_and_container(): void
    {
        $bareMetal = Agent::factory()->create(['init_system' => 'systemd', 'container' => null]);
        Agent::factory()->create(['init_system' => 'openrc', 'container' => 'docker']);
        Agent::factory()->create(['init_system' => 'systemd', 'container' => 'docker']);

        $this->postJson('/api/c2/commands/broadcast/preview', [
            'init_system' => 'systemd',
            'container' => 'none',
        ])->assertStatus(200)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('targets.0.uuid', $bareMetal->uuid);
    }

    // --- hostnames, tags and explicit lists ---

    public function test_broadcast_filters_by_hostname_glob(): void
    {
        $web = Agent::factory()->create(['hostname' => 'web-01']);
        Agent::factory()->create(['hostname' => 'db-01']);

        $this->postJson('/api/c2/commands/broadcast/preview', ['hostname' => 'web-*'])
            ->assertStatus(200)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('targets.0.uuid', $web->uuid);
    }

    public function test_broadcast_requires_every_requested_tag(): void
    {
        $both = Agent::factory()->create();
        $one = Agent::factory()->create();

        AgentTag::create(['agent_id' => $both->id, 'tag' => 'web']);
        AgentTag::create(['agent_id' => $both->id, 'tag' => 'prod']);
        AgentTag::create(['agent_id' => $one->id, 'tag' => 'web']);

        $this->postJson('/api/c2/commands/broadcast/preview', ['tags' => ['web', 'prod']])
            ->assertStatus(200)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('targets.0.uuid', $both->uuid);
    }

    public function test_broadcast_limits_targets_with_include_and_exclude_uuids(): void
    {
        $keep = Agent::factory()->create();
        Agent::factory()->create();
        $excluded = Agent::factory()->create();

        $this->postJson('/api/c2/commands/broadcast/preview', [
            'include_uuids' => [$keep->uuid, $excluded->uuid],
            'exclude_uuids' => [$excluded->uuid],
        ])->assertStatus(200)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('targets.0.uuid', $keep->uuid);
    }

    // --- groups, templates and staggering ---

    public function test_broadcast_applies_a_saved_target_group(): void
    {
        $ubuntu = Agent::factory()->create(['distro' => 'ubuntu']);
        Agent::factory()->create(['distro' => 'fedora']);

        TargetGroup::create(['name' => 'ubuntu-hosts', 'filters' => ['distro' => 'ubuntu']]);

        $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'apt-get update',
            'group' => 'ubuntu-hosts',
        ])->assertStatus(201)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('targets.0.uuid', $ubuntu->uuid);
    }

    public function test_unknown_group_is_rejected(): void
    {
        $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'uptime',
            'group' => 'missing',
        ])->assertStatus(422)->assertJsonValidationErrors(['group']);
    }

    public function test_broadcast_renders_a_template_per_agent(): void
    {
        $web = Agent::factory()->create(['hostname' => 'web-01', 'distro' => 'ubuntu']);
        $db = Agent::factory()->create(['hostname' => 'db-01', 'distro' => 'ubuntu']);

        $template = CommandTemplate::create([
            'name' => 'greet',
            'command' => 'echo {{hostname}} runs {{distro}} {{architecture}}',
        ]);

        $this->postJson('/api/c2/commands/broadcast', ['template_id' => $template->id])
            ->assertStatus(201)
            ->assertJsonPath('count', 2);

        $this->assertDatabaseHas('commands', [
            'agent_id' => $web->id,
            'command' => 'echo web-01 runs ubuntu x86_64',
        ]);
        $this->assertDatabaseHas('commands', [
            'agent_id' => $db->id,
            'command' => 'echo db-01 runs ubuntu x86_64',
        ]);
    }

    public function test_preview_shows_the_rendered_template_command(): void
    {
        Agent::factory()->create(['hostname' => 'web-01']);

        $template = CommandTemplate::create([
            'name' => 'whoami',
            'command' => 'hostname -f # {{hostname}}',
        ]);

        $this->postJson('/api/c2/commands/broadcast/preview', ['template_id' => $template->id])
            ->assertStatus(200)
            ->assertJsonPath('targets.0.command', 'hostname -f # web-01');
    }

    public function test_templates_cannot_be_combined_with_encryption(): void
    {
        Agent::factory()->create();

        $template = CommandTemplate::create(['name' => 'whoami', 'command' => 'uptime']);

        $this->postJson('/api/c2/commands/broadcast', [
            'template_id' => $template->id,
            'is_encrypted' => true,
        ])->assertStatus(422)->assertJsonValidationErrors(['is_encrypted']);
    }

    public function test_broadcast_staggers_availability_over_targets(): void
    {
        Agent::factory()->count(3)->create();

        $this->postJson('/api/c2/commands/broadcast', [
            'command' => 'apt-get upgrade -y',
            'stagger_seconds' => 60,
        ])->assertStatus(201)->assertJsonPath('stagger_seconds', 60);

        $commands = Command::orderBy('id')->get();

        $this->assertNotNull($commands[0]->available_at);
        $this->assertEqualsWithDelta(
            60,
            abs($commands[1]->available_at->diffInSeconds($commands[0]->available_at)),
            1
        );
        $this->assertEqualsWithDelta(
            120,
            abs($commands[2]->available_at->diffInSeconds($commands[0]->available_at)),
            1
        );
    }

    public function test_broadcast_skips_agents_with_a_full_command_queue(): void
    {
        config(['c2.broadcast.max_queue_per_agent' => 1]);

        $busy = Agent::factory()->create();
        $idle = Agent::factory()->create();
        Command::factory()->create(['agent_id' => $busy->id, 'status' => 'pending']);

        $this->postJson('/api/c2/commands/broadcast', ['command' => 'uptime'])
            ->assertStatus(201)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('skipped.queue', 1)
            ->assertJsonPath('targets.0.uuid', $idle->uuid);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private array $payload = [
        'hostname' => 'test-host',
        'platform' => 'Linux',
        'architecture' => 'x86_64',
    ];

    public function test_registers_new_agent(): void
    {
        $response = $this->postJson('/api/c2/agents/register', $this->payload);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['agent' => ['uuid', 'hostname', 'platform', 'architecture', 'status']]);

        $this->assertDatabaseHas('agents', ['hostname' => 'test-host', 'status' => 'active']);
    }

    public function test_generates_uuid_when_not_provided(): void
    {
        $this->postJson('/api/c2/agents/register', $this->payload);

        $agent = Agent::first();
        $this->assertNotNull($agent->uuid);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $agent->uuid);
    }

    public function test_uses_provided_uuid(): void
    {
        $uuid = '11111111-1111-1111-1111-111111111111';

        $this->postJson('/api/c2/agents/register', array_merge($this->payload, ['uuid' => $uuid]));

        $this->assertDatabaseHas('agents', ['uuid' => $uuid]);
    }

    public function test_updates_existing_agent_on_re_register(): void
    {
        $agent = Agent::factory()->create(['hostname' => 'old-host']);

        $this->postJson('/api/c2/agents/register', array_merge($this->payload, [
            'uuid' => $agent->uuid,
            'hostname' => 'new-host',
        ]));

        $this->assertDatabaseHas('agents', ['uuid' => $agent->uuid, 'hostname' => 'new-host']);
        $this->assertEquals(1, Agent::count());
    }

    public function test_cancels_pending_and_sent_commands_on_re_register(): void
    {
        $agent = Agent::factory()->create();
        Command::factory()->count(3)->create(['agent_id' => $agent->id, 'status' => 'pending']);
        Command::factory()->create(['agent_id' => $agent->id, 'status' => 'sent']);

        $response = $this->postJson('/api/c2/agents/register', array_merge($this->payload, ['uuid' => $agent->uuid]));

        $response->assertJsonPath('cancelled_commands', 4);
        $this->assertEquals(0, $agent->commands()->whereIn('status', ['pending', 'sent'])->count());
        $this->assertEquals(4, $agent->commands()->where('status', 'failed')->count());
    }

    public function test_does_not_cancel_executed_or_failed_commands_on_re_register(): void
    {
        $agent = Agent::factory()->create();
        Command::factory()->create(['agent_id' => $agent->id, 'status' => 'executed']);
        Command::factory()->create(['agent_id' => $agent->id, 'status' => 'failed']);

        $response = $this->postJson('/api/c2/agents/register', array_merge($this->payload, ['uuid' => $agent->uuid]));

        $response->assertJsonPath('cancelled_commands', 0);
        $this->assertEquals(1, $agent->commands()->where('status', 'executed')->count());
        $this->assertEquals(1, $agent->commands()->where('status', 'failed')->count());
    }

    public function test_sets_last_seen_at_on_register(): void
    {
        $this->postJson('/api/c2/agents/register', $this->payload);

        $agent = Agent::first();
        $this->assertNotNull($agent->last_seen_at);
        $this->assertEqualsWithDelta(now()->timestamp, $agent->last_seen_at->timestamp, 3);
    }

    public function test_requires_hostname(): void
    {
        $this->postJson('/api/c2/agents/register', ['platform' => 'Linux', 'architecture' => 'x86_64'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['hostname']);
    }

    public function test_requires_platform(): void
    {
        $this->postJson('/api/c2/agents/register', ['hostname' => 'host', 'architecture' => 'x86_64'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['platform']);
    }

    public function test_requires_architecture(): void
    {
        $this->postJson('/api/c2/agents/register', ['hostname' => 'host', 'platform' => 'Linux'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['architecture']);
    }

    public function test_rejects_invalid_uuid_format(): void
    {
        $this->postJson('/api/c2/agents/register', array_merge($this->payload, ['uuid' => 'not-a-valid-uuid']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['uuid']);
    }

    public function test_stores_normalized_distro(): void
    {
        $this->postJson('/api/c2/agents/register', array_merge($this->payload, [
            'distro' => 'Ubuntu',
        ]))->assertStatus(200);

        $this->assertDatabaseHas('agents', ['distro' => 'ubuntu']);
    }

    public function test_distro_is_optional(): void
    {
        $this->postJson('/api/c2/agents/register', $this->payload)->assertStatus(200);

        $this->assertNull(Agent::first()->distro);
    }

    public function test_stores_optional_metadata(): void
    {
        $metadata = ['os_version' => '22.04', 'cpu_cores' => 8];

        $this->postJson('/api/c2/agents/register', array_merge($this->payload, ['metadata' => $metadata]));

        $agent = Agent::first();
        $this->assertEquals($metadata, $agent->metadata);
    }

    public function test_stores_normalized_distro_family_and_package_manager(): void
    {
        $this->postJson('/api/c2/agents/register', array_merge($this->payload, [
            'distro' => 'Ubuntu',
            'distro_family' => 'Debian  Ubuntu',
            'package_manager' => 'APT',
        ]))->assertStatus(200);

        $this->assertDatabaseHas('agents', [
            'distro' => 'ubuntu',
            'distro_family' => 'debian ubuntu',
            'package_manager' => 'apt',
        ]);
    }

    public function test_keeps_stored_family_when_an_older_agent_omits_it(): void
    {
        $agent = Agent::factory()->create([
            'distro' => 'ubuntu',
            'distro_family' => 'debian',
            'package_manager' => 'apt',
        ]);

        $this->postJson('/api/c2/agents/register', array_merge($this->payload, ['uuid' => $agent->uuid]))
            ->assertStatus(200);

        $agent->refresh();
        $this->assertEquals('debian', $agent->distro_family);
        $this->assertEquals('apt', $agent->package_manager);
    }

    public function test_normalizes_architecture_aliases(): void
    {
        $this->postJson('/api/c2/agents/register', array_merge($this->payload, [
            'architecture' => 'AMD64',
        ]))->assertStatus(200);

        $this->assertDatabaseHas('agents', ['architecture' => 'x86_64']);
    }
}

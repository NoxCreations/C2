<?php

namespace Tests\Feature;

use App\Models\Agent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentManagementTest extends TestCase
{
    use RefreshDatabase;

    // --- index ---

    public function test_index_lists_all_agents(): void
    {
        Agent::factory()->count(3)->create();

        $this->getJson('/api/c2/agents')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'agents');
    }

    public function test_index_returns_empty_array_when_no_agents(): void
    {
        $this->getJson('/api/c2/agents')
            ->assertStatus(200)
            ->assertJsonCount(0, 'agents');
    }

    public function test_index_marks_recently_seen_agent_as_active(): void
    {
        Agent::factory()->create(['last_seen_at' => now()->subSeconds(10), 'status' => 'lost']);

        $this->getJson('/api/c2/agents');

        $this->assertDatabaseHas('agents', ['status' => 'active']);
    }

    public function test_index_marks_agent_as_offline_between_30_seconds_and_5_minutes(): void
    {
        Agent::factory()->create(['last_seen_at' => now()->subMinutes(2), 'status' => 'active']);

        $this->getJson('/api/c2/agents');

        $this->assertDatabaseHas('agents', ['status' => 'offline']);
    }

    public function test_index_marks_agent_as_lost_after_5_minutes(): void
    {
        Agent::factory()->create(['last_seen_at' => now()->subMinutes(10), 'status' => 'active']);

        $this->getJson('/api/c2/agents');

        $this->assertDatabaseHas('agents', ['status' => 'lost']);
    }

    // --- show ---

    public function test_show_returns_agent_by_uuid(): void
    {
        $agent = Agent::factory()->create();

        $this->getJson("/api/c2/agents/{$agent->uuid}")
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('agent.uuid', $agent->uuid)
            ->assertJsonPath('agent.hostname', $agent->hostname);
    }

    public function test_show_returns_404_for_unknown_uuid(): void
    {
        $this->getJson('/api/c2/agents/00000000-0000-0000-0000-000000000000')
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    // --- create ---

    public function test_create_makes_agent_with_given_name(): void
    {
        $this->postJson('/api/c2/agents/create', ['name' => 'My Laptop', 'notes' => 'dev machine'])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['uuid', 'hostname']]);

        $this->assertDatabaseHas('agents', [
            'hostname' => 'My Laptop',
            'status' => 'lost',
            'platform' => 'unknown',
        ]);
    }

    public function test_create_uses_default_name_when_not_provided(): void
    {
        $this->postJson('/api/c2/agents/create', [])
            ->assertStatus(201);

        $this->assertDatabaseHas('agents', ['hostname' => 'New Agent']);
    }

    public function test_create_returns_a_valid_uuid(): void
    {
        $response = $this->postJson('/api/c2/agents/create', []);

        $uuid = $response->json('data.uuid');
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $uuid);
    }

    // --- destroy ---

    public function test_destroy_deletes_agent(): void
    {
        $agent = Agent::factory()->create();

        $this->deleteJson("/api/c2/agents/{$agent->uuid}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('agents', ['uuid' => $agent->uuid]);
    }

    public function test_destroy_returns_404_for_unknown_uuid(): void
    {
        $this->deleteJson('/api/c2/agents/00000000-0000-0000-0000-000000000000')
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }
}

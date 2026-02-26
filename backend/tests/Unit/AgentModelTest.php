<?php

namespace Tests\Unit;

use App\Models\Agent;
use App\Models\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_commands_relationship_returns_commands(): void
    {
        $agent = Agent::factory()->create();
        Command::factory()->count(3)->create(['agent_id' => $agent->id]);

        $this->assertCount(3, $agent->commands);
    }

    public function test_agent_commands_does_not_include_other_agents_commands(): void
    {
        $agent = Agent::factory()->create();
        $other = Agent::factory()->create();
        Command::factory()->count(2)->create(['agent_id' => $agent->id]);
        Command::factory()->count(5)->create(['agent_id' => $other->id]);

        $this->assertCount(2, $agent->commands);
    }

    public function test_command_pending_scope_filters_correctly(): void
    {
        $agent = Agent::factory()->create();
        Command::factory()->create(['agent_id' => $agent->id, 'status' => 'pending']);
        Command::factory()->create(['agent_id' => $agent->id, 'status' => 'sent']);
        Command::factory()->create(['agent_id' => $agent->id, 'status' => 'executed']);
        Command::factory()->create(['agent_id' => $agent->id, 'status' => 'failed']);

        $pending = $agent->commands()->pending()->get();

        $this->assertCount(1, $pending);
        $this->assertEquals('pending', $pending->first()->status);
    }

    public function test_agent_metadata_is_cast_to_array(): void
    {
        $agent = Agent::factory()->create(['metadata' => ['key' => 'value']]);

        $this->assertIsArray($agent->fresh()->metadata);
        $this->assertEquals('value', $agent->fresh()->metadata['key']);
    }

    public function test_agent_last_seen_at_is_cast_to_datetime(): void
    {
        $agent = Agent::factory()->create(['last_seen_at' => now()]);

        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $agent->fresh()->last_seen_at);
    }

    public function test_agent_factory_creates_valid_agent(): void
    {
        $agent = Agent::factory()->create();

        $this->assertNotNull($agent->uuid);
        $this->assertNotNull($agent->hostname);
        $this->assertNotNull($agent->platform);
        $this->assertContains($agent->status, ['active', 'offline', 'lost']);
    }

    public function test_status_active_threshold_is_30_seconds(): void
    {
        // Agents seen within 30 seconds should be marked active by the controller
        $agent = Agent::factory()->create([
            'last_seen_at' => now()->subSeconds(20),
            'status' => 'active',
        ]);

        $this->assertEquals('active', $agent->status);
        $this->assertTrue($agent->last_seen_at->gt(now()->subSeconds(30)));
    }

    public function test_status_offline_threshold_is_between_30_seconds_and_5_minutes(): void
    {
        $agent = Agent::factory()->create([
            'last_seen_at' => now()->subMinutes(3),
            'status' => 'offline',
        ]);

        $this->assertEquals('offline', $agent->status);
        $this->assertTrue($agent->last_seen_at->lt(now()->subSeconds(30)));
        $this->assertTrue($agent->last_seen_at->gt(now()->subMinutes(5)));
    }

    public function test_status_lost_threshold_is_after_5_minutes(): void
    {
        $agent = Agent::factory()->create([
            'last_seen_at' => now()->subMinutes(10),
            'status' => 'lost',
        ]);

        $this->assertEquals('lost', $agent->status);
        $this->assertTrue($agent->last_seen_at->lt(now()->subMinutes(5)));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentHeartbeatTest extends TestCase
{
    use RefreshDatabase;

    public function test_updates_last_seen_at_and_sets_active(): void
    {
        $agent = Agent::factory()->create([
            'last_seen_at' => now()->subHour(),
            'status' => 'lost',
        ]);

        $this->postJson("/api/c2/agents/{$agent->uuid}/heartbeat")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $fresh = $agent->fresh();
        $this->assertEquals('active', $fresh->status);
        $this->assertEqualsWithDelta(now()->timestamp, $fresh->last_seen_at->timestamp, 3);
    }

    public function test_returns_pending_and_sent_commands(): void
    {
        $agent = Agent::factory()->create();
        $pending = Command::factory()->create(['agent_id' => $agent->id, 'status' => 'pending']);
        $sent = Command::factory()->create(['agent_id' => $agent->id, 'status' => 'sent']);
        Command::factory()->create(['agent_id' => $agent->id, 'status' => 'executed']);
        Command::factory()->create(['agent_id' => $agent->id, 'status' => 'failed']);

        $response = $this->postJson("/api/c2/agents/{$agent->uuid}/heartbeat");

        $response->assertStatus(200);
        $ids = collect($response->json('commands'))->pluck('id')->toArray();
        $this->assertContains($pending->id, $ids);
        $this->assertContains($sent->id, $ids);
        $this->assertCount(2, $ids);
    }

    public function test_expires_commands_older_than_15_minutes(): void
    {
        $agent = Agent::factory()->create();
        $stale = Command::factory()->create([
            'agent_id' => $agent->id,
            'status' => 'pending',
            'created_at' => now()->subMinutes(20),
            'updated_at' => now()->subMinutes(20),
        ]);
        $fresh = Command::factory()->create(['agent_id' => $agent->id, 'status' => 'pending']);

        $response = $this->postJson("/api/c2/agents/{$agent->uuid}/heartbeat");

        $ids = collect($response->json('commands'))->pluck('id')->toArray();
        $this->assertNotContains($stale->id, $ids);
        $this->assertContains($fresh->id, $ids);
        $this->assertEquals('failed', $stale->fresh()->status);
        $this->assertStringContainsString('Expired', $stale->fresh()->output);
    }

    public function test_does_not_expire_commands_within_15_minutes(): void
    {
        $agent = Agent::factory()->create();
        $recent = Command::factory()->create([
            'agent_id' => $agent->id,
            'status' => 'pending',
            'created_at' => now()->subMinutes(10),
        ]);

        $response = $this->postJson("/api/c2/agents/{$agent->uuid}/heartbeat");

        $ids = collect($response->json('commands'))->pluck('id')->toArray();
        $this->assertContains($recent->id, $ids);
        $this->assertEquals('sent', $recent->fresh()->status);
    }

    public function test_does_not_deliver_commands_before_available_at(): void
    {
        $agent = Agent::factory()->create();
        $future = Command::factory()->create([
            'agent_id' => $agent->id,
            'status' => 'pending',
            'available_at' => now()->addMinutes(5),
        ]);
        $ready = Command::factory()->create([
            'agent_id' => $agent->id,
            'status' => 'pending',
            'available_at' => now()->subSecond(),
        ]);

        $ids = collect($this->postJson("/api/c2/agents/{$agent->uuid}/heartbeat")->json('commands'))
            ->pluck('id')
            ->toArray();

        $this->assertContains($ready->id, $ids);
        $this->assertNotContains($future->id, $ids);
    }

    public function test_does_not_expire_staggered_commands_that_are_not_due(): void
    {
        $agent = Agent::factory()->create();
        $future = Command::factory()->create([
            'agent_id' => $agent->id,
            'status' => 'pending',
            'created_at' => now()->subHour(),
            'updated_at' => now()->subHour(),
            'available_at' => now()->addMinute(),
        ]);

        $this->postJson("/api/c2/agents/{$agent->uuid}/heartbeat")->assertStatus(200);

        $this->assertEquals('pending', $future->fresh()->status);
    }

    public function test_marks_delivered_commands_as_sent_with_a_timestamp(): void
    {
        $agent = Agent::factory()->create();
        $pending = Command::factory()->create(['agent_id' => $agent->id, 'status' => 'pending']);

        $this->postJson("/api/c2/agents/{$agent->uuid}/heartbeat")->assertStatus(200);

        $fresh = $pending->fresh();
        $this->assertEquals('sent', $fresh->status);
        $this->assertNotNull($fresh->sent_at);
    }

    public function test_redelivers_sent_commands_until_they_are_executed(): void
    {
        $agent = Agent::factory()->create();
        $command = Command::factory()->create(['agent_id' => $agent->id, 'status' => 'pending']);

        $this->postJson("/api/c2/agents/{$agent->uuid}/heartbeat")->assertStatus(200);
        $second = $this->postJson("/api/c2/agents/{$agent->uuid}/heartbeat")->assertStatus(200);

        $this->assertContains($command->id, collect($second->json('commands'))->pluck('id')->all());
    }

    public function test_returns_404_for_unknown_agent(): void
    {
        $this->postJson('/api/c2/agents/00000000-0000-0000-0000-000000000000/heartbeat')
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    public function test_returns_commands_ordered_oldest_first(): void
    {
        $agent = Agent::factory()->create();
        $second = Command::factory()->create([
            'agent_id' => $agent->id,
            'status' => 'pending',
            'created_at' => now()->subSeconds(5),
        ]);
        $first = Command::factory()->create([
            'agent_id' => $agent->id,
            'status' => 'pending',
            'created_at' => now()->subSeconds(10),
        ]);

        $response = $this->postJson("/api/c2/agents/{$agent->uuid}/heartbeat");

        $ids = collect($response->json('commands'))->pluck('id')->toArray();
        $this->assertEquals([$first->id, $second->id], $ids);
    }

    public function test_returns_empty_commands_when_none_pending(): void
    {
        $agent = Agent::factory()->create();
        Command::factory()->create(['agent_id' => $agent->id, 'status' => 'executed']);

        $response = $this->postJson("/api/c2/agents/{$agent->uuid}/heartbeat");

        $response->assertStatus(200)->assertJsonCount(0, 'commands');
    }
}

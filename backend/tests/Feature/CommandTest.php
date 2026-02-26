<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommandTest extends TestCase
{
    use RefreshDatabase;

    // --- execute ---

    public function test_execute_queues_command_for_agent(): void
    {
        $agent = Agent::factory()->create();

        $response = $this->postJson('/api/c2/commands/execute', [
            'agent_uuid' => $agent->uuid,
            'command' => 'whoami',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['command_id', 'command']);

        $this->assertDatabaseHas('commands', [
            'agent_id' => $agent->id,
            'command' => 'whoami',
            'status' => 'pending',
        ]);
    }

    public function test_execute_returns_404_for_unknown_agent(): void
    {
        $this->postJson('/api/c2/commands/execute', [
            'agent_uuid' => '00000000-0000-0000-0000-000000000000',
            'command' => 'whoami',
        ])->assertStatus(404)->assertJsonPath('success', false);
    }

    public function test_execute_validates_required_fields(): void
    {
        $this->postJson('/api/c2/commands/execute', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['agent_uuid', 'command']);
    }

    public function test_execute_validates_uuid_format(): void
    {
        $this->postJson('/api/c2/commands/execute', [
            'agent_uuid' => 'not-a-valid-uuid',
            'command' => 'whoami',
        ])->assertStatus(422)->assertJsonValidationErrors(['agent_uuid']);
    }

    public function test_execute_stores_is_encrypted_flag(): void
    {
        $agent = Agent::factory()->create();

        $this->postJson('/api/c2/commands/execute', [
            'agent_uuid' => $agent->uuid,
            'command' => 'base64encryptedpayload==',
            'is_encrypted' => true,
        ]);

        $this->assertDatabaseHas('commands', ['is_encrypted' => true]);
    }

    // --- show ---

    public function test_show_returns_command_by_id(): void
    {
        $command = Command::factory()->create();

        $this->getJson("/api/c2/commands/{$command->id}")
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('command.id', $command->id)
            ->assertJsonPath('command.status', $command->status);
    }

    public function test_show_returns_404_for_unknown_command(): void
    {
        $this->getJson('/api/c2/commands/99999')
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    // --- status ---

    public function test_status_returns_command_status(): void
    {
        $command = Command::factory()->create(['status' => 'executed']);

        $this->getJson("/api/c2/commands/{$command->id}/status")
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('command.status', 'executed');
    }

    public function test_status_returns_404_for_unknown_command(): void
    {
        $this->getJson('/api/c2/commands/99999/status')
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    // --- recent ---

    public function test_recent_returns_up_to_50_commands(): void
    {
        $agent = Agent::factory()->create();
        Command::factory()->count(60)->create(['agent_id' => $agent->id]);

        $this->getJson('/api/c2/commands/recent')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(50, 'commands');
    }

    public function test_recent_returns_empty_when_no_commands(): void
    {
        $this->getJson('/api/c2/commands/recent')
            ->assertStatus(200)
            ->assertJsonCount(0, 'commands');
    }

    public function test_recent_orders_by_newest_first(): void
    {
        $agent = Agent::factory()->create();
        $old = Command::factory()->create(['agent_id' => $agent->id, 'created_at' => now()->subMinutes(10)]);
        $new = Command::factory()->create(['agent_id' => $agent->id, 'created_at' => now()]);

        $response = $this->getJson('/api/c2/commands/recent');
        $ids = collect($response->json('commands'))->pluck('id')->toArray();

        $this->assertEquals([$new->id, $old->id], $ids);
    }

    // --- agentCommands ---

    public function test_agent_commands_returns_commands_for_specific_agent(): void
    {
        $agent = Agent::factory()->create();
        $other = Agent::factory()->create();
        Command::factory()->count(3)->create(['agent_id' => $agent->id]);
        Command::factory()->count(2)->create(['agent_id' => $other->id]);

        $this->getJson("/api/c2/agents/{$agent->uuid}/commands")
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'commands');
    }

    public function test_agent_commands_returns_404_for_unknown_agent(): void
    {
        $this->getJson('/api/c2/agents/00000000-0000-0000-0000-000000000000/commands')
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    public function test_agent_commands_returns_empty_when_none_exist(): void
    {
        $agent = Agent::factory()->create();

        $this->getJson("/api/c2/agents/{$agent->uuid}/commands")
            ->assertStatus(200)
            ->assertJsonCount(0, 'commands');
    }
}

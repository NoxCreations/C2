<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentSubmitResultTest extends TestCase
{
    use RefreshDatabase;

    public function test_submits_executed_result(): void
    {
        $agent = Agent::factory()->create();
        $command = Command::factory()->create(['agent_id' => $agent->id, 'status' => 'pending']);

        $this->postJson("/api/c2/agents/{$agent->uuid}/commands/{$command->id}/result", [
            'output' => 'root',
            'status' => 'executed',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $updated = $command->fresh();
        $this->assertEquals('executed', $updated->status);
        $this->assertEquals('root', $updated->output);
        $this->assertNotNull($updated->executed_at);
    }

    public function test_submits_failed_result(): void
    {
        $agent = Agent::factory()->create();
        $command = Command::factory()->create(['agent_id' => $agent->id, 'status' => 'pending']);

        $this->postJson("/api/c2/agents/{$agent->uuid}/commands/{$command->id}/result", [
            'output' => 'error: permission denied',
            'status' => 'failed',
        ])->assertStatus(200);

        $this->assertEquals('failed', $command->fresh()->status);
    }

    public function test_stores_is_encrypted_flag(): void
    {
        $agent = Agent::factory()->create();
        $command = Command::factory()->create(['agent_id' => $agent->id, 'status' => 'pending']);

        $this->postJson("/api/c2/agents/{$agent->uuid}/commands/{$command->id}/result", [
            'output' => 'base64ciphertext==',
            'status' => 'executed',
            'is_encrypted' => true,
        ]);

        $this->assertTrue((bool) $command->fresh()->is_encrypted);
    }

    public function test_is_encrypted_defaults_to_false(): void
    {
        $agent = Agent::factory()->create();
        $command = Command::factory()->create(['agent_id' => $agent->id, 'status' => 'pending']);

        $this->postJson("/api/c2/agents/{$agent->uuid}/commands/{$command->id}/result", [
            'output' => 'plain output',
            'status' => 'executed',
        ]);

        $this->assertFalse((bool) $command->fresh()->is_encrypted);
    }

    public function test_returns_404_for_unknown_agent(): void
    {
        $agent = Agent::factory()->create();
        $command = Command::factory()->create(['agent_id' => $agent->id]);

        $this->postJson("/api/c2/agents/00000000-0000-0000-0000-000000000000/commands/{$command->id}/result", [
            'output' => 'out',
            'status' => 'executed',
        ])->assertStatus(404)->assertJsonPath('success', false);
    }

    public function test_returns_404_for_unknown_command(): void
    {
        $agent = Agent::factory()->create();

        $this->postJson("/api/c2/agents/{$agent->uuid}/commands/99999/result", [
            'output' => 'out',
            'status' => 'executed',
        ])->assertStatus(404)->assertJsonPath('success', false);
    }

    public function test_requires_output_and_status(): void
    {
        $agent = Agent::factory()->create();
        $command = Command::factory()->create(['agent_id' => $agent->id]);

        $this->postJson("/api/c2/agents/{$agent->uuid}/commands/{$command->id}/result", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['output', 'status']);
    }

    public function test_status_must_be_executed_or_failed(): void
    {
        $agent = Agent::factory()->create();
        $command = Command::factory()->create(['agent_id' => $agent->id]);

        $this->postJson("/api/c2/agents/{$agent->uuid}/commands/{$command->id}/result", [
            'output' => 'out',
            'status' => 'pending',
        ])->assertStatus(422)->assertJsonValidationErrors(['status']);
    }
}

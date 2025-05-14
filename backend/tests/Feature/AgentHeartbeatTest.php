<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AgentHeartbeatTest extends TestCase
{
    use DatabaseTransactions;

    protected $token;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create(['password' => Hash::make('password123')]);
        $this->token = $user->createToken('auth_token')->plainTextToken;
    }

    /** @test */
    public function it_can_get_last_seen_timestamp_as_heartbeat()
    {
        $agent = Agent::factory()->create(['last_seen_at' => now()]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson(route('agent.heartbeats', ['uuid' => $agent->uuid]));

        $response->assertStatus(200)
            ->assertJsonFragment(['uuid' => $agent->uuid])
            ->assertJsonStructure(['data' => ['uuid', 'last_seen_at']]);
    }

    /** @test */
    public function it_returns_404_if_agent_not_found()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson(route('agent.heartbeats', ['uuid' => 'non-existent']));

        $response->assertStatus(404);
    }
}

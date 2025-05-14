<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\AgentMetadata;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AgentMetadataTest extends TestCase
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
    public function it_can_get_agent_metadata()
    {
        $agent = Agent::factory()->create();

        AgentMetadata::create([
            'agent_id' => $agent->id,
            'key' => 'os',
            'value' => 'Linux',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson(route('agent.metadata.get', ['uuid' => $agent->uuid]));

        $response->assertStatus(200)
            ->assertJsonFragment(['os' => 'Linux']);
    }

    /** @test */
    public function it_returns_404_if_agent_not_found_on_get()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson(route('agent.metadata.get', ['uuid' => 'fake-uuid']));

        $response->assertStatus(404);
    }

    /** @test */
    public function it_can_set_metadata()
    {
        $agent = Agent::factory()->create();

        $metadata = ['location' => 'datacenter-1', 'env' => 'prod'];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson(route('agent.metadata.set', ['uuid' => $agent->uuid]), $metadata);

        $response->assertStatus(200)
            ->assertJsonFragment(['location' => 'datacenter-1']);

        $this->assertDatabaseHas('agent_metadata', [
            'agent_id' => $agent->id,
            'key' => 'env',
            'value' => 'prod',
        ]);
    }

    /** @test */
    public function it_returns_404_if_agent_not_found_on_post()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson(route('agent.metadata.set', ['uuid' => 'fake-uuid']), ['some_key' => 'value']);

        $response->assertStatus(404);
    }
}

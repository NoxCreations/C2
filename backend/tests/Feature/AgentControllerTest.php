<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AgentControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;
    protected $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        $this->token = $this->user->createToken('auth_token')->plainTextToken;
    }

    /** @test */
    public function it_can_register_an_agent()
    {
        $data = [
            'uuid' => Str::uuid()->toString(),
            'hostname' => 'test-hostname',
            'ip_address' => '192.173.1.2',
            'mac_address' => '00:14:22:01:23:45',
            'architecture' => 'x86_64',
            'kernel_version' => '5.4.0-42-generic',
            'country' => 'USA',
            'city' => 'New York',
            'agent_name' => 'test-agent',
            'os' => 'Linux',
            'agent_version' => '1.0.0',
            'status' => 'active',
            'notes' => 'Test agent registration',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson(route('agent.register'), $data);

            $response->assertStatus(201);
        $this->assertDatabaseHas('agents', ['uuid' => $data['uuid']]);
    }

    /** @test */
    public function it_validates_required_fields_on_register()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson(route('agent.register'), []);

        $response->assertStatus(400);
    }

    /** @test */
    public function it_can_checkin_an_agent()
    {
        $agent = Agent::factory()->create();

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson(route('agent.checkin'), ['uuid' => $agent->uuid]);

        $response->assertStatus(200);
        $this->assertEquals('active', $agent->fresh()->status);
    }

    /** @test */
    public function it_returns_not_found_on_invalid_checkin()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson(route('agent.checkin'), ['uuid' => Str::uuid()->toString()]);


        $response->assertStatus(400); // validation exists error
    }

    /** @test */
    public function it_can_list_all_agents()
    {
        Agent::factory(3)->create();

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson(route('agent.index'));

        $response->assertStatus(200);
        $response->assertJsonStructure(['data']);
    }

    /** @test */
    public function it_can_show_a_specific_agent()
    {
        $agent = Agent::factory()->create();

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson(route('agent.show', $agent->uuid));

        $response->assertStatus(200);
        $response->assertJsonFragment(['uuid' => $agent->uuid]);
    }

    /** @test */
    public function it_returns_404_when_showing_nonexistent_agent()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson(route('agent.show', Str::uuid()));

        $response->assertStatus(404);
    }

    /** @test */
    public function it_can_update_an_agent()
    {
        $agent = Agent::factory()->create();

        $updatedData = ['hostname' => 'updated-hostname'];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson(route('agent.update', $agent->uuid), $updatedData);

        $response->assertStatus(200);
        $this->assertDatabaseHas('agents', ['uuid' => $agent->uuid, 'hostname' => 'updated-hostname']);
    }

    /** @test */
    public function it_returns_404_when_updating_nonexistent_agent()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson(route('agent.update', Str::uuid()), ['hostname' => 'updated-hostname']);

        $response->assertStatus(404);
    }

    /** @test */
    public function it_can_delete_an_agent()
    {
        $agent = Agent::factory()->create();

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson(route('agent.destroy', $agent->uuid));

        $response->assertStatus(204);
        $this->assertDatabaseMissing('agents', ['uuid' => $agent->uuid]);
    }

    /** @test */
    public function it_returns_404_when_deleting_nonexistent_agent()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson(route('agent.destroy', Str::uuid()));

        $response->assertStatus(404);
    }
}

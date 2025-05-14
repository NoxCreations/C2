<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Command;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommandControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;
    protected $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['password' => Hash::make('password123')]);
        $this->token = $this->user->createToken('auth_token')->plainTextToken;
    }

    /** @test */
    public function it_can_send_a_command_to_an_agent()
    {
        $agent = Agent::factory()->create();

        $data = [
            'uuid' => $agent->uuid,
            'command_text' => 'ls -la',
            'command_type' => 'shell',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson(route('commands.send'), $data);

        $response->assertStatus(201);
        $this->assertDatabaseHas('commands', [
            'agent_id' => $agent->id,
            'command_text' => 'ls -la',
            'status' => 'pending',
        ]);
    }

    /** @test */
    public function it_validates_command_send_input()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson(route('commands.send'), []);

        $response->assertStatus(400);
    }

    /** @test */
    public function it_can_submit_command_result()
    {
        $command = Command::factory()->create([
            'status' => 'pending',
        ]);

        $data = [
            'id' => $command->id,
            'status' => 'executed',
            'output' => 'Command output',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson(route('commands.result'), $data);

        $response->assertStatus(200);
        $this->assertDatabaseHas('commands', [
            'id' => $command->id,
            'status' => 'executed',
            'output' => 'Command output',
        ]);
    }

    /** @test */
    public function it_can_get_command_history_for_an_agent()
    {
        $agent = Agent::factory()->create();
        Command::factory()->count(3)->create(['agent_id' => $agent->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson(route('commands.history', $agent->uuid));

        $response->assertStatus(200);
        $response->assertJsonStructure(['data']);
    }

    /** @test */
    public function it_returns_404_for_nonexistent_agent_history()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson(route('commands.history', Str::uuid()));

        $response->assertStatus(404);
    }

    /** @test */
    public function it_can_get_command_status()
    {
        $command = Command::factory()->create();

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson(route('commands.status', $command->id));

        $response->assertStatus(200);
        $response->assertJsonFragment(['id' => $command->id]);
    }

    /** @test */
    public function it_returns_404_for_nonexistent_command_status()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson(route('commands.status', 999999));

        $response->assertStatus(404);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentTagsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_replaces_tags_normalized_and_deduplicated(): void
    {
        $agent = Agent::factory()->create();

        $this->postJson("/api/c2/agents/{$agent->uuid}/tags", [
            'tags' => ['Web', ' prod ', 'web', ''],
        ])->assertStatus(200)
            ->assertJsonPath('tags', ['prod', 'web']);

        $this->assertEquals(['prod', 'web'], $agent->tags()->orderBy('tag')->pluck('tag')->all());
    }

    public function test_replaces_the_previous_tag_set(): void
    {
        $agent = Agent::factory()->create();
        $agent->tags()->create(['tag' => 'old']);

        $this->postJson("/api/c2/agents/{$agent->uuid}/tags", ['tags' => ['new']])
            ->assertStatus(200);

        $this->assertEquals(['new'], $agent->tags()->pluck('tag')->all());
    }

    public function test_returns_404_for_an_unknown_agent(): void
    {
        $this->postJson('/api/c2/agents/00000000-0000-0000-0000-000000000000/tags', ['tags' => ['x']])
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    public function test_requires_authentication(): void
    {
        $agent = Agent::factory()->create();
        $this->app['auth']->forgetGuards();

        $this->postJson("/api/c2/agents/{$agent->uuid}/tags", ['tags' => ['x']])
            ->assertStatus(401);
    }
}

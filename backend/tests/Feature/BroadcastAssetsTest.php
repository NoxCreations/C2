<?php

namespace Tests\Feature;

use App\Models\CommandTemplate;
use App\Models\TargetGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BroadcastAssetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_creates_and_lists_target_groups(): void
    {
        $this->postJson('/api/c2/target-groups', [
            'name' => 'Debian web',
            'filters' => ['distro_family' => 'debian', 'unknown_key' => 'ignored'],
        ])->assertStatus(201)
            ->assertJsonPath('group.filters.distro_family', 'debian');

        $this->assertArrayNotHasKey('unknown_key', TargetGroup::first()->filters);

        $this->getJson('/api/c2/target-groups')
            ->assertStatus(200)
            ->assertJsonPath('groups.0.name', 'Debian web');
    }

    public function test_target_group_names_are_unique(): void
    {
        TargetGroup::create(['name' => 'dup', 'filters' => []]);

        $this->postJson('/api/c2/target-groups', ['name' => 'dup', 'filters' => []])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_deletes_a_target_group(): void
    {
        $group = TargetGroup::create(['name' => 'gone', 'filters' => []]);

        $this->deleteJson("/api/c2/target-groups/{$group->id}")->assertStatus(200);

        $this->assertEquals(0, TargetGroup::count());
    }

    public function test_creates_and_lists_command_templates(): void
    {
        $this->postJson('/api/c2/command-templates', [
            'name' => 'disk check',
            'command' => 'df -h # {{hostname}}',
            'description' => 'Disk usage',
        ])->assertStatus(201);

        $this->getJson('/api/c2/command-templates')
            ->assertStatus(200)
            ->assertJsonPath('templates.0.name', 'disk check')
            ->assertJsonPath('templates.0.command', 'df -h # {{hostname}}');
    }

    public function test_command_templates_require_a_command(): void
    {
        $this->postJson('/api/c2/command-templates', ['name' => 'empty'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['command']);
    }

    public function test_deletes_a_command_template(): void
    {
        $template = CommandTemplate::create(['name' => 't', 'command' => 'uptime']);

        $this->deleteJson("/api/c2/command-templates/{$template->id}")->assertStatus(200);

        $this->assertEquals(0, CommandTemplate::count());
    }

    public function test_assets_require_authentication(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/c2/target-groups')->assertStatus(401);
        $this->getJson('/api/c2/command-templates')->assertStatus(401);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Broadcast;
use App\Models\Command;
use App\Models\CommandTemplate;
use App\Models\ScheduledBroadcast;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduledBroadcastTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_store_computes_the_next_run(): void
    {
        $this->postJson('/api/c2/scheduled-broadcasts', [
            'name' => 'nightly',
            'command' => 'uptime',
            'filters' => ['distro_family' => 'debian', 'unknown_key' => 'ignored'],
            'cron' => '*/5 * * * *',
        ])->assertStatus(201)
            ->assertJsonPath('scheduled_broadcast.name', 'nightly')
            ->assertJsonPath('scheduled_broadcast.enabled', true);

        $schedule = ScheduledBroadcast::first();

        $this->assertNotNull($schedule->next_run_at);
        $this->assertEquals(['distro_family' => 'debian'], $schedule->filters);
    }

    public function test_rejects_an_invalid_cron_expression(): void
    {
        $this->postJson('/api/c2/scheduled-broadcasts', [
            'name' => 'bad',
            'command' => 'uptime',
            'cron' => 'every tuesday',
        ])->assertStatus(422)->assertJsonValidationErrors(['cron']);
    }

    public function test_runner_queues_due_schedules_and_schedules_the_next_run(): void
    {
        Agent::factory()->count(2)->create();

        $schedule = ScheduledBroadcast::create([
            'name' => 'due',
            'command' => 'uptime',
            'cron' => '* * * * *',
            'next_run_at' => now()->subMinute(),
            'enabled' => true,
            'user_id' => $this->user->id,
        ]);

        $this->artisan('broadcasts:run')->assertSuccessful();

        $this->assertEquals(1, Broadcast::count());
        $this->assertEquals(2, Command::count());

        $schedule->refresh();
        $this->assertNotNull($schedule->last_run_at);
        $this->assertEquals(Broadcast::first()->broadcast_id, $schedule->last_broadcast_id);
        $this->assertTrue($schedule->next_run_at->greaterThan(now()));
    }

    public function test_runner_ignores_disabled_and_future_schedules(): void
    {
        Agent::factory()->create();

        ScheduledBroadcast::create([
            'name' => 'disabled',
            'command' => 'uptime',
            'cron' => '* * * * *',
            'next_run_at' => now()->subMinute(),
            'enabled' => false,
        ]);
        ScheduledBroadcast::create([
            'name' => 'future',
            'command' => 'uptime',
            'cron' => '* * * * *',
            'next_run_at' => now()->addHour(),
            'enabled' => true,
        ]);

        $this->artisan('broadcasts:run')->assertSuccessful();

        $this->assertEquals(0, Broadcast::count());
    }

    public function test_runner_renders_templates_per_agent(): void
    {
        $agent = Agent::factory()->create(['hostname' => 'web-01']);
        $template = CommandTemplate::create(['name' => 't', 'command' => 'echo {{hostname}}']);

        ScheduledBroadcast::create([
            'name' => 'templated',
            'template_id' => $template->id,
            'cron' => '* * * * *',
            'next_run_at' => now()->subMinute(),
            'enabled' => true,
        ]);

        $this->artisan('broadcasts:run')->assertSuccessful();

        $this->assertDatabaseHas('commands', [
            'agent_id' => $agent->id,
            'command' => 'echo web-01',
        ]);
    }

    public function test_update_toggles_enabled_and_recomputes_the_next_run(): void
    {
        $schedule = ScheduledBroadcast::create([
            'name' => 'toggle',
            'command' => 'uptime',
            'cron' => '0 * * * *',
            'next_run_at' => now()->addHour(),
            'enabled' => true,
        ]);

        $this->patchJson("/api/c2/scheduled-broadcasts/{$schedule->id}", [
            'enabled' => false,
            'cron' => '*/15 * * * *',
        ])->assertStatus(200)
            ->assertJsonPath('scheduled_broadcast.enabled', false);

        $this->assertTrue(
            $schedule->fresh()->next_run_at->lessThanOrEqualTo(now()->addMinutes(15)->addSecond())
        );
    }

    public function test_requires_authentication(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/c2/scheduled-broadcasts')->assertStatus(401);
    }
}

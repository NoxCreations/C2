<?php

namespace Database\Factories;

use App\Models\Agent;
use App\Models\File;
use Illuminate\Database\Eloquent\Factories\Factory;

class FileFactory extends Factory
{
    protected $model = File::class;

    public function definition()
    {
        return [
            'agent_id' => Agent::factory(),
            'filename' => fake()->word() . '.txt',
            'file_path' => '/files/' . fake()->uuid() . '.txt',
            'direction' => 'download',
            'status' => 'queued',
            'size' => fake()->numberBetween(1000, 100000),
            'created_at' => now(),
        ];
    }
}

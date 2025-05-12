<?php


namespace Database\Factories;

use App\Models\Agent;
use App\Models\AgentMetadata;
use Illuminate\Database\Eloquent\Factories\Factory;

class AgentMetadataFactory extends Factory
{
    protected $model = AgentMetadata::class;

    public function definition()
    {
        return [
            'agent_id' => Agent::factory(),
            'key' => 'cpu',
            'value' => 'Intel Core i7',
            'created_at' => now(),
        ];
    }
}

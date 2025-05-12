<?php

namespace Database\Seeders;

use App\Models\Agent;
use App\Models\AgentMetadata;
use App\Models\Command;
use App\Models\File;
use App\Models\Log;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $seeders = array_filter(
            glob(database_path('seeders/*Seeder.php')),
            fn($seeder) => pathinfo($seeder, PATHINFO_FILENAME) !== 'DatabaseSeeder'
        );

        foreach ($seeders as $seeder) {
            $seederClass = 'Database\\Seeders\\' . pathinfo($seeder, PATHINFO_FILENAME);

            if (class_exists($seederClass)) {
                $this->call($seederClass);
            }
        }

        User::factory(10)->create();
        Agent::factory(10)->create();
        Command::factory(20)->create();
        File::factory(20)->create();
        Log::factory(30)->create();
        AgentMetadata::factory(30)->create();
    }
}

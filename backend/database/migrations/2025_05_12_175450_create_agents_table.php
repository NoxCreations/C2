<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->string('uuid', 64)->unique();
            $table->string('hostname');
            $table->string('os', 128);
            $table->string('ip_address', 64);
            $table->string('mac_address', 64);
            $table->string('architecture', 32);
            $table->string('kernel_version', 128);
            $table->string('agent_version', 32);
            $table->string('country', 64);
            $table->string('city', 64);
            $table->dateTime('last_seen_at')->nullable();
            $table->dateTime('first_seen_at')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->enum('status', ['active', 'offline'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agents');
    }
};

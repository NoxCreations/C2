<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('hostname')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('platform')->nullable(); // Windows, Linux, etc
            $table->string('architecture')->nullable(); // x64, arm64
            $table->json('metadata')->nullable(); // CPU, RAM, User info
            $table->timestamp('last_seen_at')->nullable();
            $table->enum('status', ['active', 'offline', 'lost'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agents');
    }
};

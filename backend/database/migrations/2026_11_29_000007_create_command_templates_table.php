<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('command_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            // Supports {{hostname}}, {{distro}}, {{uuid}}, ... placeholders that
            // are rendered per target before the command is stored.
            $table->text('command');
            $table->string('description')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('command_templates');
    }
};

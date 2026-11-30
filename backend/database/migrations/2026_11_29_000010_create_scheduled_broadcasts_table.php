<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduled_broadcasts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            // Either an inline command or a template (rendered per target).
            $table->text('command')->nullable();
            $table->unsignedBigInteger('template_id')->nullable();
            $table->json('filters')->nullable();
            $table->string('cron', 100);
            $table->unsignedInteger('stagger_seconds')->default(0);
            $table->boolean('is_encrypted')->default(false);
            $table->boolean('enabled')->default(true);
            $table->timestamp('next_run_at')->nullable()->index();
            $table->timestamp('last_run_at')->nullable();
            $table->uuid('last_broadcast_id')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_broadcasts');
    }
};

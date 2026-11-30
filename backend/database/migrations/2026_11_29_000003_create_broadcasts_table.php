<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('broadcasts', function (Blueprint $table) {
            $table->id();
            // Public identifier shared with the command rows of this fan-out.
            $table->uuid('broadcast_id')->unique();
            // Who sent it, the filters they used and what the fan-out looked like.
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->text('command');
            $table->json('filters')->nullable();
            $table->unsignedInteger('target_count')->default(0);
            $table->unsignedInteger('skipped_stale')->default(0);
            $table->unsignedInteger('skipped_status')->default(0);
            $table->unsignedSmallInteger('freshness_minutes')->default(0);
            // A retry with the same key returns the original fan-out instead of
            // queueing everything a second time.
            $table->string('idempotency_key')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('broadcasts');
    }
};

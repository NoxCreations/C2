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
        Schema::create('commands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('agents')->onDelete('cascade');
            $table->text('command_text');
            $table->enum('command_type', ['shell', 'download', 'upload', 'screenshot', 'custom'])->default('shell');
            $table->enum('status', ['pending', 'executed', 'error', 'timeout'])->default('pending');
            $table->foreignId('issued_by')->nullable()->constrained('users')->onDelete('set null');
            $table->dateTime('issued_at')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->dateTime('executed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->text('output')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commands');
    }
};

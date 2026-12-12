<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commands', function (Blueprint $table) {
            // Groups every command queued by one broadcast so the fan-out can be
            // inspected, aggregated and (later) cancelled as a single unit.
            $table->uuid('broadcast_id')->nullable()->after('user_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('commands', function (Blueprint $table) {
            $table->dropColumn('broadcast_id');
        });
    }
};

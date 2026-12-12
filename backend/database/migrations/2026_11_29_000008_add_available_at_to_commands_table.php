<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commands', function (Blueprint $table) {
            // Staggered broadcasts release commands over time instead of making
            // the whole fleet act at the same instant.
            $table->timestamp('available_at')->nullable()->after('sent_at')->index();
        });
    }

    public function down(): void
    {
        Schema::table('commands', function (Blueprint $table) {
            $table->dropColumn('available_at');
        });
    }
};

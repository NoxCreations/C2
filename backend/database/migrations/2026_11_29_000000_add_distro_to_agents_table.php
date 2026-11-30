<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            // Normalized distro id reported by the agent (ubuntu, debian, arch, ...).
            // Windows/macOS agents report their OS name instead.
            $table->string('distro')->nullable()->after('platform');
        });
    }

    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->dropColumn('distro');
        });
    }
};

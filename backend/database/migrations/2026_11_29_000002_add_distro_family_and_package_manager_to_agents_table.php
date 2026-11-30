<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            // ID_LIKE from /etc/os-release ("debian", "rhel fedora", ...) so a
            // broadcast can target a whole family instead of one distro id.
            $table->string('distro_family')->nullable()->after('distro');
            // Package manager found on PATH (apt, dnf, pacman, ...).
            $table->string('package_manager', 50)->nullable()->after('distro_family');
        });
    }

    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->dropColumn(['distro_family', 'package_manager']);
        });
    }
};

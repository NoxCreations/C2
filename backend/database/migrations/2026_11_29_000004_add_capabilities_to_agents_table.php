<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            // Version and platform capabilities so commands can target, say,
            // only Ubuntu 22.04, only 6.8 kernels, only systemd or only Docker.
            $table->string('distro_version', 50)->nullable()->after('distro');
            $table->string('kernel_version', 100)->nullable()->after('package_manager');
            $table->string('init_system', 30)->nullable()->after('kernel_version');
            $table->string('container', 30)->nullable()->after('init_system');
        });
    }

    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->dropColumn(['distro_version', 'kernel_version', 'init_system', 'container']);
        });
    }
};

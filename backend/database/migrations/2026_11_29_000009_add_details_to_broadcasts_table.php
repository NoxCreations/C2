<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('broadcasts', function (Blueprint $table) {
            $table->unsignedInteger('stagger_seconds')->default(0)->after('freshness_minutes');
            // No foreign key: deleting a template must not delete its history.
            $table->unsignedBigInteger('template_id')->nullable()->after('stagger_seconds');
        });
    }

    public function down(): void
    {
        Schema::table('broadcasts', function (Blueprint $table) {
            $table->dropColumn(['stagger_seconds', 'template_id']);
        });
    }
};

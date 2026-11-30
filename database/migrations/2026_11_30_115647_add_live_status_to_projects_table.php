<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'live_status')) {
                $table->string('live_status', 24)->default('automatic')->after('live_demo_url');
            }
        });

        // Existing rows keep their URLs, images and publication state. An
        // empty value is treated as the automatic default so the public pages
        // never show an unknown state.
        DB::table('projects')
            ->whereNull('live_status')
            ->orWhere('live_status', '')
            ->update(['live_status' => 'automatic']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (Schema::hasColumn('projects', 'live_status')) {
                $table->dropColumn('live_status');
            }
        });
    }
};

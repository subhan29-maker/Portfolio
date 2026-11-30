<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'tagline')) {
                $table->text('tagline')->nullable()->after('summary');
            }
        });

        // Keep the current public output: it already uses the summary as the
        // detail-page tagline. Editors can now change the two independently.
        DB::table('projects')
            ->whereNull('tagline')
            ->update(['tagline' => DB::raw('summary')]);
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (Schema::hasColumn('projects', 'tagline')) {
                $table->dropColumn('tagline');
            }
        });
    }
};

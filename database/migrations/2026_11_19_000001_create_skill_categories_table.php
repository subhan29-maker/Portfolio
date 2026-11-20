<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A group of related skills shown as one panel on the public site.
     *
     * The original portfolio grouped skills in config/portfolio.php. This
     * table makes those groups editable without changing the public design:
     * a category keeps the same key, title, icon and summary shape the Blade
     * components already understand.
     */
    public function up(): void
    {
        Schema::create('skill_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 80)->unique();
            $table->string('icon', 40)->nullable();
            $table->string('summary', 300)->nullable();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->boolean('is_enabled')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skill_categories');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Editable technology and skill objects.
     *
     * The original portfolio kept a flat list of technology names in
     * config/portfolio.php and drew three decorative "floating" chips in the
     * hero. This table makes both editable from the dashboard: any number of
     * objects can be created, shown in the marquees, and optionally floated
     * around the hero with their own size, position, animation and delay.
     */
    public function up(): void
    {
        Schema::create('technologies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 80)->unique();

            // "technology" feeds the tool marquees; "skill" lets a capability
            // be floated without duplicating the skills table.
            $table->string('kind', 20)->default('technology')->index();
            $table->string('description', 300)->nullable();

            // Either a named icon from resources/views/components/icon.blade.php
            // or an uploaded image/logo. An uploaded image wins when both exist.
            $table->string('icon', 40)->nullable();
            $table->string('image_path')->nullable();
            $table->string('link_url', 2048)->nullable();

            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->boolean('is_enabled')->default(true)->index();
            $table->boolean('show_in_marquee')->default(true)->index();
            $table->boolean('is_floating')->default(false)->index();

            // Floating-object presentation. Positions are percentages inside
            // the hero visual, so they scale with the layout instead of
            // depending on a fixed pixel canvas.
            $table->string('size', 10)->default('md');
            $table->unsignedTinyInteger('position_x')->default(50);
            $table->unsignedTinyInteger('position_y')->default(50);
            $table->string('animation', 20)->default('float');
            $table->unsignedSmallInteger('animation_delay')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technologies');
    }
};

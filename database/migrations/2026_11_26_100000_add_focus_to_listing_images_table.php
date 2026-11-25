<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F1: framing. Cards and galleries crop photos to a fixed shape; the seller picks which part shows.
 * focus_x / focus_y are CSS object-position percentages (0 = left/top, 100 = right/bottom);
 * zoom is a percentage (100 = fill the frame, up to 300) applied around the focus point.
 * Existing photos stay centred and unzoomed, as they were shown before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listing_images', function (Blueprint $table) {
            $table->unsignedSmallInteger('focus_x')->default(50);
            $table->unsignedSmallInteger('focus_y')->default(50);
            $table->unsignedSmallInteger('zoom')->default(100);
        });

        DB::statement('ALTER TABLE listing_images ADD CONSTRAINT listing_images_framing_range CHECK (focus_x BETWEEN 0 AND 100 AND focus_y BETWEEN 0 AND 100 AND zoom BETWEEN 100 AND 300)');
    }

    public function down(): void
    {
        Schema::table('listing_images', function (Blueprint $table) {
            $table->dropColumn(['focus_x', 'focus_y', 'zoom']); // drops the CHECK with them
        });
    }
};

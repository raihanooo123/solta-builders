<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Coverage map positions: a district or postcode-area rule's dot, and an
 * area's map postcode, both looked up (postcodes.io) when saved.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coverage_rules', function (Blueprint $table) {
            $table->decimal('map_latitude', 9, 6)->nullable()->after('radius_miles');
            $table->decimal('map_longitude', 9, 6)->nullable()->after('map_latitude');
        });

        Schema::table('areas', function (Blueprint $table) {
            $table->string('map_postcode', 10)->nullable()->after('body');
        });
    }

    public function down(): void
    {
        Schema::table('coverage_rules', function (Blueprint $table) {
            $table->dropColumn(['map_latitude', 'map_longitude']);
        });

        Schema::table('areas', function (Blueprint $table) {
            $table->dropColumn('map_postcode');
        });
    }
};

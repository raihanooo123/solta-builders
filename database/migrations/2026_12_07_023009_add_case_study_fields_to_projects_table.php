<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Key facts for the case study, and the review featured on it.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('property_type', 80)->nullable()->after('location_label');
            $table->unsignedSmallInteger('floor_area_m2')->nullable()->after('duration_weeks');
            $table->string('planning_route')->nullable()->after('floor_area_m2');
            $table->json('extra_facts')->nullable()->after('planning_route');
            $table->foreignId('featured_testimonial_id')->nullable()->after('outcome')->constrained('testimonials')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('featured_testimonial_id');
            $table->dropColumn(['property_type', 'floor_area_m2', 'planning_route', 'extra_facts']);
        });
    }
};

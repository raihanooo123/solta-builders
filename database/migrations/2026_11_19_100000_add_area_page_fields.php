<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->string('headline')->nullable()->after('name')->comment('Page H1; falls back to the name');
        });

        Schema::table('testimonials', function (Blueprint $table) {
            $table->foreignId('area_id')->nullable()->after('service_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
        });

        Schema::table('areas', function (Blueprint $table) {
            $table->dropColumn('headline');
        });
    }
};

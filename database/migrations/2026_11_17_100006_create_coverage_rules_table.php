<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('coverage_rules', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('value', 8)->nullable()->comment('Postcode area (e.g. LU) or district (e.g. LU1)');
            $table->string('centre_postcode', 10)->nullable();
            $table->decimal('centre_latitude', 9, 6)->nullable();
            $table->decimal('centre_longitude', 9, 6)->nullable();
            $table->decimal('radius_miles', 6, 2)->nullable();
            $table->string('outcome');
            $table->unsignedSmallInteger('priority')->default(0)->comment('Higher wins when several rules match');
            $table->foreignId('area_id')->nullable()->constrained()->nullOnDelete();
            $table->string('label')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();

            $table->index(['type', 'value']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coverage_rules');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('navigation_items', function (Blueprint $table) {
            $table->id();
            $table->string('location', 20);
            $table->foreignId('parent_id')->nullable()->constrained('navigation_items')->cascadeOnDelete();
            $table->string('label')->nullable()->comment('Falls back to the linked record’s name');
            $table->string('link_type', 20)->nullable()->comment('Null for headings and menu-only parents');
            $table->nullableMorphs('linkable');
            $table->string('route_name')->nullable();
            $table->string('url', 2048)->nullable();
            $table->boolean('shows_services_menu')->default(false)->comment('Children are filled from published menu services');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['location', 'parent_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('navigation_items');
    }
};

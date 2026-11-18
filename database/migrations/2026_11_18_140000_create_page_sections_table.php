<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_sections', function (Blueprint $table) {
            $table->id();
            $table->string('page', 40)->default('home');
            $table->string('type', 30);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_enabled')->default(true);
            $table->string('eyebrow')->nullable();
            $table->string('heading')->nullable();
            $table->text('intro')->nullable();
            $table->string('cta_label')->nullable()->comment('Falls back to SiteSettings cta_label');
            $table->json('items')->nullable()->comment('Process steps: [{title, body}]');
            $table->json('options')->nullable()->comment('Per-type settings, see PageSectionType::defaultOptions()');
            $table->json('draft_snapshot')->nullable()->comment('Last seeded draft text, so the seeder never overwrites edits');
            $table->timestamps();

            $table->unique(['page', 'type']);
            $table->index(['page', 'is_enabled', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_sections');
    }
};

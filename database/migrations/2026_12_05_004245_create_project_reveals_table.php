<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One X-ray Reveal pair per project. The `*_for` columns hold the
     * fingerprint each check was made against, so any change to the photos,
     * crop, alignment or pins makes the old check stale.
     */
    public function up(): void
    {
        Schema::create('project_reveals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('finished_frame')->nullable();
            $table->json('behind_frame')->nullable();
            $table->json('pins')->nullable();
            $table->string('alignment_confirmed_for', 64)->nullable();
            $table->string('pins_checked_for', 64)->nullable();
            $table->string('previewed_for', 64)->nullable();
            $table->string('published_for', 64)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_reveals');
    }
};

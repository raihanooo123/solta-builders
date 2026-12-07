<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Guarantees and protection schemes actually offered (workmanship,
     * insurance-backed, deposit protection). Hidden after `expires_at`.
     */
    public function up(): void
    {
        Schema::create('guarantees', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->string('summary', 300);
            $table->text('terms')->nullable();
            $table->unsignedSmallInteger('duration_months')->nullable();
            $table->string('provider')->nullable();
            $table->string('provider_url')->nullable();
            $table->string('reference')->nullable();
            $table->date('expires_at')->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guarantees');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-project "show budget" switch, and an optional per-service heading
     * for the "Ideas & inspiration" strip (e.g. "Ideas for your extension").
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->boolean('show_budget')->default(true)->after('budget_band');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->string('inspiration_heading')->nullable()->after('included');
        });
    }

    public function down(): void
    {
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('show_budget'));
        Schema::table('services', fn (Blueprint $table) => $table->dropColumn('inspiration_heading'));
    }
};

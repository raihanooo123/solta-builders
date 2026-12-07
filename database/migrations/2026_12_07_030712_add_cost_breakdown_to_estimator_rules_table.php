<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A typical split of the cost (label and percentage), shown with estimates.
     */
    public function up(): void
    {
        Schema::table('estimator_rules', function (Blueprint $table) {
            $table->json('cost_breakdown')->nullable()->after('extras');
        });
    }

    public function down(): void
    {
        Schema::table('estimator_rules', function (Blueprint $table) {
            $table->dropColumn('cost_breakdown');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estimator_rules', function (Blueprint $table) {
            $table->string('quantity_label')->nullable()->after('unit')->comment('e.g. "Floor area"; unit shown after it');
            $table->decimal('min_quantity', 8, 2)->nullable()->after('quantity_label');
            $table->decimal('max_quantity', 8, 2)->nullable()->after('min_quantity');
            $table->date('last_reviewed_on')->nullable()->after('notes')->comment('Rates older than 6 months block launch');
        });
    }

    public function down(): void
    {
        Schema::table('estimator_rules', function (Blueprint $table) {
            $table->dropColumn(['quantity_label', 'min_quantity', 'max_quantity', 'last_reviewed_on']);
        });
    }
};

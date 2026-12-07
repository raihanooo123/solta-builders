<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Callback requests are leads too: a `kind`, the time slot asked for,
     * and no postcode or customer type required.
     */
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('kind', 20)->default('quote')->index()->after('status');
            $table->string('callback_slot', 80)->nullable()->after('preferred_contact_method');
            $table->string('postcode', 10)->nullable()->change();
            $table->string('customer_type')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['kind', 'callback_slot']);
        });
    }
};

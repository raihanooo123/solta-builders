<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A plain-English summary for /your-protection, and whether visitors may
     * open the certificate (which also shows the policy number).
     */
    public function up(): void
    {
        Schema::table('insurance_policies', function (Blueprint $table) {
            $table->string('public_summary', 300)->nullable()->after('cover_amount');
            $table->boolean('certificate_public')->default(false)->after('show_on_site');
        });
    }

    public function down(): void
    {
        Schema::table('insurance_policies', function (Blueprint $table) {
            $table->dropColumn(['public_summary', 'certificate_public']);
        });
    }
};

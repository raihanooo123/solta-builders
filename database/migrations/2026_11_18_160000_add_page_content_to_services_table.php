<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('headline')->nullable()->after('menu_label')->comment('Page H1; falls back to the name');
            $table->text('intro')->nullable()->after('summary');
            $table->json('included')->nullable()->after('body')->comment('List of what the job includes');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['headline', 'intro', 'included']);
        });
    }
};

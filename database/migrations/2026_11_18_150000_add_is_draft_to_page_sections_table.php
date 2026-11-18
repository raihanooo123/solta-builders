<?php

use App\Models\PageSection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('page_sections', function (Blueprint $table) {
            $table->boolean('is_draft')->default(false)->after('is_enabled')
                ->comment('True while any text still matches the seeded draft (see draft_snapshot)');
        });

        // Existing sections: recalculate from their draft snapshot.
        PageSection::query()->each(fn (PageSection $section) => $section->save());
    }

    public function down(): void
    {
        Schema::table('page_sections', function (Blueprint $table) {
            $table->dropColumn('is_draft');
        });
    }
};

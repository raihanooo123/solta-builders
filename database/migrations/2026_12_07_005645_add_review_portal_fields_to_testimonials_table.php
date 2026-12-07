<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reviews submitted through an invite link: the lead they came from,
     * verification, consents, moderation and a public reply. `status`
     * replaces `is_published` (published → published, unpublished → pending).
     */
    public function up(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->foreignId('lead_id')->nullable()->after('area_id')->constrained()->nullOnDelete();
            $table->string('status')->default('pending')->after('reviewed_on')->index();
            $table->timestamp('verified_at')->nullable()->after('status');
            $table->timestamp('review_consent_at')->nullable()->after('verified_at');
            $table->timestamp('photo_consent_at')->nullable()->after('review_consent_at');
            $table->string('rejection_reason')->nullable()->after('photo_consent_at');
            $table->foreignId('moderated_by')->nullable()->after('rejection_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable()->after('moderated_by');
            $table->text('owner_response')->nullable()->after('moderated_at');
        });

        DB::table('testimonials')->update([
            'status' => DB::raw("CASE WHEN is_published = 1 THEN 'published' ELSE 'pending' END"),
        ]);

        Schema::table('testimonials', function (Blueprint $table) {
            $table->dropColumn('is_published');
        });
    }

    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->boolean('is_published')->default(true)->after('is_featured');
        });

        DB::table('testimonials')->update([
            'is_published' => DB::raw("CASE WHEN status = 'published' THEN 1 ELSE 0 END"),
        ]);

        Schema::table('testimonials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lead_id');
            $table->dropConstrainedForeignId('moderated_by');
            $table->dropColumn([
                'status', 'verified_at', 'review_consent_at', 'photo_consent_at',
                'rejection_reason', 'moderated_at', 'owner_response',
            ]);
        });
    }
};

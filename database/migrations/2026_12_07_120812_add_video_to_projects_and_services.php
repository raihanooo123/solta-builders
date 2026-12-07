<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One tap-to-play video per project and per service: an uploaded MP4 (media)
 * or a YouTube/Vimeo link, with a poster (media), title, caption and
 * transcript. Service videos may show others' work: own-work flag and credit.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['projects', 'services'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->string('video_url', 500)->nullable();
                $table->string('video_title', 160)->nullable();
                $table->string('video_caption', 500)->nullable();
                $table->text('video_transcript')->nullable();
            });
        }

        Schema::table('services', function (Blueprint $table) {
            $table->boolean('video_is_own_work')->default(true);
            $table->string('video_credit', 160)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['video_is_own_work', 'video_credit']);
        });

        foreach (['projects', 'services'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn(['video_url', 'video_title', 'video_caption', 'video_transcript']);
            });
        }
    }
};

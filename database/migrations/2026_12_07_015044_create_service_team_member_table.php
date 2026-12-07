<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The services a team member leads ("Your project team" on service pages).
     */
    public function up(): void
    {
        Schema::create('service_team_member', function (Blueprint $table) {
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_member_id')->constrained()->cascadeOnDelete();
            $table->primary(['service_id', 'team_member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_team_member');
    }
};

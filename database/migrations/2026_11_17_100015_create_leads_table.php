<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('status')->default('new')->index();
            $table->string('customer_type');
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();

            $table->string('name');
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->string('preferred_contact_method')->nullable();
            $table->string('postcode', 10);
            $table->string('address')->nullable();
            $table->string('coverage_outcome')->nullable();
            $table->foreignId('coverage_rule_id')->nullable()->constrained()->nullOnDelete();

            $table->text('description')->nullable();
            $table->string('budget_band')->nullable();
            $table->string('timeframe')->nullable();
            $table->decimal('estimate_low', 12, 2)->nullable();
            $table->decimal('estimate_high', 12, 2)->nullable();
            $table->json('estimate_inputs')->nullable();

            $table->string('landing_page')->nullable();
            $table->string('referrer')->nullable();
            $table->string('utm_source')->nullable();
            $table->string('utm_medium')->nullable();
            $table->string('utm_campaign')->nullable();
            $table->string('utm_term')->nullable();
            $table->string('utm_content')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();

            $table->timestamp('contact_consent_at')->nullable();
            $table->timestamp('marketing_consent_at')->nullable();
            $table->string('privacy_notice_version', 20)->nullable();

            $table->text('internal_notes')->nullable();
            $table->timestamp('contacted_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};

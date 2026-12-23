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
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('business_name');
            $table->string('owner_phone')->nullable();
            $table->string('shopify_domain')->nullable();
            $table->text('shopify_access_token')->nullable();
            $table->string('wa_phone_number_id')->nullable();
            $table->text('wa_permanent_token')->nullable();
            $table->string('wa_verify_token')->default('secret_123');
            $table->boolean('is_approved')->default(false);
            $table->string('plan_name')->default('basic');
            $table->timestamp('plan_expires_at')->nullable();
            $table->boolean('expiry_alert_sent')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};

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
        Schema::table('clients', function (Blueprint $table) {
            if (!Schema::hasColumn('clients', 'razorpay_order_id')) {
                $table->string('razorpay_order_id')->nullable()->after('expiry_alert_sent');
            }
            if (!Schema::hasColumn('clients', 'razorpay_payment_id')) {
                $table->string('razorpay_payment_id')->nullable()->after('razorpay_order_id');
            }
            if (!Schema::hasColumn('clients', 'payment_status')) {
                $table->string('payment_status')->default('pending')->after('razorpay_payment_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $columns = array_filter(
                ['razorpay_order_id', 'razorpay_payment_id', 'payment_status'],
                fn (string $col) => Schema::hasColumn('clients', $col)
            );

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};

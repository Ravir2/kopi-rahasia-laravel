<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('midtrans_order_id', 64)->nullable()->unique()->after('legacy_firebase_id');
            $table->string('midtrans_transaction_id', 100)->nullable()->index()->after('midtrans_order_id');
            $table->string('midtrans_payment_type', 50)->nullable()->after('midtrans_transaction_id');
            $table->string('midtrans_transaction_status', 40)->nullable()->index()->after('midtrans_payment_type');
            $table->string('midtrans_fraud_status', 40)->nullable()->after('midtrans_transaction_status');
            $table->string('midtrans_snap_token', 255)->nullable()->after('midtrans_fraud_status');
            $table->string('midtrans_redirect_url', 500)->nullable()->after('midtrans_snap_token');
            $table->decimal('midtrans_gross_amount', 12, 2)->nullable()->after('midtrans_redirect_url');
            $table->timestamp('midtrans_expired_at')->nullable()->after('midtrans_gross_amount');
            $table->json('midtrans_payload')->nullable()->after('midtrans_expired_at');
            $table->timestamp('midtrans_notified_at')->nullable()->after('midtrans_payload');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'midtrans_order_id',
                'midtrans_transaction_id',
                'midtrans_payment_type',
                'midtrans_transaction_status',
                'midtrans_fraud_status',
                'midtrans_snap_token',
                'midtrans_redirect_url',
                'midtrans_gross_amount',
                'midtrans_expired_at',
                'midtrans_payload',
                'midtrans_notified_at',
            ]);
        });
    }
};

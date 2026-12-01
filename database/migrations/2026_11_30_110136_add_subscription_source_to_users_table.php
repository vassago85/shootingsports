<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mobile in-app purchases live alongside the existing Paystack web
 * subscription. One Pro entitlement per user, but it can be sourced
 * from any of three channels; this migration records which one is
 * currently paying so refund / cancellation / support flows know
 * which API to hit.
 *
 * subscription_source: null (never Pro), 'paystack' (web card),
 * 'ios' (StoreKit), 'android' (Google Play Billing), 'manual'
 * (staff comp). Stored as a short string instead of an enum so new
 * sources (Huawei, Amazon, Samsung) don't need a migration.
 *
 * store_product_id: the SKU as it exists in App Store Connect / Play
 * Console (eg "shootingsports_pro_monthly_45"). Paystack rows store
 * the plan code here too so the field is the one stop for "what did
 * they buy".
 *
 * store_original_transaction_id: Apple's originalTransactionId /
 * Google's purchaseToken — the identifier that stays the same across
 * renewals. Used to find the user when a refund webhook fires without
 * the app-user-id, and to spot the same iCloud / Google account
 * re-subscribing on a different app install.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('subscription_source', 20)->nullable()->after('plan_cancelled_at');
            $table->string('store_product_id', 160)->nullable()->after('subscription_source');
            $table->string('store_original_transaction_id', 160)->nullable()->after('store_product_id');

            $table->index('subscription_source');
            $table->index('store_original_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['subscription_source']);
            $table->dropIndex(['store_original_transaction_id']);
            $table->dropColumn(['subscription_source', 'store_product_id', 'store_original_transaction_id']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Once-off R1 500 event unlock: a club that has not paid the ongoing
 * Club subscription can still run Paystack / on-site entries for one
 * specific event after paying this fee. The timestamp records the
 * successful charge; the reference is kept for auditing.
 *
 * Unrelated to the recurring Club plan on `organisations` — this is
 * per-event, not per-club.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->timestamp('platform_fee_paid_at')->nullable()->after('match_alerts_sent_at');
            $table->string('platform_fee_reference', 80)->nullable()->after('platform_fee_paid_at');
            $table->unsignedInteger('platform_fee_amount_cents')->nullable()->after('platform_fee_reference');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn(['platform_fee_paid_at', 'platform_fee_reference', 'platform_fee_amount_cents']);
        });
    }
};

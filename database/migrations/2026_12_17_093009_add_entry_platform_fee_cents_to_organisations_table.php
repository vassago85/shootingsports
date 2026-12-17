<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-organisation ShootingSports fee on every paid match entry, in
 * cents. Null means the default — zero — which keeps the public
 * clubs and organisers decks on 0% platform commission.
 *
 * NLR22 and its child Match Director organisations are seeded with
 * 1000 (R10). The value is read on an event's host organisation at
 * checkout and sent to Paystack as the split transaction_charge, so
 * the amount comes off the top of the subaccount payout.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organisations', function (Blueprint $table): void {
            $table->unsignedInteger('entry_platform_fee_cents')
                ->nullable()
                ->after('membership_online_payments');
        });
    }

    public function down(): void
    {
        Schema::table('organisations', function (Blueprint $table): void {
            $table->dropColumn('entry_platform_fee_cents');
        });
    }
};

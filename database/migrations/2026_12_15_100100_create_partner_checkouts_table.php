<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per card payment started from a partner site. The flow is:
 *
 *   partner POST → create row (status=pending, no paystack_reference yet)
 *   member on /pay/{token} presses Pay → initializeSplitTransaction,
 *     stamp paystack_reference (prefix ssp_). If they abandon Checkout
 *     and come back, a fresh paystack_reference replaces the old one.
 *   Paystack charge.success → mark paid, dispatch NotifyPartnerOfCheckout
 *
 * `public_token` is the 40-char unguessable value in the pay-page URL.
 * It is NEVER the partner's reference — PPRC references are enumerable
 * ("PPRC-YYYYMMDD-NNNN") and would let a scraper walk the pay pages.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_checkouts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('partner_site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payee_organisation_id')->constrained('organisations')->cascadeOnDelete();

            // Snapshot the subaccount at init time so a later change
            // to the organisation's payout account cannot silently
            // redirect a settled charge.
            $table->string('subaccount_code')->nullable();

            $table->string('partner_reference');
            $table->string('purpose');
            $table->unsignedInteger('amount_cents');
            $table->string('currency', 3)->default('ZAR');
            $table->string('email');
            $table->string('return_url');
            $table->string('description');

            $table->string('public_token', 64)->unique();
            $table->string('paystack_reference')->nullable()->unique();

            $table->string('status')->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->json('paystack_payload')->nullable();

            $table->timestamp('notified_at')->nullable();
            $table->unsignedSmallInteger('notify_attempts')->default(0);
            $table->text('last_notify_error')->nullable();

            $table->timestamps();

            $table->unique(['partner_site_id', 'partner_reference']);
            $table->index(['status', 'created_at']);
            $table->index('payee_organisation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_checkouts');
    }
};

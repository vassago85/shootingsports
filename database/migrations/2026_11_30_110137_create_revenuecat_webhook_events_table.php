<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotency log for RevenueCat webhooks. RevenueCat's own docs
 * promise at-least-once delivery, so we store the event.id of every
 * accepted payload and ignore repeats. The row is also a lightweight
 * audit trail of what we processed, which makes "did Apple's refund
 * actually land?" questions a single SELECT.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revenuecat_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('event_id', 80)->unique();
            $table->string('event_type', 40);
            $table->string('app_user_id', 160)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('environment', 20)->nullable();
            $table->string('store', 20)->nullable();
            $table->string('product_id', 160)->nullable();
            $table->timestamp('event_timestamp')->nullable();
            // Full payload for post-hoc debugging. Trimmed by the
            // webhook controller to the envelope + event members so
            // we don't balloon the row with SubscriberAttributes
            // dumps.
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['app_user_id', 'event_timestamp']);
            $table->index(['user_id', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revenuecat_webhook_events');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Change-alert idempotency log.
 *
 * One row per (event, change_hash) records that we fanned out the
 * alert for that specific set of post-change material values. A job
 * retried after a crash finds the row and does no further sends.
 *
 * The `event_change_notice_recipient` child table remembers which
 * recipient already got mail for the notice, so a chunked fan-out
 * can safely resume and will not double-mail anybody.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_change_notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('change_hash', 64);
            $table->json('diff');
            $table->timestamps();

            $table->unique(['event_id', 'change_hash']);
        });

        Schema::create('event_change_notice_recipients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_change_notice_id')
                ->constrained('event_change_notices')
                ->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('notified_at')->useCurrent();

            $table->unique(['event_change_notice_id', 'user_id'], 'event_change_notice_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_change_notice_recipients');
        Schema::dropIfExists('event_change_notices');
    }
};

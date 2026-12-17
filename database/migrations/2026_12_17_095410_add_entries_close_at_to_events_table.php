<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-event registration deadline the Match Director nominates.
 * Before this timestamp, shooters can register and pay (online or
 * cash). After it, no new registrations, no new online payments and
 * no new cash marks — the entries list is frozen so the MD can squad.
 *
 * Nullable: every match on the public decks today has no deadline,
 * and this field must not change that behaviour by default. Only the
 * matches whose MD sets a value here enforce it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->timestamp('entries_close_at')
                ->nullable()
                ->after('status')
                ->comment('MD-nominated deadline for new registrations and payments. Null = open until the event status closes it.');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn('entries_close_at');
        });
    }
};

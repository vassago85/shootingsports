<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two optional comms links the Match Director publishes for shooters
 * who have already registered and paid.
 *
 *   scoring_registration_url — link to the scoring app (Impact or
 *       equivalent) where registered shooters squad themselves.
 *
 *   whatsapp_group_url — group chat the MD shares with the match's
 *       entrants. Distinct from the existing `whatsapp_url` social
 *       link, which sits on the public event header for anyone.
 *
 * Both are nullable so no existing event has to be touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->string('scoring_registration_url', 500)
                ->nullable()
                ->after('entries_close_at')
                ->comment('Link the MD gives registered shooters to the scoring-app sign-up page.');

            $table->string('whatsapp_group_url', 500)
                ->nullable()
                ->after('scoring_registration_url')
                ->comment('Group chat the MD shares with shooters who have paid for this match. Different from the public whatsapp_url social link.');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn(['scoring_registration_url', 'whatsapp_group_url']);
        });
    }
};

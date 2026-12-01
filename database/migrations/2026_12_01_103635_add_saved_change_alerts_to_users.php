<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Opt-out flag for the "a saved event has changed" alert. Default
 * true to match the existing match-alert default. A user can flip it
 * off on /me/settings or /saved.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('emails_saved_change_alerts_enabled')
                ->default(true)
                ->after('emails_match_alerts_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('emails_saved_change_alerts_enabled');
        });
    }
};

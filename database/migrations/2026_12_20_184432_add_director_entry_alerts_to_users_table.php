<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Opt-in for match directors who want an email and a push when
 * someone enters, withdraws from, or sends a team entry for a match
 * at a club they run. Default off: the director turns it on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('director_entry_alerts_enabled')
                ->default(false)
                ->after('emails_saved_change_alerts_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('director_entry_alerts_enabled');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->timestamp('match_alerts_sent_at')->nullable()->after('last_material_change_at');
            $table->index('entry_fee_cents');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->date('last_weekly_digest_on')->nullable()->after('emails_weekly_digest_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->dropIndex(['entry_fee_cents']);
            $table->dropColumn('match_alerts_sent_at');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('last_weekly_digest_on');
        });
    }
};

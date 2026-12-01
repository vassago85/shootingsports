<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Some accrediting bodies (NATSHOOT, SA Hunters) only accept match
 * attendance that the match director has signed off on. The log row
 * itself is still owned by the shooter; these columns record which
 * manager confirmed the entry, and when.
 *
 * A manual (non-DB-linked) attendance can never be confirmed because
 * there is no event for a manager to sign.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attended_events', function (Blueprint $table): void {
            $table->timestamp('director_confirmed_at')->nullable()->after('notes');
            $table->foreignId('director_confirmed_by')->nullable()->after('director_confirmed_at')
                ->constrained('users')->nullOnDelete();

            $table->index(['user_id', 'director_confirmed_at']);
        });
    }

    public function down(): void
    {
        Schema::table('attended_events', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('director_confirmed_by');
            $table->dropColumn('director_confirmed_at');
        });
    }
};

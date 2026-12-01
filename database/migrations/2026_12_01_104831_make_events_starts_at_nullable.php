<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drafts legitimately exist with no date yet — an organiser
     * duplicating an existing event starts from a dateless draft
     * and picks a new slot before submitting for approval. The
     * publication lifecycle, not the column, guards against a
     * dateless row appearing on the public calendar.
     */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->timestampTz('starts_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->timestampTz('starts_at')->nullable(false)->change();
        });
    }
};

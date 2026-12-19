<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Club photo gallery — same shape as `venues.image_paths`. JSON array
 * of relative paths on the `media` disk. Never queried as JSON (only
 * read whole on the public club page), so no index.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organisations', function (Blueprint $table): void {
            $table->json('image_paths')->nullable()->after('logo_path');
        });
    }

    public function down(): void
    {
        Schema::table('organisations', function (Blueprint $table): void {
            $table->dropColumn('image_paths');
        });
    }
};

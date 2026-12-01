<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Track the last time a placement's creative (image / headline / body /
 * click URL) was swapped, so staff can enforce the one-change-per-month
 * rule Dirk's rate card includes on long-running bookings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('placements', function (Blueprint $table): void {
            $table->date('creative_replaced_on')->nullable()->after('image_path');
        });
    }

    public function down(): void
    {
        Schema::table('placements', function (Blueprint $table): void {
            $table->dropColumn('creative_replaced_on');
        });
    }
};

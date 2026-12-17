<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->boolean('deadcenter_support')
                ->default(false)
                ->after('platform_fee_amount_cents');
            $table->timestamp('deadcenter_support_paid_at')
                ->nullable()
                ->after('deadcenter_support');
            $table->string('deadcenter_support_reference', 80)
                ->nullable()
                ->after('deadcenter_support_paid_at');
            $table->unsignedInteger('deadcenter_support_amount_cents')
                ->nullable()
                ->after('deadcenter_support_reference');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn([
                'deadcenter_support',
                'deadcenter_support_paid_at',
                'deadcenter_support_reference',
                'deadcenter_support_amount_cents',
            ]);
        });
    }
};

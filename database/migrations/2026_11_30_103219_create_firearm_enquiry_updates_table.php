<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shooter-maintained log of SAPS firearm-enquiry updates. There is NO
 * SAPS feed — nothing on this table is ever written by an automated
 * fetch. The shooter (or a staff member acting on their behalf) records
 * what SAPS told them, and saving the row queues a reminder email so
 * the update also lands in the shooter's inbox.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('firearm_enquiry_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // DFO reference / SAPS 517 / application number — free
            // text because the formats are inconsistent across offices.
            $table->string('reference', 120)->nullable();

            // A short status (new, in_progress, approved, rejected,
            // withdrawn, other). Kept as a string so new statuses do
            // not need a migration.
            $table->string('status', 40);

            // What SAPS said / what the shooter was told.
            $table->text('body');

            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['user_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('firearm_enquiry_updates');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Human name of the person the partner is collecting payment from.
 * Shown under the amount on the pay page and forwarded to Paystack
 * as a metadata.custom_fields entry so the Paystack receipt reads
 * "Payer: Jane Smith" instead of a masked email.
 *
 * Existing rows (there are none in prod at the time of this
 * migration, this is pre-launch) get the empty string as a safe
 * default, matching how the controller validates new rows as a
 * non-empty string.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_checkouts', function (Blueprint $table): void {
            $table->string('customer_name')->default('')->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('partner_checkouts', function (Blueprint $table): void {
            $table->dropColumn('customer_name');
        });
    }
};

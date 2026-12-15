<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Partner sites that are allowed to create checkouts on this gateway
 * (PPRC first — others are opt-in and registered by staff in Filament).
 *
 * A partner signs every API call with its `signing_secret` and we sign
 * every outbound webhook with its `webhook_secret`. Both are encrypted
 * at rest; the key_id is the public handle the partner puts in the
 * X-Partner-Key header.
 *
 * `allowed_return_host` is the only host the partner's return URLs are
 * allowed to point at, so a stolen signing secret cannot be used to
 * redirect members to a lookalike site.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_sites', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->string('key_id')->unique();
            // Ciphertext is longer than the plaintext secret, so text().
            $table->text('signing_secret');
            $table->text('webhook_secret');
            $table->string('webhook_url');
            $table->string('allowed_return_host');
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_sites');
    }
};

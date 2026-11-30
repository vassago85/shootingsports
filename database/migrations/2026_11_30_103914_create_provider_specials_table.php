<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Industry listing specials. Premium (Featured-tier) providers publish
 * price-drops, new-stock lifts, and other time-bound offers here. Each
 * special can be boosted to the top of the public /specials carousel
 * for up to 72 hours — see `boosted_until`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_specials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('provider_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->text('body');
            $table->string('external_url', 2048)->nullable();
            $table->string('image_path', 2048)->nullable();

            // Lifecycle. Drafts stay hidden; publishing flips
            // published_at to now() and (for Featured providers) also
            // sets boosted_until to now()+72h unless staff override.
            $table->timestamp('published_at')->nullable();
            $table->timestamp('boosted_until')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Carousel query: boosted first, then recent published.
            $table->index(['published_at', 'boosted_until']);
            $table->index(['provider_id', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_specials');
    }
};

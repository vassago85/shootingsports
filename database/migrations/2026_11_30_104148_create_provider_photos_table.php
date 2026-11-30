<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Photo gallery for Featured-tier industry listings — the dealer's
 * shop, workshop or range. Free listings keep the single logo set by
 * `providers.logo_path`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('provider_id')->constrained()->cascadeOnDelete();
            $table->string('image_path', 2048);
            $table->string('alt', 180)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['provider_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_photos');
    }
};

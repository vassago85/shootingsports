<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extra primary roles for a supplier.
     *
     * The scalar `category` column stays as the single headline used
     * for the slug, SEO title, and breadcrumb — only one of those can
     * be the canonical identity. `primary_services` is a JSON list of
     * other ProviderCategory values the business also considers a
     * Primary offering. Everything else they do still lives in the
     * existing `services` column as a Secondary offering.
     */
    public function up(): void
    {
        Schema::table('providers', function (Blueprint $table): void {
            $table->json('primary_services')->nullable()->after('services');
        });
    }

    public function down(): void
    {
        Schema::table('providers', function (Blueprint $table): void {
            $table->dropColumn('primary_services');
        });
    }
};

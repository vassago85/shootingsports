<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Promote Gun Warrior's chassis and gunsmith work to Primary.
     *
     * Gun Warrior sells rifle chassis and runs a gunsmith workshop
     * alongside its dealer counter. The scalar `category` stays on
     * `dealer` so the existing public URL and SEO identity do not
     * move; `primary_services` picks up `chassis_stocks` and
     * `gunsmith` so the business also appears in the Primary section
     * of /suppliers/chassis-stocks and /suppliers/gunsmiths.
     *
     * Idempotent: looks up the row by slug, deduplicates the primary
     * list, and leaves other listings alone.
     */
    public function up(): void
    {
        $provider = DB::table('providers')->where('slug', 'gun-warrior')->first();

        if ($provider === null) {
            return;
        }

        $primary = collect(json_decode($provider->primary_services ?? '[]', true) ?: [])
            ->merge(['chassis_stocks', 'gunsmith'])
            ->filter(fn ($value): bool => is_string($value) && $value !== '')
            ->reject(fn (string $value): bool => $value === $provider->category)
            ->unique()
            ->values()
            ->all();

        $services = collect(json_decode($provider->services ?? '[]', true) ?: [])
            ->filter(fn ($value): bool => is_string($value) && $value !== '')
            ->reject(fn (string $value): bool => in_array($value, $primary, true) || $value === $provider->category)
            ->unique()
            ->values()
            ->all();

        DB::table('providers')->where('id', $provider->id)->update([
            'primary_services' => $primary !== [] ? json_encode($primary) : null,
            'services' => $services !== [] ? json_encode($services) : null,
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $provider = DB::table('providers')->where('slug', 'gun-warrior')->first();

        if ($provider === null) {
            return;
        }

        $primary = collect(json_decode($provider->primary_services ?? '[]', true) ?: [])
            ->reject(fn ($value): bool => in_array($value, ['chassis_stocks', 'gunsmith'], true))
            ->values()
            ->all();

        $services = collect(json_decode($provider->services ?? '[]', true) ?: [])
            ->merge(['chassis_stocks'])
            ->unique()
            ->values()
            ->all();

        DB::table('providers')->where('id', $provider->id)->update([
            'primary_services' => $primary !== [] ? json_encode($primary) : null,
            'services' => $services !== [] ? json_encode($services) : null,
            'updated_at' => now(),
        ]);
    }
};

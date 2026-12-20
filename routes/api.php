<?php

use App\Http\Controllers\Api\Partner\CheckoutController as PartnerCheckoutController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CapabilitiesController;
use App\Http\Controllers\Api\V1\DeviceTokenController;
use App\Http\Controllers\Api\V1\DisciplineController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\ManagedEnquiryController;
use App\Http\Controllers\Api\V1\ManagedEventController;
use App\Http\Controllers\Api\V1\ManagedEventEntryController;
use App\Http\Controllers\Api\V1\ManagedPlacementController;
use App\Http\Controllers\Api\V1\MapController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MeFeedController;
use App\Http\Controllers\Api\V1\MeFollowController;
use App\Http\Controllers\Api\V1\MeFollowSuggestionController;
use App\Http\Controllers\Api\V1\MeLogController;
use App\Http\Controllers\Api\V1\MobileBootstrapController;
use App\Http\Controllers\Api\V1\OrganisationController;
use App\Http\Controllers\Api\V1\ProviderController;
use App\Http\Controllers\Api\V1\SavedEventController;
use App\Http\Controllers\Api\V1\VenueController;
use Illuminate\Support\Facades\Route;

/*
 * Versioned mobile API. Discovery endpoints are public and match the
 * query string used by the web calendar so the same URL shape works
 * for both surfaces. Shooter endpoints require a Sanctum bearer
 * token issued by POST /api/v1/auth/login.
 *
 * Deliberately does NOT expose Filament desk/admin models. The web
 * Livewire and Filament panels stay on the session `web` guard and
 * are unaffected by this file.
 */
Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Auth surface. Login is throttled so credential stuffing cannot
    // simply grind against the endpoint.
    Route::post('auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('auth.login');

    Route::post('auth/logout', [AuthController::class, 'logout'])
        ->middleware('auth:sanctum')
        ->name('auth.logout');

    // One-shot config for the mobile app's cold launch: feature
    // flags, RevenueCat public SDK keys, entitlement id.
    Route::get('mobile/bootstrap', MobileBootstrapController::class)->name('mobile.bootstrap');

    // Public discovery.
    Route::get('events', [EventController::class, 'index'])->name('events.index');
    Route::get('events/{event:slug}', [EventController::class, 'show'])->name('events.show');
    Route::get('disciplines', [DisciplineController::class, 'index'])->name('disciplines.index');
    Route::get('venues', [VenueController::class, 'index'])->name('venues.index');
    Route::get('venues/{venue:slug}', [VenueController::class, 'show'])->name('venues.show');
    Route::get('organisations', [OrganisationController::class, 'index'])->name('organisations.index');
    Route::get('organisations/{organisation:slug}', [OrganisationController::class, 'show'])->name('organisations.show');
    Route::get('providers', [ProviderController::class, 'index'])->name('providers.index');
    Route::get('providers/{provider:slug}', [ProviderController::class, 'show'])->name('providers.show');
    Route::get('map', MapController::class)->name('map');

    // Shooter surface. Rate limit writes so a compromised token
    // cannot spam the pivot table.
    Route::middleware(['auth:sanctum', 'throttle:60,1'])->prefix('me')->name('me.')->group(function (): void {
        Route::get('/', [MeController::class, 'show'])->name('show');
        Route::patch('/', [MeController::class, 'update'])->name('update');

        // Mobile follows CRUD. The web Livewire FollowButton writes
        // to the same `follows` table so a follow created on either
        // surface shows up on the other.
        Route::get('follows', [MeFollowController::class, 'index'])->name('follows.index');
        Route::post('follows', [MeFollowController::class, 'store'])->name('follows.store');
        Route::delete('follows/{type}/{id}', [MeFollowController::class, 'destroy'])
            ->where(['type' => '[a-z]+', 'id' => '[0-9]+'])
            ->name('follows.destroy');

        // Personalised home — saved + followed-club/discipline-sourced
        // matches in the weekend and 30-day windows. See the controller
        // docblock for the full union logic.
        Route::get('feed', [MeFeedController::class, 'show'])->name('feed.show');

        // Discovery / onboarding helper: which clubs should I follow
        // if I shoot these sports in this province? Returns clubs with
        // upcoming matches matching the criteria, ranked by match count.
        Route::get('follow-suggestions', [MeFollowSuggestionController::class, 'show'])
            ->name('follow-suggestions.show');

        Route::get('saved-events', [SavedEventController::class, 'index'])->name('saved-events.index');
        Route::post('saved-events', [SavedEventController::class, 'store'])->name('saved-events.store');
        // Uses `{eventId}` (not `{event}`) so the app-wide slug binder in
        // AppServiceProvider does not intercept a numeric id. Mobile
        // clients receive event ids from the list resource; hitting
        // this route by slug is not supported.
        Route::delete('saved-events/{eventId}', [SavedEventController::class, 'destroy'])
            ->where('eventId', '[0-9]+')
            ->name('saved-events.destroy');

        Route::post('device-tokens', [DeviceTokenController::class, 'store'])->name('device-tokens.store');
        Route::delete('device-tokens', [DeviceTokenController::class, 'destroy'])->name('device-tokens.destroy');

        // Manage hub — the mobile Me tab reads capabilities from here
        // instead of re-deriving the clubs/shops/ranges list from a
        // dozen individual API calls.
        Route::get('capabilities', [CapabilitiesController::class, 'index'])->name('capabilities.index');

        // Light manage endpoints. Everything heavier (member register,
        // invoices, event wizard, placement edits, magazine issues)
        // stays on the desk website.
        Route::get('events', [ManagedEventController::class, 'index'])->name('events.index');
        Route::patch('events/{eventId}/status', [ManagedEventController::class, 'updateStatus'])
            ->where('eventId', '[0-9]+')
            ->name('events.status');
        Route::get('events/{eventId}/entries', [ManagedEventEntryController::class, 'index'])
            ->where('eventId', '[0-9]+')
            ->name('events.entries');
        Route::post('events/{eventId}/entries/{entryId}/attendance', [ManagedEventEntryController::class, 'confirmAttendance'])
            ->where(['eventId' => '[0-9]+', 'entryId' => '[0-9]+'])
            ->name('events.entries.attendance');

        Route::get('enquiries', [ManagedEnquiryController::class, 'index'])->name('enquiries.index');
        Route::post('enquiries/{enquiryId}/read', [ManagedEnquiryController::class, 'markRead'])
            ->where('enquiryId', '[0-9]+')
            ->name('enquiries.read');

        // Read-only mirror of the web /me/log page. Exports (CSV, SAPS
        // dedicated PDF) stay on the website for now — they are
        // Pro-gated and session-authed, which the bearer-token API
        // shape doesn't wrap yet.
        Route::get('log', [MeLogController::class, 'index'])->name('log.index');

        Route::get('placements', [ManagedPlacementController::class, 'index'])->name('placements.index');
    });
});

/*
 * Partner gateway. A completely separate surface from the shooter
 * mobile API: HMAC-signed server-to-server calls from PPRC (and future
 * partners) that let them create card checkouts on this site.
 *
 * See docs/superpowers/specs/2026-12-15-pprc-partner-payments-design.md.
 */
Route::prefix('partner/v1')
    ->middleware(['partner.signed', 'throttle:60,1'])
    ->name('api.partner.v1.')
    ->group(function (): void {
        Route::post('checkouts', [PartnerCheckoutController::class, 'store'])
            ->name('checkouts.store');

        Route::get('checkouts/{reference}', [PartnerCheckoutController::class, 'show'])
            ->where('reference', '[A-Za-z0-9._-]{1,120}')
            ->name('checkouts.show');
    });

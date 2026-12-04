<?php

use App\Enums\OrganisationUserRole;

it('restricts payout management to the club admin role', function () {
    expect(OrganisationUserRole::canManagePayouts())->toBe([OrganisationUserRole::Admin]);
});

it('does not include match directors, editors or secretaries in payout management', function () {
    $roles = OrganisationUserRole::canManagePayouts();

    expect($roles)->not->toContain(OrganisationUserRole::MatchDirector)
        ->and($roles)->not->toContain(OrganisationUserRole::Editor)
        ->and($roles)->not->toContain(OrganisationUserRole::Secretary);
});

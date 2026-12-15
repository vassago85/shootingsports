<?php

use App\Enums\PayoutDocumentType;
use App\Models\OrganisationPayoutAccount;

/*
 * Paystack rejects the subaccount with "Account Number should be a
 * numeric string" if even a single space slips into the bank account
 * number, so the model's saving hook strips any non-digit character.
 * SA ID numbers get the same treatment; CIPC business registrations
 * are kept verbatim because the canonical format contains slashes
 * ("2012/123456/07").
 */

it('strips spaces and dashes from an account number before saving', function () {
    $account = OrganisationPayoutAccount::factory()->create([
        'account_number' => '62 1234 5678',
    ]);

    expect($account->fresh()->account_number)->toBe('6212345678')
        ->and($account->fresh()->account_last_four)->toBe('5678');
});

it('strips non-digits when the account number is updated', function () {
    $account = OrganisationPayoutAccount::factory()->create([
        'account_number' => '0123456789',
    ]);

    $account->update(['account_number' => '62-1234-0817']);

    expect($account->fresh()->account_number)->toBe('6212340817')
        ->and($account->fresh()->account_last_four)->toBe('0817');
});

it('strips non-digits from an SA ID document number', function () {
    $account = OrganisationPayoutAccount::factory()->create([
        'document_type' => PayoutDocumentType::IdentityNumber,
        'document_number' => '920101 1234 089',
    ]);

    expect($account->fresh()->document_number)->toBe('9201011234089');
});

it('leaves a CIPC business registration number verbatim', function () {
    $account = OrganisationPayoutAccount::factory()->create([
        'document_type' => PayoutDocumentType::BusinessRegistrationNumber,
        'document_number' => '2012/123456/07',
    ]);

    expect($account->fresh()->document_number)->toBe('2012/123456/07');
});

it('does not touch the account number when the field is not dirty', function () {
    $account = OrganisationPayoutAccount::factory()->create([
        'account_number' => '0123456789',
    ]);

    $account->update(['account_holder_name' => 'Renamed Account Holder']);

    expect($account->fresh()->account_number)->toBe('0123456789')
        ->and($account->fresh()->account_last_four)->toBe('6789');
});

it('produces the edit placeholder with the masked last four digits', function () {
    $account = OrganisationPayoutAccount::factory()->create([
        'account_number' => '6212340817',
    ]);

    expect($account->accountNumberEditPlaceholder())
        ->toContain('••••0817')
        ->toContain('Leave blank');

    expect($account->documentNumberEditPlaceholder())
        ->toContain('Saved')
        ->toContain('Leave blank');
});

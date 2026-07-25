<?php

declare(strict_types=1);

use App\Models\KycVerification;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('approving a kyc dossier uses an in-app confirmation dialog, not the browser\'s native one', function () {
    // Regression guard: wire:confirm triggers window.confirm(), an unstyled native browser
    // dialog that breaks visual consistency with the rest of the app.
    $user = User::factory()->create();
    $user->givePermissionTo('kyc.review');
    $kycVerification = KycVerification::factory()->pending()->create();

    $response = $this->actingAs($user)->get(route('kyc.index'));

    $response->assertDontSee('wire:confirm', false);
    $response->assertSee('$wire.approve(', false);
    $response->assertSee($kycVerification->id);
});

test('a staff member can load the kyc review queue over HTTP', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('kyc.review');

    $this->actingAs($user)->get(route('kyc.index'))->assertSuccessful();
});

test('a user without kyc.review is forbidden from the kyc queue over HTTP', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('kyc.index'))->assertForbidden();
});

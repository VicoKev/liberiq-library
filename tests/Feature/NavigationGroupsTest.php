<?php

declare(strict_types=1);

use App\Models\KycVerification;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a member sees no staff navigation groups', function () {
    $member = subscribedMember();

    $response = $this->actingAs($member)->get(route('dashboard'));

    $response->assertDontSee(__('Circulation'));
    $response->assertDontSee(__('Membres'));
    $response->assertDontSee(__('Administration'));
});

test('a super admin sees every navigation group', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');

    $response = $this->actingAs($admin)->get(route('dashboard'));

    $response->assertSee(__('Circulation'));
    $response->assertSee(__('Membres'));
    $response->assertSee(__('Catalogue'));
    $response->assertSee(__('Administration'));
});

test('a member sees the kyc and subscription self-service links', function () {
    $member = User::factory()->create();

    $response = $this->actingAs($member)->get(route('dashboard'));

    $response->assertSee(__("Vérification d'identité"));
    $response->assertSee(__('Mon abonnement'));
});

test('a super admin does not see the kyc and subscription self-service links', function () {
    // Regression guard: those links exist to onboard members so they can borrow — showing them
    // to the Super Admin, who bypasses every permission check, is a confusing inconsistency.
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');

    $response = $this->actingAs($admin)->get(route('dashboard'));

    $response->assertDontSee(__("Vérification d'identité"));
    $response->assertDontSee(__('Mon abonnement'));
});

test('a librarian sees the circulation and catalogue groups', function () {
    $librarian = User::factory()->create();
    $librarian->assignRole('Bibliothécaire');

    $response = $this->actingAs($librarian)->get(route('dashboard'));

    $response->assertSee(__('Circulation'));
    $response->assertSee(__('Catalogue'));
});

test('the KYC nav item shows a badge with the pending count', function () {
    $librarian = User::factory()->create();
    $librarian->assignRole('Bibliothécaire');

    KycVerification::factory()->pending()->count(3)->create();
    KycVerification::factory()->create();

    $response = $this->actingAs($librarian)->get(route('dashboard'));

    $response->assertSeeInOrder([__('Vérifications KYC'), '3']);
});

test('the KYC nav item shows no badge when nothing is pending', function () {
    $librarian = User::factory()->create();
    $librarian->assignRole('Bibliothécaire');

    $response = $this->actingAs($librarian)->get(route('dashboard'));

    $response->assertSee(__('Vérifications KYC'));
    expect(App\Support\StaffAlertCounts::pendingKyc())->toBe(0);
});

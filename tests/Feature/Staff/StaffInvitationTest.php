<?php

declare(strict_types=1);

use App\Actions\Staff\AcceptStaffInvitationAction;
use App\Enums\UserStatus;
use App\Exceptions\Staff\InvitationInvalidException;
use App\Livewire\Staff\AcceptInvitation;
use App\Livewire\Staff\Index;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Notifications\StaffInvitationNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a user without staff.manage cannot invite a staff member', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('staff.view');

    Livewire::actingAs($user)
        ->test(Index::class)
        ->set('inviteEmail', 'new-hire@example.com')
        ->set('inviteRole', "Agent d'accueil")
        ->call('invite')
        ->assertForbidden();
});

test('a user with staff.manage can invite a staff member and an email is sent', function () {
    Notification::fake();

    $admin = User::factory()->create();
    $admin->givePermissionTo('staff.view', 'staff.manage');

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->set('inviteEmail', 'new-hire@example.com')
        ->set('inviteRole', "Agent d'accueil")
        ->call('invite')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('staff_invitations', [
        'email' => 'new-hire@example.com',
        'role' => "Agent d'accueil",
    ]);

    Notification::assertSentOnDemand(StaffInvitationNotification::class);
});

test('the Super Admin role cannot be selected when inviting', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo('staff.view', 'staff.manage');

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->set('inviteEmail', 'new-hire@example.com')
        ->set('inviteRole', 'Super Admin')
        ->call('invite')
        ->assertHasErrors(['inviteRole']);
});

test('inviting an email that already has an account fails', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo('staff.view', 'staff.manage');

    $existing = User::factory()->create(['email' => 'taken@example.com']);

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->set('inviteEmail', $existing->email)
        ->set('inviteRole', "Agent d'accueil")
        ->call('invite')
        ->assertHasErrors(['email']);
});

test('a user with staff.manage can cancel a pending invitation', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo('staff.view', 'staff.manage');

    $invitation = StaffInvitation::factory()->create();

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->call('cancelInvitation', $invitation->id);

    $this->assertDatabaseMissing('staff_invitations', ['id' => $invitation->id]);
});

test('a valid invitation can be accepted and activates the account with the invited role', function () {
    $invitation = StaffInvitation::factory()->create(['email' => 'new-hire@example.com', 'role' => "Agent d'accueil"]);
    $token = 'raw-test-token';
    $invitation->update(['token' => StaffInvitation::hashToken($token)]);

    Livewire::test(AcceptInvitation::class, ['staffInvitation' => $invitation])
        ->set('token', $token)
        ->set('firstName', 'Ada')
        ->set('lastName', 'Lovelace')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123')
        ->call('accept')
        ->assertRedirect(route('dashboard'));

    $user = User::query()->where('email', 'new-hire@example.com')->sole();

    expect($user->hasRole("Agent d'accueil"))->toBeTrue();
    expect($user->status)->toBe(UserStatus::ACTIVE);
    expect($invitation->fresh()->accepted_at)->not->toBeNull();
    $this->assertAuthenticatedAs($user);
});

test('the accept action throws for an invalid token', function () {
    $invitation = StaffInvitation::factory()->create();

    app(AcceptStaffInvitationAction::class)->execute($invitation, 'wrong-token', [
        'first_name' => 'Ada',
        'last_name' => 'Lovelace',
        'password' => 'password123',
    ]);
})->throws(InvitationInvalidException::class);

test('the accept action throws for an expired invitation even with the right token', function () {
    $token = 'raw-test-token';
    $invitation = StaffInvitation::factory()->expired()->create([
        'token' => StaffInvitation::hashToken($token),
    ]);

    app(AcceptStaffInvitationAction::class)->execute($invitation, $token, [
        'first_name' => 'Ada',
        'last_name' => 'Lovelace',
        'password' => 'password123',
    ]);
})->throws(InvitationInvalidException::class);

test('the accept action throws for an already accepted invitation', function () {
    $token = 'raw-test-token';
    $invitation = StaffInvitation::factory()->accepted()->create([
        'token' => StaffInvitation::hashToken($token),
    ]);

    app(AcceptStaffInvitationAction::class)->execute($invitation, $token, [
        'first_name' => 'Ada',
        'last_name' => 'Lovelace',
        'password' => 'password123',
    ]);
})->throws(InvitationInvalidException::class);

test('the invitation page shows the form for a valid invitation link', function () {
    $token = 'raw-test-token';
    $invitation = StaffInvitation::factory()->create([
        'token' => StaffInvitation::hashToken($token),
    ]);

    $url = route('staff-invitations.accept', ['staffInvitation' => $invitation, 'token' => $token]);

    $this->get($url)
        ->assertSuccessful()
        ->assertSee(__('Activer mon compte'))
        ->assertDontSee(__('Invitation invalide'));
});

test('the invitation page shows an invalid message for a wrong token', function () {
    $invitation = StaffInvitation::factory()->create();

    $url = route('staff-invitations.accept', ['staffInvitation' => $invitation, 'token' => 'wrong-token']);

    $this->get($url)
        ->assertSuccessful()
        ->assertSee(__('Invitation invalide'))
        ->assertDontSee(__('Activer mon compte'));
});

test('the invitation page shows an invalid message for an expired invitation', function () {
    $token = 'raw-test-token';
    $invitation = StaffInvitation::factory()->expired()->create([
        'token' => StaffInvitation::hashToken($token),
    ]);

    $url = route('staff-invitations.accept', ['staffInvitation' => $invitation, 'token' => $token]);

    $this->get($url)
        ->assertSuccessful()
        ->assertSee(__('Invitation invalide'));
});

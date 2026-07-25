<?php

declare(strict_types=1);

use App\Actions\Memberships\SubscribeToPlanAction;
use App\Enums\SubscriptionStatus;
use App\Exceptions\Memberships\SubscriptionNotAllowedException;
use App\Livewire\Subscriptions\Show;
use App\Models\MembershipPlan;
use App\Models\User;
use Livewire\Livewire;

test('a member can subscribe to an active plan', function () {
    $user = User::factory()->create();
    $plan = MembershipPlan::factory()->create(['duration_days' => 365]);

    $subscription = app(SubscribeToPlanAction::class)->execute($user, $plan);

    expect($subscription->status)->toBe(SubscriptionStatus::ACTIVE);
    expect($subscription->membership_plan_id)->toBe($plan->id);
    expect($subscription->ends_at->isSameDay(now()->addDays(365)))->toBeTrue();
});

test('a member cannot subscribe to an inactive plan', function () {
    $user = User::factory()->create();
    $plan = MembershipPlan::factory()->create(['is_active' => false]);

    app(SubscribeToPlanAction::class)->execute($user, $plan);
})->throws(SubscriptionNotAllowedException::class);

test('a member cannot subscribe twice while already active', function () {
    $member = subscribedMember();
    $plan = MembershipPlan::factory()->create();

    app(SubscribeToPlanAction::class)->execute($member, $plan);
})->throws(SubscriptionNotAllowedException::class);

test('a member can subscribe from the subscription page', function () {
    $user = User::factory()->create();
    $plan = MembershipPlan::factory()->create();

    Livewire::actingAs($user)
        ->test(Show::class)
        ->call('subscribe', $plan->id)
        ->assertHasNoErrors();

    expect($user->activeSubscription())->not->toBeNull();
});

test('the subscription page renders over HTTP', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('subscription.index'))->assertSuccessful();
});

<?php

declare(strict_types=1);

use App\Actions\Penalties\PayPenaltyAction;
use App\Actions\Penalties\WaivePenaltyAction;
use App\Enums\PenaltyStatus;
use App\Exceptions\Penalties\PenaltyAlreadyProcessedException;
use App\Models\Penalty;
use App\Models\User;

test('a pending penalty can be paid', function () {
    $penalty = Penalty::factory()->create();

    $paid = app(PayPenaltyAction::class)->execute($penalty);

    expect($paid->status)->toBe(PenaltyStatus::PAID);
    expect($paid->paid_at)->not->toBeNull();
});

test('an already paid penalty cannot be paid again', function () {
    $penalty = Penalty::factory()->paid()->create();

    app(PayPenaltyAction::class)->execute($penalty);
})->throws(PenaltyAlreadyProcessedException::class);

test('a pending penalty can be waived with a reason', function () {
    $staff = User::factory()->create();
    $penalty = Penalty::factory()->create();

    $waived = app(WaivePenaltyAction::class)->execute($penalty, $staff, 'Erreur de facturation');

    expect($waived->status)->toBe(PenaltyStatus::WAIVED);
    expect($waived->waived_by)->toBe($staff->id);
    expect($waived->waived_reason)->toBe('Erreur de facturation');
});

test('an already waived penalty cannot be waived again', function () {
    $staff = User::factory()->create();
    $penalty = Penalty::factory()->waived()->create();

    app(WaivePenaltyAction::class)->execute($penalty, $staff, 'Nouvelle raison');
})->throws(PenaltyAlreadyProcessedException::class);

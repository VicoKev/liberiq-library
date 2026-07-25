<?php

declare(strict_types=1);

use App\Actions\Reports\ExportAccountingToCsvAction;
use App\Livewire\Reports\Index;
use App\Models\MembershipPlan;
use App\Models\Penalty;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('the export action streams a CSV with paid penalties and subscriptions', function () {
    $member = User::factory()->create(['first_name' => 'Alice', 'last_name' => 'Martin']);
    Penalty::factory()->paid()->for($member)->create(['amount' => 900]);

    $plan = MembershipPlan::factory()->create(['name' => 'Formule Standard', 'price' => 5000]);
    Subscription::factory()->for($member)->for($plan, 'membershipPlan')->create();

    $response = (new ExportAccountingToCsvAction)->execute(null, null);

    ob_start();
    $response->sendContent();
    $csv = ob_get_clean();

    expect($csv)->toContain('Alice Martin')
        ->toContain('900.00')
        ->toContain('Formule Standard')
        ->toContain('5000.00');
});

test('the export excludes pending and waived penalties', function () {
    $member = User::factory()->create();
    Penalty::factory()->for($member)->create(['amount' => 300]);
    Penalty::factory()->waived()->for($member)->create(['amount' => 600]);

    $response = (new ExportAccountingToCsvAction)->execute(null, null);

    ob_start();
    $response->sendContent();
    $csv = ob_get_clean();

    expect($csv)->not->toContain('300.00')
        ->not->toContain('600.00');
});

test('the export respects the date range', function () {
    $member = User::factory()->create(['first_name' => 'Bruno', 'last_name' => 'Kone']);
    $insideRange = Penalty::factory()->paid()->for($member)->create(['amount' => 400]);
    $insideRange->update(['paid_at' => now()->subDays(5)]);

    $outsideRange = Penalty::factory()->paid()->for($member)->create(['amount' => 800]);
    $outsideRange->update(['paid_at' => now()->subMonths(3)]);

    $response = (new ExportAccountingToCsvAction)->execute(now()->subDays(10), now());

    ob_start();
    $response->sendContent();
    $csv = ob_get_clean();

    expect($csv)->toContain('400.00')
        ->not->toContain('800.00');
});

test('a user without penalties.manage does not see the accounting export', function () {
    $staff = User::factory()->create();
    $staff->givePermissionTo('reports.view');

    Livewire::actingAs($staff)
        ->test(Index::class)
        ->assertDontSee(__('Export comptable'));
});

test('a user with penalties.manage can trigger the accounting export', function () {
    $staff = User::factory()->create();
    $staff->givePermissionTo('reports.view', 'penalties.manage');

    Livewire::actingAs($staff)
        ->test(Index::class)
        ->assertSee(__('Export comptable'))
        ->call('exportAccounting')
        ->assertHasNoErrors();
});

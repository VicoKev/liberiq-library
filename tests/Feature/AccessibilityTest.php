<?php

declare(strict_types=1);

use App\Actions\Circulation\CreateBorrowingAction;
use App\Livewire\Branches\Index as BranchesIndex;
use App\Livewire\Kyc\Submit as KycSubmit;
use App\Models\Book;
use App\Models\Copy;
use App\Models\Quartier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('the app layout has a skip link and a labelled main landmark', function () {
    $user = User::factory()->create();
    $user->assignRole('Super Admin');

    $html = $this->actingAs($user)->get(route('dashboard'))->getContent();

    expect($html)->toContain('href="#main-content"')
        ->toContain('id="main-content"');
});

test('the active nav link carries aria-current', function () {
    $user = User::factory()->create();
    $user->assignRole('Super Admin');

    $html = $this->actingAs($user)->get(route('dashboard'))->getContent();

    preg_match('/<a[^>]*href="'.preg_quote(route('dashboard'), '/').'"[^>]*>/', $html, $match);
    expect($match[0] ?? '')->toContain('aria-current="page"');
});

test('a modal renders with dialog semantics and a focus trap', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('branches.view', 'branches.manage');
    Quartier::factory()->create();

    $html = Livewire::actingAs($user)->test(BranchesIndex::class)->call('create')->html();

    expect($html)->toContain('role="dialog"')
        ->toContain('aria-modal="true"')
        ->toContain('x-trap.inert.noscroll')
        ->toContain('aria-labelledby="modal-title-showModal"');
});

test('the wishlist toggle button exposes its pressed state', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');
    $book = Book::factory()->create();

    $html = $this->actingAs($user)->get(route('books.show', $book))->getContent();

    expect($html)->toContain('aria-pressed="false"');
});

test('the review star rating is exposed as a labelled radiogroup', function () {
    $member = subscribedMember();
    $member->givePermissionTo('books.view');
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();
    app(CreateBorrowingAction::class)->execute($member, $copy, $staff);

    $html = $this->actingAs($member)->get(route('books.show', $copy->book))->getContent();

    expect($html)->toContain('role="radiogroup"')
        ->toContain('aria-labelledby="rating-label"');
});

test('the kyc document drop-zone is keyboard operable', function () {
    $member = User::factory()->create();

    $html = Livewire::actingAs($member)->test(KycSubmit::class)->html();

    expect(mb_substr_count($html, 'role="button"'))->toBeGreaterThanOrEqual(3);
    expect(mb_substr_count($html, 'tabindex="0"'))->toBeGreaterThanOrEqual(3);
});

test('toasts are announced via an aria-live region', function () {
    $user = User::factory()->create();
    $user->assignRole('Super Admin');

    $html = $this->actingAs($user)->get(route('dashboard'))->getContent();

    expect($html)->toContain('aria-live="polite"');
});

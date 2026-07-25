<?php

declare(strict_types=1);

use App\Actions\Reports\ExportReportsToPdfAction;
use App\Livewire\Reports\Index;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Copy;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('the export action streams a PDF containing the statistics', function () {
    $book = Book::factory()->create(['title' => 'Notre-Dame de Paris']);
    $copy = Copy::factory()->for($book)->create();
    Borrowing::factory()->for($copy)->create();

    $overview = app(Index::class)->getOverviewProperty();

    $response = (new ExportReportsToPdfAction)->execute($overview);

    expect($response->headers->get('Content-Type'))->toContain('application/pdf')
        ->and($response->headers->get('Content-Disposition'))->toContain('statistiques-');
});

test('a user without reports.view cannot access the statistics page to export it', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->assertForbidden();
});

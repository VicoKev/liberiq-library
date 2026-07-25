<?php

declare(strict_types=1);

use App\Actions\Books\ExportBooksToCsvAction;
use App\Livewire\Books\Index;
use App\Models\Book;
use App\Models\Copy;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('the export action streams a CSV containing the catalog', function () {
    $book = Book::factory()->create(['title' => 'Les Misérables']);
    Copy::factory()->for($book)->create();

    $response = (new ExportBooksToCsvAction)->execute(Book::query());

    ob_start();
    $response->sendContent();
    $csv = ob_get_clean();

    expect($response->headers->get('Content-Type'))->toContain('text/csv')
        ->and($csv)->toContain('Les Misérables');
});

test('a user without books.view cannot access the catalog page to export it', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->assertForbidden();
});

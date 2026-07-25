<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use App\Models\User;
use App\Notifications\BookImportCompletedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

final class ImportBooksJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param  array<int, array<string, string>>  $rows
     */
    public function __construct(
        private readonly array $rows,
        private readonly User $importedBy,
    ) {}

    public function handle(): void
    {
        $importedCount = 0;
        $errors = [];

        foreach ($this->rows as $index => $row) {
            $lineNumber = $index + 2;

            try {
                $this->importRow($row);
                $importedCount++;
            } catch (Throwable $exception) {
                $errors[] = __('Ligne :line : :message', ['line' => (string) $lineNumber, 'message' => $exception->getMessage()]);
            }
        }

        $this->importedBy->notify(new BookImportCompletedNotification($importedCount, $errors));
    }

    public function failed(?Throwable $exception): void
    {
        report($exception);
    }

    /**
     * @param  array<string, string>  $row
     */
    private function importRow(array $row): void
    {
        $title = mb_trim($row['title'] ?? '');
        $authorFirstName = mb_trim($row['author_first_name'] ?? '');
        $authorLastName = mb_trim($row['author_last_name'] ?? '');
        $categoryName = mb_trim($row['category'] ?? '');

        if ($title === '' || $authorFirstName === '' || $authorLastName === '' || $categoryName === '') {
            throw new InvalidArgumentException(__('titre, auteur et catégorie sont obligatoires.'));
        }

        $author = Author::query()->firstOrCreate(
            ['first_name' => $authorFirstName, 'last_name' => $authorLastName],
            ['slug' => Str::slug("{$authorFirstName}-{$authorLastName}").'-'.Str::lower(Str::random(6))],
        );

        $category = Category::query()->firstOrCreate(
            ['name' => $categoryName],
            ['slug' => Str::slug($categoryName)],
        );

        $publisherName = mb_trim($row['publisher'] ?? '');
        $publisher = $publisherName !== ''
            ? Publisher::query()->firstOrCreate(['name' => $publisherName], ['slug' => Str::slug($publisherName)])
            : null;

        $slug = Str::slug($title);

        if (Book::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(6));
        }

        Book::query()->create([
            'author_id' => $author->id,
            'category_id' => $category->id,
            'publisher_id' => $publisher?->id,
            'title' => $title,
            'slug' => $slug,
            'isbn' => ($row['isbn'] ?? '') !== '' ? mb_trim($row['isbn']) : null,
            'description' => ($row['description'] ?? '') !== '' ? mb_trim($row['description']) : null,
            'publication_year' => ($row['publication_year'] ?? '') !== '' ? (int) $row['publication_year'] : null,
            'language' => ($row['language'] ?? '') !== '' ? mb_trim($row['language']) : 'fr',
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Books;

use App\Models\Book;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportBooksToCsvAction
{
    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Book>  $query
     */
    public function execute($query): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="catalogue-'.now()->format('Y-m-d').'.csv"',
        ];

        $columns = ['Titre', 'ISBN', 'Auteur', 'Catégorie', 'Éditeur', 'Collection', 'Année', 'Langue', 'Total exemplaires', 'Exemplaires disponibles'];

        return Response::streamDownload(function () use ($query, $columns) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $columns);

            $query->with(['author', 'category', 'publisher', 'collection'])
                ->chunk(200, function ($books) use ($handle) {
                    foreach ($books as $book) {
                        fputcsv($handle, [
                            $book->title,
                            $book->isbn,
                            "{$book->author->first_name} {$book->author->last_name}",
                            $book->category->name,
                            $book->publisher?->name,
                            $book->collection?->name,
                            $book->publication_year,
                            $book->language,
                            $book->total_copies,
                            $book->available_copies,
                        ]);
                    }
                });

            fclose($handle);
        }, 'catalogue-'.now()->format('Y-m-d').'.csv', $headers);
    }
}

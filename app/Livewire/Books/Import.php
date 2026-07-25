<?php

declare(strict_types=1);

namespace App\Livewire\Books;

use App\Jobs\ImportBooksJob;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app', ['title' => 'Importer le catalogue', 'header' => 'Importer le catalogue'])]
final class Import extends Component
{
    use WithFileUploads;

    private const REQUIRED_COLUMNS = ['title', 'author_first_name', 'author_last_name', 'category'];

    public $csvFile = null;

    public function mount(): void
    {
        $this->authorize('books.manage');
    }

    public function import(): void
    {
        $this->validate(['csvFile' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);

        $handle = fopen($this->csvFile->getRealPath(), 'r');
        $header = fgetcsv($handle);

        if ($header === false) {
            fclose($handle);
            $this->addError('csvFile', __('Le fichier CSV est vide.'));

            return;
        }

        $header = array_map(fn ($column) => mb_strtolower(mb_trim((string) $column)), $header);
        $missing = array_diff(self::REQUIRED_COLUMNS, $header);

        if ($missing !== []) {
            fclose($handle);
            $this->addError('csvFile', __('Colonnes manquantes : :columns', ['columns' => implode(', ', $missing)]));

            return;
        }

        $rows = [];

        while (($line = fgetcsv($handle)) !== false) {
            $rows[] = array_combine($header, array_pad($line, count($header), ''));
        }

        fclose($handle);

        ImportBooksJob::dispatch($rows, Auth::user());

        $this->dispatch('toast', message: __(':count ligne(s) reçue(s). Vous recevrez une notification une fois l\'import terminé.', ['count' => (string) count($rows)]), type: 'success');
        $this->redirectRoute('books.index', navigate: true);
    }

    public function downloadTemplate(): StreamedResponse
    {
        $columns = [...self::REQUIRED_COLUMNS, 'isbn', 'publisher', 'publication_year', 'language', 'description'];
        $example = ['Les Misérables', 'Victor', 'Hugo', 'Roman', '9782253096337', 'Le Livre de Poche', '1862', 'fr', ''];

        return Response::streamDownload(function () use ($columns, $example) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $columns);
            fputcsv($handle, $example);
            fclose($handle);
        }, 'modele-import-catalogue.csv', ['Content-Type' => 'text/csv']);
    }

    public function render(): View
    {
        return view('livewire.books.import');
    }
}

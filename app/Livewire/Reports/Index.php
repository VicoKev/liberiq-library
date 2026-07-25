<?php

declare(strict_types=1);

namespace App\Livewire\Reports;

use App\Actions\Reports\ExportAccountingToCsvAction;
use App\Actions\Reports\ExportReportsToPdfAction;
use App\Enums\BorrowingStatus;
use App\Enums\CopyStatus;
use App\Enums\PenaltyType;
use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Branch;
use App\Models\Penalty;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app', ['title' => 'Statistiques', 'header' => 'Statistiques'])]
final class Index extends Component
{
    public string $accountingFrom = '';

    public string $accountingTo = '';

    public function mount(): void
    {
        $this->authorize('reports.view');

        $this->accountingFrom = now()->startOfMonth()->format('Y-m-d');
        $this->accountingTo = now()->format('Y-m-d');
    }

    /**
     * @return array<string, mixed>
     */
    public function getOverviewProperty(): array
    {
        // config('cache.serializable_classes') is false by default (Laravel refuses to unserialize
        // any PHP object from the cache table, to close off gadget-chain deserialization attacks) —
        // so this closure's result must be plain arrays/scalars only, never Collection or stdClass
        // instances, or every cache hit comes back as __PHP_Incomplete_Class and crashes the page.
        $overview = Cache::flexible('reports.overview', [900, 1800], fn () => [
            'total_borrowings' => Borrowing::query()->count(),
            'active_borrowings' => Borrowing::query()->active()->count(),
            'overdue_rate' => $this->overdueRate(),
            'top_books' => $this->topBooks(),
            'top_categories' => $this->topCategories(),
            'top_borrowers' => $this->topBorrowers(),
            'branch_occupancy' => $this->branchOccupancy(),
            'branch_stats' => $this->branchStats(),
            'monthly_trend' => $this->monthlyTrend(),
        ]);

        foreach (['top_books', 'top_categories', 'top_borrowers', 'branch_occupancy', 'branch_stats', 'monthly_trend'] as $key) {
            $overview[$key] = collect($overview[$key]);
        }

        return $overview;
    }

    public function exportPdf(ExportReportsToPdfAction $exportReportsToPdf): Response
    {
        return $exportReportsToPdf->execute($this->getOverviewProperty());
    }

    public function exportAccounting(ExportAccountingToCsvAction $exportAccountingToCsv): StreamedResponse
    {
        $this->validate([
            'accountingFrom' => ['nullable', 'date'],
            'accountingTo' => ['nullable', 'date', 'after_or_equal:accountingFrom'],
        ]);

        $from = $this->accountingFrom ? Carbon::parse($this->accountingFrom)->startOfDay() : null;
        $to = $this->accountingTo ? Carbon::parse($this->accountingTo)->endOfDay() : null;

        return $exportAccountingToCsv->execute($from, $to);
    }

    public function render(): View
    {
        return view('livewire.reports.index');
    }

    private function overdueRate(): float
    {
        $total = Borrowing::query()->count();

        if ($total === 0) {
            return 0.0;
        }

        $lateEver = Borrowing::query()->where('status', BorrowingStatus::OVERDUE)->count()
            + Penalty::query()->where('type', PenaltyType::LATE_RETURN)->count();

        return round($lateEver / $total * 100, 1);
    }

    /**
     * @return array<int, array{title: string, total: int}>
     */
    private function topBooks(): array
    {
        return Book::query()
            ->withCount('borrowings')
            ->orderByDesc('borrowings_count')
            ->limit(5)
            ->get(['id', 'title', 'author_id'])
            ->map(fn (Book $book) => [
                'title' => $book->title,
                'total' => $book->borrowings_count,
            ])
            ->all();
    }

    /**
     * @return array<int, array{name: string, total: int}>
     */
    private function topCategories(): array
    {
        return DB::table('borrowings')
            ->join('copies', 'copies.id', '=', 'borrowings.copy_id')
            ->join('books', 'books.id', '=', 'copies.book_id')
            ->join('categories', 'categories.id', '=', 'books.category_id')
            ->selectRaw('categories.name as name, count(*) as total')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($row) => ['name' => $row->name, 'total' => $row->total])
            ->all();
    }

    /**
     * @return array<int, array{name: string, total: int}>
     */
    private function topBorrowers(): array
    {
        return DB::table('borrowings')
            ->join('users', 'users.id', '=', 'borrowings.user_id')
            ->select('users.first_name', 'users.last_name', DB::raw('count(*) as total'))
            ->groupBy('users.id', 'users.first_name', 'users.last_name')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'name' => "{$row->first_name} {$row->last_name}",
                'total' => $row->total,
            ])
            ->all();
    }

    /**
     * @return array<int, array{label: string, total: int}>
     */
    private function monthlyTrend(): array
    {
        $start = now()->subMonths(5)->startOfMonth();

        $borrowedMonths = Borrowing::query()
            ->where('borrowed_at', '>=', $start)
            ->get(['borrowed_at'])
            ->map(fn (Borrowing $borrowing) => $borrowing->borrowed_at->format('Y-m'));

        return collect(range(0, 5))
            ->map(fn (int $offset) => $start->copy()->addMonths($offset))
            ->map(fn ($month) => [
                'label' => mb_convert_case($month->translatedFormat('M Y'), MB_CASE_TITLE),
                'total' => $borrowedMonths->filter(fn (string $key) => $key === $month->format('Y-m'))->count(),
            ])
            ->all();
    }

    /**
     * @return array<int, array{name: string, total_copies: int, borrowed_copies: int}>
     */
    private function branchOccupancy(): array
    {
        return Branch::query()
            ->withCount([
                'copies',
                'copies as borrowed_copies_count' => fn ($query) => $query->where('status', CopyStatus::BORROWED),
            ])
            ->orderByDesc('copies_count')
            ->get(['id', 'name'])
            ->map(fn (Branch $branch) => [
                'name' => $branch->name,
                'total_copies' => $branch->copies_count,
                'borrowed_copies' => $branch->borrowed_copies_count,
            ])
            ->all();
    }

    /**
     * @return array<int, array{name: string, total_copies: int, available_copies: int, overdue_borrowings: int, pending_reservations: int}>
     */
    private function branchStats(): array
    {
        return Branch::query()
            ->withCount([
                'copies',
                'copies as available_copies_count' => fn ($query) => $query->where('status', CopyStatus::AVAILABLE),
                'borrowings as overdue_borrowings_count' => fn ($query) => $query->where('status', BorrowingStatus::OVERDUE),
                'reservations as pending_reservations_count' => fn ($query) => $query->where('status', ReservationStatus::PENDING),
            ])
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Branch $branch) => [
                'name' => $branch->name,
                'total_copies' => $branch->copies_count,
                'available_copies' => $branch->available_copies_count,
                'overdue_borrowings' => $branch->overdue_borrowings_count,
                'pending_reservations' => $branch->pending_reservations_count,
            ])
            ->all();
    }
}

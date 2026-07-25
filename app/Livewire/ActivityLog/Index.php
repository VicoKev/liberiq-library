<?php

declare(strict_types=1);

namespace App\Livewire\ActivityLog;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

#[Layout('components.layouts.app', ['title' => "Journal d'activité", 'header' => "Journal d'activité"])]
final class Index extends Component
{
    use WithPagination;

    private const SUBJECT_TYPES = [
        \App\Models\Book::class => 'Ouvrages',
        \App\Models\Copy::class => 'Exemplaires',
        \App\Models\Borrowing::class => 'Emprunts',
        \App\Models\Reservation::class => 'Réservations',
        \App\Models\Penalty::class => 'Pénalités',
        \App\Models\KycVerification::class => 'Vérifications KYC',
        \App\Models\Branch::class => 'Succursales',
        \App\Models\MembershipPlan::class => "Formules d'abonnement",
        \App\Models\User::class => 'Utilisateurs',
    ];

    public string $subjectType = '';

    public string $search = '';

    public function mount(): void
    {
        $this->authorize('audit.view');
    }

    public function updatedSubjectType(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return array<string, string>
     */
    public function getSubjectTypesProperty(): array
    {
        return self::SUBJECT_TYPES;
    }

    public function render(): View
    {
        return view('livewire.activity-log.index', [
            'activities' => $this->activities(),
        ]);
    }

    private function activities(): LengthAwarePaginator
    {
        return Activity::query()
            ->with(['causer', 'subject'])
            ->when($this->subjectType, fn ($query) => $query->where('subject_type', $this->subjectType))
            ->when($this->search, fn ($query) => $query->where('description', 'like', "%{$this->search}%"))
            ->latest()
            ->paginate(20);
    }
}

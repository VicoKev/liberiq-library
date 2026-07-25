<?php

declare(strict_types=1);

namespace App\Livewire\MembershipPlans;

use App\Models\MembershipPlan;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => "Formules d'abonnement", 'header' => "Formules d'abonnement"])]
final class Index extends Component
{
    public bool $showModal = false;

    public ?string $editingId = null;

    public string $name = '';

    public string $description = '';

    public int $max_simultaneous_borrowings = 3;

    public int $loan_duration_days = 21;

    public string $price = '0';

    public int $duration_days = 365;

    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorize('memberships.manage');
    }

    public function create(): void
    {
        $this->reset(['editingId', 'name', 'description']);
        $this->max_simultaneous_borrowings = 3;
        $this->loan_duration_days = 21;
        $this->price = '0';
        $this->duration_days = 365;
        $this->is_active = true;
        $this->showModal = true;
    }

    public function edit(string $planId): void
    {
        $plan = MembershipPlan::query()->findOrFail($planId);

        $this->editingId = $plan->id;
        $this->name = $plan->name;
        $this->description = (string) $plan->description;
        $this->max_simultaneous_borrowings = $plan->max_simultaneous_borrowings;
        $this->loan_duration_days = $plan->loan_duration_days;
        $this->price = (string) $plan->price;
        $this->duration_days = $plan->duration_days;
        $this->is_active = $plan->is_active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'max_simultaneous_borrowings' => ['required', 'integer', 'min:1'],
            'loan_duration_days' => ['required', 'integer', 'min:1'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'is_active' => ['boolean'],
        ]);

        $validated['description'] = $validated['description'] ?: null;
        $validated['slug'] = $this->uniqueSlug($validated['name']);

        if ($this->editingId) {
            MembershipPlan::query()->findOrFail($this->editingId)->update($validated);
        } else {
            MembershipPlan::query()->create($validated);
        }

        $this->showModal = false;
        $this->dispatch('toast', message: __('Formule enregistrée.'), type: 'success');
    }

    public function render(): View
    {
        return view('livewire.membership-plans.index', [
            'plans' => MembershipPlan::query()->orderBy('name')->paginate(10),
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name);

        $exists = MembershipPlan::query()
            ->where('slug', $slug)
            ->when($this->editingId, fn ($query) => $query->whereKeyNot($this->editingId))
            ->exists();

        return $exists ? $slug.'-'.Str::lower(Str::random(6)) : $slug;
    }
}

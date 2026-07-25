<?php

declare(strict_types=1);

namespace App\Livewire\Branches;

use App\Livewire\Concerns\SelectsLocation;
use App\Models\Branch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Succursales', 'header' => 'Succursales'])]
final class Index extends Component
{
    use SelectsLocation, WithPagination;

    public bool $showModal = false;

    public ?string $editingId = null;

    public string $name = '';

    public string $code = '';

    public string $address = '';

    public string $phone = '';

    public string $email = '';

    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorize('viewAny', Branch::class);
    }

    public function create(): void
    {
        $this->authorize('create', Branch::class);

        $this->reset([
            'editingId', 'name', 'code', 'address', 'phone', 'email',
            'departement_id', 'commune_id', 'arrondissement_id', 'quartier_id', 'latitude', 'longitude',
        ]);
        $this->is_active = true;
        $this->showModal = true;
    }

    public function edit(string $branchId): void
    {
        $branch = Branch::query()->with('quartier.arrondissement.commune')->findOrFail($branchId);
        $this->authorize('update', $branch);

        $this->editingId = $branch->id;
        $this->name = $branch->name;
        $this->code = $branch->code;
        $this->address = (string) $branch->address;
        $this->phone = (string) $branch->phone;
        $this->email = (string) $branch->email;
        $this->is_active = $branch->is_active;
        $this->latitude = (float) $branch->latitude;
        $this->longitude = (float) $branch->longitude;
        $this->fillLocationFrom($branch->quartier);
        $this->showModal = true;
    }

    public function save(): void
    {
        $branch = $this->editingId ? Branch::query()->findOrFail($this->editingId) : null;

        $this->authorize($branch ? 'update' : 'create', $branch ?? Branch::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('branches', 'code')->ignore($branch?->id)],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'is_active' => ['boolean'],
            ...$this->locationValidationRules(),
        ]);

        $branchData = Arr::only($validated, [
            'name', 'code', 'address', 'quartier_id', 'latitude', 'longitude', 'phone', 'email', 'is_active',
        ]);

        if ($branch) {
            $branch->update($branchData);
        } else {
            Branch::query()->create($branchData);
        }

        $this->showModal = false;
        $this->dispatch('toast', message: __('Succursale enregistrée.'), type: 'success');
    }

    public function delete(string $branchId): void
    {
        $branch = Branch::query()->findOrFail($branchId);
        $this->authorize('delete', $branch);

        $branch->delete();
        $this->dispatch('toast', message: __('Succursale archivée.'), type: 'success');
    }

    public function render(): View
    {
        return view('livewire.branches.index', [
            'branches' => $this->branches(),
        ]);
    }

    private function branches(): LengthAwarePaginator
    {
        return Branch::query()->with('quartier.arrondissement.commune')->orderBy('name')->paginate(10);
    }
}

<?php

declare(strict_types=1);

namespace App\Livewire\Staff;

use App\Actions\Staff\InviteStaffMemberAction;
use App\Models\Branch;
use App\Models\Role;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Personnel', 'header' => 'Personnel'])]
final class Index extends Component
{
    use WithPagination;

    private const string PROTECTED_ROLE = 'Super Admin';

    public ?string $editingId = null;

    public bool $showModal = false;

    public bool $showInviteModal = false;

    public string $inviteEmail = '';

    public string $inviteRole = '';

    /** @var array<int, string> */
    public array $selectedRoles = [];

    /** @var array<int, string> */
    public array $selectedBranches = [];

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function invite(): void
    {
        $this->authorize('create', User::class);

        $this->validate([
            'inviteEmail' => ['required', 'string', 'email', 'max:255'],
            'inviteRole' => ['required', 'string', 'in:'.$this->getAssignableRolesProperty()->pluck('name')->implode(',')],
        ]);

        app(InviteStaffMemberAction::class)->execute($this->inviteEmail, $this->inviteRole, auth()->user());

        $this->reset(['inviteEmail', 'inviteRole', 'showInviteModal']);
        $this->dispatch('toast', message: __('Invitation envoyée.'), type: 'success');
    }

    public function cancelInvitation(string $invitationId): void
    {
        $this->authorize('create', User::class);

        StaffInvitation::query()->whereKey($invitationId)->delete();

        $this->dispatch('toast', message: __('Invitation annulée.'), type: 'success');
    }

    public function edit(string $userId): void
    {
        $user = User::query()->findOrFail($userId);
        $this->authorize('manageRoles', $user);

        $this->editingId = $user->id;
        $this->selectedRoles = $user->roles->pluck('name')->all();
        $this->selectedBranches = $user->branches->pluck('id')->all();
        $this->showModal = true;
    }

    public function save(): void
    {
        $user = User::query()->findOrFail($this->editingId);
        $this->authorize('manageRoles', $user);

        $this->validate([
            'selectedRoles' => ['array'],
            'selectedRoles.*' => ['string'],
            'selectedBranches' => ['array'],
            'selectedBranches.*' => ['uuid', 'exists:branches,id'],
        ]);

        $user->syncRoles($this->selectedRoles);
        $user->branches()->sync($this->selectedBranches);

        $this->showModal = false;
        $this->dispatch('toast', message: __('Personnel mis à jour.'), type: 'success');
    }

    /**
     * @return Collection<int, Role>
     */
    public function getRolesProperty(): Collection
    {
        return Role::query()->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Branch>
     */
    public function getBranchesProperty(): Collection
    {
        return Branch::query()->active()->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Role>
     */
    public function getAssignableRolesProperty(): Collection
    {
        return Role::query()->where('name', '!=', self::PROTECTED_ROLE)->orderBy('name')->get();
    }

    /**
     * @return Collection<int, StaffInvitation>
     */
    public function getPendingInvitationsProperty(): Collection
    {
        return StaffInvitation::query()->pending()->with('invitedBy')->latest()->get();
    }

    public function render(): View
    {
        return view('livewire.staff.index', [
            'users' => $this->users(),
        ]);
    }

    private function users(): LengthAwarePaginator
    {
        return User::query()
            ->with(['roles', 'branches'])
            ->orderBy('first_name')
            ->paginate(10);
    }
}

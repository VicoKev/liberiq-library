<?php

declare(strict_types=1);

namespace App\Livewire\Subscriptions;

use App\Actions\Memberships\SubscribeToPlanAction;
use App\Exceptions\Memberships\SubscriptionNotAllowedException;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Mon abonnement', 'header' => 'Mon abonnement'])]
final class Show extends Component
{
    public function mount(): void
    {
        $this->authorize('create', Subscription::class);
    }

    public function subscribe(string $planId, SubscribeToPlanAction $subscribeToPlan): void
    {
        $plan = MembershipPlan::query()->findOrFail($planId);

        try {
            $subscribeToPlan->execute(Auth::user(), $plan);
            $this->dispatch('toast', message: __('Votre abonnement est actif.'), type: 'success');
        } catch (SubscriptionNotAllowedException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');
        }
    }

    public function getActiveSubscriptionProperty(): ?Subscription
    {
        return Auth::user()->activeSubscription();
    }

    /**
     * @return Collection<int, MembershipPlan>
     */
    public function getPlansProperty(): Collection
    {
        return MembershipPlan::query()->active()->orderBy('price')->get();
    }

    public function render(): View
    {
        return view('livewire.subscriptions.show');
    }
}

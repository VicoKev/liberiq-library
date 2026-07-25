<?php

declare(strict_types=1);

namespace App\Livewire\Kyc;

use App\Actions\Kyc\ApproveKycAction;
use App\Actions\Kyc\RejectKycAction;
use App\Exceptions\Kyc\KycReviewException;
use App\Models\KycVerification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Vérifications KYC', 'header' => 'Vérifications KYC'])]
final class Index extends Component
{
    use WithPagination;

    public ?string $rejectingId = null;

    public string $rejectionReason = '';

    public function mount(): void
    {
        $this->authorize('kyc.review');
    }

    public function approve(string $kycId, ApproveKycAction $approveKyc): void
    {
        $kycVerification = KycVerification::query()->findOrFail($kycId);

        try {
            $approveKyc->execute($kycVerification, Auth::user());
            $this->dispatch('toast', message: __('Dossier approuvé.'), type: 'success');
        } catch (KycReviewException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');
        }
    }

    public function startRejecting(string $kycId): void
    {
        $this->rejectingId = $kycId;
        $this->rejectionReason = '';
    }

    public function confirmReject(RejectKycAction $rejectKyc): void
    {
        $this->validate(['rejectionReason' => ['required', 'string', 'min:5']]);

        $kycVerification = KycVerification::query()->findOrFail($this->rejectingId);

        try {
            $rejectKyc->execute($kycVerification, Auth::user(), $this->rejectionReason);
            $this->dispatch('toast', message: __('Dossier rejeté.'), type: 'success');
            $this->reset(['rejectingId', 'rejectionReason']);
        } catch (KycReviewException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');
        }
    }

    public function render(): View
    {
        return view('livewire.kyc.index', [
            'kycVerifications' => $this->kycVerifications(),
        ]);
    }

    private function kycVerifications(): LengthAwarePaginator
    {
        return KycVerification::query()
            ->with('user')
            ->pending()
            ->oldest()
            ->paginate(10);
    }
}

<?php

declare(strict_types=1);

namespace App\Livewire\Kyc;

use App\Actions\Kyc\SubmitKycVerificationAction;
use App\Exceptions\Kyc\KycSubmissionException;
use App\Models\KycVerification;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app', ['title' => "Vérification d'identité", 'header' => "Vérification d'identité"])]
final class Submit extends Component
{
    use WithFileUploads;

    public $idFront = null;

    public $idBack = null;

    public $selfie = null;

    public function mount(): void
    {
        $this->authorize('create', KycVerification::class);
    }

    public function submit(SubmitKycVerificationAction $submitKycVerification): void
    {
        $this->validate([
            'idFront' => ['required', 'image', 'max:4096'],
            'idBack' => ['required', 'image', 'max:4096'],
            'selfie' => ['required', 'image', 'max:4096'],
        ]);

        try {
            $submitKycVerification->execute(Auth::user(), $this->idFront, $this->idBack, $this->selfie);
        } catch (KycSubmissionException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $this->reset(['idFront', 'idBack', 'selfie']);
        $this->dispatch('toast', message: __('Votre dossier a été envoyé et sera examiné par le personnel.'), type: 'success');
    }

    public function getKycVerificationProperty(): ?KycVerification
    {
        return Auth::user()->kycVerification;
    }

    public function render(): View
    {
        return view('livewire.kyc.submit');
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Reports;

use App\Enums\PenaltyStatus;
use App\Models\Penalty;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportAccountingToCsvAction
{
    public function execute(?CarbonInterface $from, ?CarbonInterface $to): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="comptabilite-'.now()->format('Y-m-d').'.csv"',
        ];

        $rows = $this->penaltyRows($from, $to)
            ->concat($this->subscriptionRows($from, $to))
            ->sortByDesc('date')
            ->values();

        return Response::streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Type', 'Membre', 'Description', 'Montant']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['date']->format('Y-m-d'),
                    $row['type'],
                    $row['member'],
                    $row['description'],
                    number_format($row['amount'], 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, 'comptabilite-'.now()->format('Y-m-d').'.csv', $headers);
    }

    /**
     * @return Collection<int, array{date: CarbonImmutable, type: string, member: non-falsy-string, description: string, amount: float}>
     */
    private function penaltyRows(?CarbonInterface $from, ?CarbonInterface $to): Collection
    {
        return Penalty::query()
            ->where('status', PenaltyStatus::PAID)
            ->whereNotNull('paid_at')
            ->when($from, fn ($query) => $query->where('paid_at', '>=', $from))
            ->when($to, fn ($query) => $query->where('paid_at', '<=', $to))
            ->with('user')
            ->get()
            ->map(fn (Penalty $penalty) => [
                'date' => $penalty->paid_at ?? CarbonImmutable::now(),
                'type' => (string) __('Pénalité'),
                'member' => "{$penalty->user->first_name} {$penalty->user->last_name}",
                'description' => $penalty->type->label(),
                'amount' => (float) $penalty->amount,
            ]);
    }

    /**
     * @return Collection<int, array{date: CarbonImmutable, type: string, member: non-falsy-string, description: string, amount: float}>
     */
    private function subscriptionRows(?CarbonInterface $from, ?CarbonInterface $to): Collection
    {
        return Subscription::query()
            ->when($from, fn ($query) => $query->where('starts_at', '>=', $from))
            ->when($to, fn ($query) => $query->where('starts_at', '<=', $to))
            ->with(['user', 'membershipPlan'])
            ->get()
            ->map(fn (Subscription $subscription) => [
                'date' => $subscription->starts_at,
                'type' => (string) __('Abonnement'),
                'member' => "{$subscription->user->first_name} {$subscription->user->last_name}",
                'description' => $subscription->membershipPlan->name,
                'amount' => (float) $subscription->membershipPlan->price,
            ]);
    }
}

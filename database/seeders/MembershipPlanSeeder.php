<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\MembershipPlan;
use Illuminate\Database\Seeder;

final class MembershipPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Standard',
                'slug' => 'standard',
                'description' => 'Formule par défaut : 3 emprunts simultanés, prêt de 21 jours.',
                'max_simultaneous_borrowings' => 3,
                'loan_duration_days' => 21,
                'price' => 0,
                'duration_days' => 365,
                'is_active' => true,
            ],
            [
                'name' => 'Étudiant',
                'slug' => 'etudiant',
                'description' => 'Formule étudiante : 5 emprunts simultanés, prêt de 30 jours.',
                'max_simultaneous_borrowings' => 5,
                'loan_duration_days' => 30,
                'price' => 0,
                'duration_days' => 365,
                'is_active' => true,
            ],
        ];

        foreach ($plans as $plan) {
            MembershipPlan::query()->firstOrCreate(
                ['slug' => $plan['slug']],
                $plan,
            );
        }
    }
}

<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\MembershipPlan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DecoupageTerritorialBeninSeeder::class);
        $this->call(RolePermissionSeeder::class);
        $this->call(MembershipPlanSeeder::class);

        $user = User::factory()->create([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test@example.com',
        ]);

        $user->assignRole('Super Admin');

        Subscription::query()->create([
            'user_id' => $user->id,
            'membership_plan_id' => MembershipPlan::query()->where('slug', 'standard')->sole()->id,
            'starts_at' => now(),
            'ends_at' => now()->addYear(),
        ]);
    }
}

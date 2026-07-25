<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

final class RegisterUserAction
{
    public function __construct(private readonly GenerateOtpCodeAction $generateOtpCode) {}

    /**
     * @param  array{first_name: string, last_name: string, email: string, password: string, country_code?: string|null, phone?: string|null, home_branch_id?: string|null}  $data
     */
    public function execute(array $data): User
    {
        $user = User::create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'country_code' => $data['country_code'] ?? null,
            'phone' => $data['phone'] ?? null,
            'home_branch_id' => $data['home_branch_id'] ?? null,
            'status' => UserStatus::INACTIVE,
        ]);

        $this->generateOtpCode->execute($user);

        return $user;
    }
}

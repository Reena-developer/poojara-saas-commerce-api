<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name'              => fake()->name(),
            'email'             => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password'          => Hash::make('Test@1234'),
            'remember_token'    => Str::random(10),
            'role'              => Role::CUSTOMER->value,
            'tenant_id'         => null,
            'merchant_status'   => null,
            'phone'             => null,
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => Role::ADMIN->value]);
    }

    public function merchant(): static
    {
        return $this->state([
            'role'            => Role::MERCHANT->value,
            'merchant_status' => 'pending',
        ]);
    }

    public function approvedMerchant(): static
    {
        return $this->state([
            'role'            => Role::MERCHANT->value,
            'merchant_status' => 'approved',
        ]);
    }

    public function customer(): static
    {
        return $this->state(['role' => Role::CUSTOMER->value]);
    }
}
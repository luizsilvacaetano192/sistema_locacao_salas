<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
final class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        $cpf = '52998224725';

        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('Password123!'),
            'role' => UserRole::Customer,
            'cpf' => $cpf,
            'cpf_hash' => hash('sha256', $cpf.fake()->unique()->uuid()),
            'phone' => '41999999999',
            'address' => [
                'street' => fake()->streetName(), 'number' => '100', 'complement' => null,
                'district' => 'Centro', 'city' => 'Curitiba', 'state' => 'PR', 'postal_code' => '80000-000',
            ],
            'clinic_name' => 'Clínica '.fake()->lastName(),
        ];
    }

    public function admin(): self
    {
        return $this->state(fn (): array => ['role' => UserRole::Admin]);
    }
}

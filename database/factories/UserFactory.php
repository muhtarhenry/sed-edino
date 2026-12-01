<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => strtolower(fake()->unique()->userName()).'@gmail.com',
            'peran' => User::SPESIALIS,
            'aktif' => true,
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(['peran' => User::SUPER_ADMIN, 'tema_id' => null]);
    }
}

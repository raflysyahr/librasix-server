<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = \App\Modules\User\Models\User::class;

    public function definition(): array
    {
        return [
            'username'                => $this->faker->unique()->userName(),
            'name'                    => $this->faker->name(),
            'email'                   => $this->faker->unique()->safeEmail(),
            'email_verified_at'       => now(),
            'password'                => bcrypt('password'),
            'role'                    => 'user',
            'avatar'                  => null,
            'phone'                   => '081234567890',
            'address'                 => $this->faker->address(),
            'is_active'               => true,
            'phone_verified'          => false,
            'phone_verify_code'       => null,
            'phone_verify_expires_at' => null,
            'remember_token'          => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => 'admin']);
    }

    public function phoneVerified(): static
    {
        return $this->state(['phone_verified' => true]);
    }

    public function unverifiedEmail(): static
    {
        return $this->state(['email_verified_at' => null]);
    }
}

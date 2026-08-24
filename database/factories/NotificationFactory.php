<?php

namespace Database\Factories;

use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class NotificationFactory extends Factory
{
    protected $model = \App\Modules\User\Models\Notification::class;

    public function definition(): array
    {
        return [
            'user_id'    => User::factory(),
            'title'      => $this->faker->sentence(4),
            'message'    => $this->faker->paragraph(),
            'type'       => $this->faker->randomElement(['info', 'success', 'warning', 'error']),
            'icon'       => 'bell',
            'is_read'    => false,
            'action_url' => null,
        ];
    }

    public function read(): static
    {
        return $this->state(['is_read' => true]);
    }
}

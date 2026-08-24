<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AuthorFactory extends Factory
{
    protected $model = \App\Modules\Catalog\Models\Author::class;

    public function definition(): array
    {
        return [
            'name'  => $this->faker->name(),
            'bio'   => $this->faker->paragraph(),
            'photo' => null,
        ];
    }
}

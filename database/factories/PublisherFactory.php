<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class PublisherFactory extends Factory
{
    protected $model = \App\Modules\Catalog\Models\Publisher::class;

    public function definition(): array
    {
        return [
            'name'    => $this->faker->company(),
            'city'    => $this->faker->city(),
            'website' => $this->faker->url(),
        ];
    }
}

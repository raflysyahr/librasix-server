<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CategoryFactory extends Factory
{
    protected $model = \App\Modules\Catalog\Models\Category::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->word();

        return [
            'name'        => ucfirst($name),
            'slug'        => Str::slug($name),
            'color'       => $this->faker->hexColor(),
            'description' => $this->faker->sentence(),
        ];
    }
}

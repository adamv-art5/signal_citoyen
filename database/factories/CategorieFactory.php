<?php

namespace Database\Factories;

use App\Models\Categorie;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CategorieFactory extends Factory
{
    public function definition(): array
    {
        $nom = fake()->unique()->words(2, true);

        return [
            'nom'         => $nom,
            'slug'        => Str::slug($nom) . '-' . fake()->unique()->numberBetween(1, 99999),
            'description' => fake()->sentence(),
            'actif'       => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['actif' => false]);
    }
}

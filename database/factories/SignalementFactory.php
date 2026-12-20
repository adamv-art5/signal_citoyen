<?php

namespace Database\Factories;

use App\Models\Categorie;
use App\Models\Signalement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SignalementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id'      => User::factory(),
            'categorie_id' => Categorie::factory(),
            'titre'        => fake()->sentence(4),
            'description'  => fake()->paragraph(),
            'adresse'      => fake()->streetAddress(),
            'statut'       => 'en_attente',
            'priorite'     => 'moyenne',
        ];
    }

    public function statut(string $statut): static
    {
        return $this->state(fn () => ['statut' => $statut]);
    }
}

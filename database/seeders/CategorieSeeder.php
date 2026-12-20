<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Categorie;

class CategorieSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['nom' => 'Voirie', 'slug' => 'voirie', 'description' => 'Routes et trottoirs', 'actif' => true],
            ['nom' => 'Éclairage', 'slug' => 'eclairage', 'description' => 'Lampadaires publics', 'actif' => true],
            ['nom' => 'Déchets', 'slug' => 'dechets', 'description' => 'Propreté urbaine', 'actif' => true],
            ['nom' => 'Eau', 'slug' => 'eau', 'description' => 'Fuites et assainissement', 'actif' => true],
            ['nom' => 'Espaces verts', 'slug' => 'espaces-verts', 'description' => 'Parcs et jardins', 'actif' => true],
            ['nom' => 'Mobilier urbain', 'slug' => 'mobilier-urbain', 'description' => 'Bancs, abribus', 'actif' => true],
        ];

        foreach ($categories as $cat) {
            Categorie::create($cat);
        }
    }
}
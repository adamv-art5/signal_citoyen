<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Signalement;
use App\Models\User;
use App\Models\Categorie;

class SignalementSeeder extends Seeder
{
    public function run(): void
    {
        $citoyen = User::role('citoyen')->first();

        if (!$citoyen) {
            $this->command->error('Aucun citoyen trouvé. Lance UserSeeder d\'abord.');
            return;
        }

        $categories = Categorie::all();

        if ($categories->isEmpty()) {
            $this->command->error('Aucune catégorie trouvée. Lance CategorieSeeder d\'abord.');
            return;
        }

        $quartiers = [
            ['Maarif',         33.5833, -7.6350],
            ['Ain Diab',       33.5900, -7.6750],
            ['Hay Hassani',    33.5530, -7.6600],
            ['Sidi Maarouf',   33.5360, -7.6420],
            ['Oasis',          33.5560, -7.6180],
            ['Gauthier',       33.5900, -7.6290],
            ['Bourgogne',      33.5950, -7.6100],
            ['Anfa',           33.5950, -7.6500],
            ['Roches Noires',  33.5990, -7.5850],
            ['Aïn Sebaâ',      33.6150, -7.5350],
        ];

        $titres = [
            'Voirie'          => ['Nid-de-poule dangereux', 'Trottoir effondré', 'Chaussée dégradée'],
            'Éclairage'       => ['Lampadaire en panne', 'Rue plongée dans le noir', 'Éclairage qui clignote'],
            'Déchets'         => ['Dépôt sauvage de déchets', 'Poubelle débordante', 'Bac à ordures cassé'],
            'Eau'             => ['Fuite d\'eau sur la chaussée', 'Regard d\'égout bouché', 'Canalisation cassée'],
            'Espaces verts'   => ['Arbre dangereux à élaguer', 'Pelouse du parc abîmée', 'Jardin public non entretenu'],
            'Mobilier urbain' => ['Banc public cassé', 'Abribus vandalisé', 'Panneau de signalisation tordu'],
        ];

        $statuts = ['en_attente', 'en_attente', 'en_cours', 'en_cours', 'en_cours', 'resolu', 'resolu', 'resolu', 'rejete'];

        for ($i = 1; $i <= 24; $i++) {
            [$quartier, $lat, $lng] = $quartiers[array_rand($quartiers)];
            $categorie = $categories->random();
            $liste = $titres[$categorie->nom] ?? ['Problème signalé'];

            $signalement = Signalement::create([
                'user_id'      => $citoyen->id,
                'categorie_id' => $categorie->id,
                'titre'        => $liste[array_rand($liste)],
                'description'  => 'Signalement de test n°' . $i . ' dans le quartier ' . $quartier . '.',
                'adresse'      => 'Quartier ' . $quartier . ', Casablanca',
                'latitude'     => round($lat + mt_rand(-40, 40) / 10000, 7),
                'longitude'    => round($lng + mt_rand(-40, 40) / 10000, 7),
                'statut'       => $statuts[array_rand($statuts)],
                'priorite'     => ['basse', 'moyenne', 'haute'][array_rand(['basse', 'moyenne', 'haute'])],
            ]);

            $signalement->forceFill(['created_at' => now()->subDays(mt_rand(0, 30))])->save();
        }
    }
}

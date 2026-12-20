<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Models\Signalement;

class PublicController extends Controller
{
    public function home()
    {
        $stats = [
            'total'    => Signalement::count(),
            'resolus'  => Signalement::where('statut', 'resolu')->count(),
            'en_cours' => Signalement::where('statut', 'en_cours')->count(),
        ];

        $categories = Categorie::where('actif', true)->orderBy('nom')->get(['id', 'nom']);

        return view('welcome', compact('stats', 'categories'));
    }

    public function about()
    {
        $team = [
            ['nom' => 'Soulaiman Dahbass',         'role' => 'Espace citoyen',          'mission' => 'Création et suivi des signalements par les habitants.'],
            ['nom' => 'Adam Abahou',              'role' => 'Espace agent',            'mission' => 'Prise en charge et traitement des signalements.'],
            ['nom' => 'Abderrazaq Lagzouli',           'role' => 'Administration',          'mission' => 'Utilisateurs, catégories, statistiques et journaux.'],
            ['nom' => 'Fadleallah Jabbar', 'role' => 'Carte & pages publiques', 'mission' => 'Carte interactive, design et pages publiques.'],
        ];

        return view('about', compact('team'));
    }

    public function map()
    {
        $detailUrl = auth()->check() && auth()->user()->hasRole('admin')
            ? url('/admin/signalements')
            : url('/signalements');

        return view('carte', compact('detailUrl'));
    }
}

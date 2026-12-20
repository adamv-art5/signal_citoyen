<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Signalement;
use Illuminate\Http\JsonResponse;

class SignalementMapController extends Controller
{
    public function index(): JsonResponse
    {
        $signalements = Signalement::with('categorie:id,nom')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->latest()
            ->get()
            ->map(fn (Signalement $s) => [
                'id'        => $s->id,
                'titre'     => $s->titre,
                'statut'    => $s->statut,
                'latitude'  => $s->latitude,
                'longitude' => $s->longitude,
                'categorie' => $s->categorie?->nom,
                'adresse'   => $s->adresse,
                'date'      => $s->created_at?->toIso8601String(),
            ]);

        return response()->json($signalements);
    }
}

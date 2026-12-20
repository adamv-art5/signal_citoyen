<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Signalement extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'categorie_id',
        'titre',
        'description',
        'adresse',
        'latitude',
        'longitude',
        'photo_path',
        'statut',
        'priorite',
        'motif_rejet',
        'resolved_at',
        'valide_at',
    ];

    protected $casts = [
        'latitude'  => 'float',
        'longitude' => 'float',
    ];

    const TRANSITIONS = [
        'en_attente' => ['en_cours'],
        'en_cours'   => ['resolu', 'rejete'],
        'resolu'     => [],
        'rejete'     => [],
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function categorie()
    {
        return $this->belongsTo(Categorie::class);
    }

    public function commentaires()
    {
        return $this->hasMany(Commentaire::class);
    }

    public function historique()
    {
        return $this->hasMany(HistoriqueStatut::class)->latest();
    }

    public function piecesJointes()
    {
        return $this->hasMany(PieceJointe::class);
    }

    public function aUneLocalisation()
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function peutTransitionnerVers($nouveauStatut)
    {
        return in_array($nouveauStatut, self::TRANSITIONS[$this->statut] ?? []);
    }
}
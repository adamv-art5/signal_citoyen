<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoriqueStatut extends Model
{
    use HasFactory;

    protected $table = 'historique_statuts';

    protected $fillable = [
        'signalement_id',
        'user_id',
        'ancien_statut',
        'nouveau_statut',
        'commentaire',
    ];

    public function signalement()
    {
        return $this->belongsTo(Signalement::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PieceJointe extends Model
{
    use HasFactory;

    protected $table = 'pieces_jointes';

    protected $fillable = [
        'signalement_id',
        'type',
        'fichier_path',
    ];

    public function signalement()
    {
        return $this->belongsTo(Signalement::class);
    }
}
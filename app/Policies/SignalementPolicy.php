<?php

namespace App\Policies;

use App\Models\Signalement;
use App\Models\User;

class SignalementPolicy
{
    public function update(User $user, Signalement $signalement): bool
    {
        return $this->estProprietaireModifiable($user, $signalement);
    }

    public function delete(User $user, Signalement $signalement): bool
    {
        return $user->hasRole('admin')
            || $this->estProprietaireModifiable($user, $signalement);
    }

    private function estProprietaireModifiable(User $user, Signalement $signalement): bool
    {
        return $signalement->user_id === $user->id
            && $signalement->statut === 'en_attente';
    }
}

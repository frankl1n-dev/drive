<?php

namespace Frankl1nDev\Drive;

use Illuminate\Database\Eloquent\Model;

class Drive
{
    /**
     * Ouvre l'espace de fichiers d'un modèle (utilisateur, équipe, etc.).
     */
    public function for(Model $owner): OwnerDrive
    {
        return new OwnerDrive($owner);
    }
}

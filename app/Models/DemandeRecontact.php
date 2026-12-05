<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Question posée depuis une fiche du site public (bouton « Poser une question », connexion `tracking`).
 * `prix` est le texte affiché sur la fiche (« À partir de 1 499 € »), pas un nombre.
 */
class DemandeRecontact extends Model
{
    /** @use HasFactory<\Database\Factories\DemandeRecontactFactory> */
    use HasFactory;

    protected $connection = 'tracking';

    protected $table = 'demandes_recontact';

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'email_envoye_le' => 'datetime',
        ];
    }

    /**
     * Traitement par le magasin, dans la base du backoffice (relation entre deux bases : à charger avec `with()`).
     */
    public function traitement(): HasOne
    {
        return $this->newHasOne((new DemandeRecontactTraitement)->newQuery(), $this, 'demande_recontact_id', 'id');
    }
}

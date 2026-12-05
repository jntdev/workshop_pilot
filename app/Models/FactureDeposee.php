<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Copie d'une facture (ou d'un avoir) déposée par le backoffice dans la base du site public (table `factures`,
 * connexion `tracking`), que le client télécharge depuis « Mon compte ». Le site est propriétaire de la table :
 * le backoffice n'y fait qu'ajouter des lignes (contrat : features/30-commande-site-public/documentation.md, § 7).
 */
class FactureDeposee extends Model
{
    protected $connection = 'tracking';

    protected $table = 'factures';
}

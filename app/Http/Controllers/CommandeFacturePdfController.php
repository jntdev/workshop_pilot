<?php

namespace App\Http\Controllers;

use App\Models\CommandeFacture;
use App\Services\Commandes\EmissionFactureCommande;
use Illuminate\Http\Response;

/**
 * PDF de la facture d'une commande web : le fichier archivé à l'émission (produit depuis l'instantané s'il manque).
 */
class CommandeFacturePdfController extends Controller
{
    public function __invoke(int $commande, EmissionFactureCommande $emission): Response
    {
        $facture = CommandeFacture::query()->where('commande_id', $commande)->firstOrFail();

        return response($emission->contenuPdf($facture), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$emission->nomFichier($facture).'"',
        ]);
    }
}

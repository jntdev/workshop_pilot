<?php

namespace App\Http\Controllers;

use App\Models\CommandeBonLivraison;
use App\Services\Commandes\EmissionBonLivraison;
use Illuminate\Http\Response;

/**
 * PDF du bon de livraison d'une commande web, à imprimer et faire signer au retrait.
 */
class CommandeBonLivraisonPdfController extends Controller
{
    public function __invoke(int $commande, EmissionBonLivraison $emission): Response
    {
        $bonLivraison = CommandeBonLivraison::query()->where('commande_id', $commande)->firstOrFail();

        return response($emission->contenuPdf($bonLivraison), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$emission->nomFichier($bonLivraison).'"',
        ]);
    }
}

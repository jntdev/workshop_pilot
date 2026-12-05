<?php

namespace App\Services\Commandes;

use App\Models\CommandeFacture;
use App\Models\FactureDeposee;
use Throwable;

/**
 * Dépose une copie de la facture dans la base du site (table `factures`) : numéro, date, montant TTC et le PDF tel
 * qu'émis. Le client la retrouve dans « Mon compte ». Idempotent : le numéro est unique côté site.
 */
class DepotFactureSite
{
    public function __construct(private EmissionFactureCommande $emissionFacture) {}

    public function deposer(CommandeFacture $facture): void
    {
        $maintenant = now()->utc();

        FactureDeposee::query()->insertOrIgnore([
            'commande_id' => $facture->commande_id,
            'type' => 'facture',
            'numero' => $facture->numero,
            'emise_le' => $facture->emise_le->copy()->utc(),
            'total_ttc' => $facture->total_ttc,
            'pdf' => $this->emissionFacture->contenuPdf($facture),
            'created_at' => $maintenant,
            'updated_at' => $maintenant,
        ]);

        $facture->forceFill(['deposee_sur_site_le' => now()])->save();
    }

    /**
     * Pour l'émission : un échec (base du site injoignable, droit INSERT manquant) ne bloque rien ; la facture reste
     * à déposer (bouton « Déposer » de la fiche, ou `php artisan commandes:deposer-factures`).
     */
    public function tenterDeposer(CommandeFacture $facture): bool
    {
        try {
            $this->deposer($facture);

            return true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}

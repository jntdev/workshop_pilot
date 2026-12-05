<?php

namespace App\Console\Commands;

use App\Models\CommandeFacture;
use App\Services\Commandes\DepotFactureSite;
use Illuminate\Console\Command;

/**
 * Dépose dans « Mon compte » (base du site) les factures de commandes web qui n'y sont pas encore : émises avant ce
 * dépôt, ou dont le dépôt a échoué. Sans risque de doublon : le numéro est unique côté site.
 */
class DeposerFacturesSite extends Command
{
    protected $signature = 'commandes:deposer-factures {--toutes : Redéposer aussi les factures déjà déposées}';

    protected $description = 'Dépose dans « Mon compte » du site les factures des commandes web qui n\'y sont pas encore';

    public function handle(DepotFactureSite $depot): int
    {
        $factures = CommandeFacture::query()
            ->when(! $this->option('toutes'), fn ($query) => $query->whereNull('deposee_sur_site_le'))
            ->orderBy('id')
            ->get();

        $echecs = $factures->reject(fn (CommandeFacture $facture) => $depot->tenterDeposer($facture));

        $this->info(($factures->count() - $echecs->count()).' facture(s) déposée(s).');

        if ($echecs->isNotEmpty()) {
            $this->error('Échec pour : '.$echecs->pluck('numero')->implode(', ').' (voir le journal).');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}

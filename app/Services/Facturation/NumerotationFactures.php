<?php

namespace App\Services\Facturation;

use App\Models\CommandeFacture;
use App\Models\FactureSequence;
use App\Models\Quote;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

/**
 * Numérotation commune des factures atelier (devis facturés) et des factures des commandes web : AAAAMMJJ-N,
 * N repartant à 1 chaque jour et suivant le plus grand numéro déjà attribué ce jour-là dans les deux flux
 * (factures supprimées comprises), pour une séquence chronologique et continue, sans doublon.
 */
class NumerotationFactures
{
    public const SERIE = 'principale';

    /**
     * À appeler dans la transaction qui enregistre la facture : le verrou posé sur la ligne de séquence n'est levé
     * qu'à sa validation, ce qui empêche deux émissions simultanées de recevoir le même numéro.
     */
    public function attribuer(CarbonInterface $date): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Un numéro de facture s\'attribue dans la transaction qui enregistre la facture.');
        }

        FactureSequence::query()->where('serie', self::SERIE)->lockForUpdate()->first()
            ?? FactureSequence::query()->create(['serie' => self::SERIE]);

        $prefixe = $date->format('Ymd');

        $numerosDuJour = Quote::withTrashed()
            ->whereNotNull('invoiced_at')
            ->where('reference', 'like', $prefixe.'-%')
            ->pluck('reference')
            ->merge(CommandeFacture::query()->where('numero', 'like', $prefixe.'-%')->pluck('numero'));

        $dernier = $numerosDuJour
            ->map(fn (string $numero) => Str::after($numero, $prefixe.'-'))
            ->filter(fn (string $rang) => ctype_digit($rang))
            ->map(fn (string $rang) => (int) $rang)
            ->max() ?? 0;

        return $prefixe.'-'.($dernier + 1);
    }
}

<?php

namespace App\Services\Commandes;

use App\Enums\NatureArticle;
use App\Models\Commande;
use App\Models\CommandeArticle;
use App\Models\CommandeArticleReception;
use App\Models\CommandeBonLivraison;
use App\Models\User;
use App\Services\Facturation\IdentiteVendeur;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Émet le bon de livraison d'une commande web au retrait : articles remis avec leurs numéros de série, référence de
 * la facture, client. Figé à l'émission, à imprimer et faire signer par le client. Numéro : « BL- » + n° de commande.
 */
class EmissionBonLivraison
{
    private const DISQUE = 'local';

    public function __construct(private IdentiteVendeur $identiteVendeur) {}

    public function emettre(Commande $commande, User $user): CommandeBonLivraison
    {
        $commande->loadMissing(['articles', 'receptions', 'facture']);
        $receptions = $commande->receptions->keyBy('commande_article_id');
        $facture = $commande->facture;

        $lignes = $commande->articles->map(function (CommandeArticle $article) use ($receptions) {
            /** @var CommandeArticleReception|null $reception */
            $reception = $receptions->get($article->id);
            $nature = $reception?->nature ?? NatureArticle::estimer($article);

            return [
                'nature' => $nature->label(),
                'designation' => $article->velo,
                'details' => array_values(array_filter([
                    implode(' · ', $article->resume ?: ($article->details ?? [])),
                    $article->options ? 'Options choisies : '.implode(' ; ', $article->options) : null,
                ])),
                'reference' => $article->immat,
                'quantite' => $article->quantite,
                'a_une_batterie' => $nature->aUneBatterie(),
                'unites' => $reception?->unites ?? [],
            ];
        })->values()->all();

        $client = $facture?->instantane['client'] ?? [
            'nom' => $commande->nom,
            'adresse' => null,
            'professionnel' => false,
            'raison_sociale' => null,
        ];

        return CommandeBonLivraison::query()->create([
            'commande_id' => $commande->id,
            'numero' => 'BL-'.$commande->numero,
            'emis_le' => now(),
            'user_id' => $user->id,
            'instantane' => [
                'vendeur' => $this->identiteVendeur->instantane(),
                'client' => [
                    'nom' => $client['nom'],
                    'adresse' => $client['adresse'] ?? null,
                    'professionnel' => (bool) ($client['professionnel'] ?? false),
                    'raison_sociale' => $client['raison_sociale'] ?? null,
                    'email' => $commande->email,
                    'telephone' => $commande->telephone,
                ],
                'commande' => ['numero' => $commande->numero, 'date' => $commande->created_at?->toDateString()],
                'facture' => $facture === null ? null : ['numero' => $facture->numero, 'date' => $facture->emise_le->toDateString()],
                'livraison' => 'Retrait au magasin : '.$this->identiteVendeur->adresseMagasin(),
                'lignes' => $lignes,
            ],
        ]);
    }

    public function contenuPdf(CommandeBonLivraison $bonLivraison): string
    {
        if ($bonLivraison->pdf_chemin !== null && Storage::disk(self::DISQUE)->exists($bonLivraison->pdf_chemin)) {
            return Storage::disk(self::DISQUE)->get($bonLivraison->pdf_chemin);
        }

        return $this->archiverPdf($bonLivraison);
    }

    public function archiverPdf(CommandeBonLivraison $bonLivraison): string
    {
        $contenu = Pdf::loadView('pdf.commande-bon-livraison', ['bon' => $bonLivraison])->output();
        $chemin = 'bons-livraison/commandes/'.$bonLivraison->emis_le->format('Y').'/'.$this->nomFichier($bonLivraison);

        Storage::disk(self::DISQUE)->put($chemin, $contenu);
        $bonLivraison->forceFill(['pdf_chemin' => $chemin])->save();

        return $contenu;
    }

    public function nomFichier(CommandeBonLivraison $bonLivraison): string
    {
        return mb_strtolower($bonLivraison->numero).'.pdf';
    }
}

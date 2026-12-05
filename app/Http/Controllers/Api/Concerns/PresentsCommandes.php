<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\Client;
use App\Models\Commande;
use App\Models\CommandeArticle;
use App\Models\CommandeBonLivraison;
use App\Models\CommandeChangementStatut;
use App\Models\CommandeFacture;
use App\Models\CommandePaiement;
use App\Models\PanierArticle;

/**
 * Mise en forme JSON des commandes web et de leur suivi. Dates en ISO 8601 (UTC) : l'écran les affiche à l'heure de Paris.
 */
trait PresentsCommandes
{
    /**
     * @return array<string, mixed>
     */
    protected function formatCommandeResume(Commande $commande): array
    {
        return [
            'id' => $commande->id,
            'numero' => $commande->numero,
            'created_at' => $commande->created_at?->toIso8601String(),
            'nom' => $commande->nom,
            'email' => $commande->email,
            'telephone' => $commande->telephone,
            'total' => $commande->total,
            'total_confirme' => $commande->total_confirme,
            'montant_du' => $commande->montantDu(),
            'statut' => $commande->statut->value,
            'statut_label' => $commande->statut->label(),
            'locale' => $commande->locale,
            'email_vente_non_parti' => $commande->emailVenteNonParti(),
            'a_un_compte' => $commande->user_id !== null,
            'articles' => $commande->articles->map(fn (CommandeArticle $article) => [
                'velo' => $article->velo,
                'quantite' => $article->quantite,
            ])->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatArticle(CommandeArticle|PanierArticle $article): array
    {
        return [
            'id' => $article->id,
            'immat' => $article->immat,
            'slug' => $article->slug,
            'velo' => $article->velo,
            'resume' => $article->resume ?? [],
            'options' => $article->options ?? [],
            'details' => $article->details ?? [],
            'prix' => $article->prix,
            'quantite' => $article->quantite,
            'sous_total' => $article->prix * $article->quantite,
            'image_url' => $article->image ? config('services.site_public.url').'/'.ltrim($article->image, '/') : null,
            'lien' => $article->lien,
            'est_configurable_adris' => $article instanceof CommandeArticle && $article->estConfigurableAdris(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatPaiement(CommandePaiement $paiement): array
    {
        return [
            'id' => $paiement->id,
            'amount' => (float) $paiement->amount,
            'method' => $paiement->method->value,
            'method_label' => $paiement->method->label(),
            'paid_at' => $paiement->paid_at->format('Y-m-d\TH:i'),
            'note' => $paiement->note,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatChangementStatut(CommandeChangementStatut $changement): array
    {
        return [
            'id' => $changement->id,
            'ancien_statut_label' => $changement->ancien_statut->label(),
            'nouveau_statut' => $changement->nouveau_statut->value,
            'nouveau_statut_label' => $changement->nouveau_statut->label(),
            'par' => $changement->user?->name,
            'created_at' => $changement->created_at?->toIso8601String(),
            'email_client_envoye_le' => $changement->email_client_envoye_le?->toIso8601String(),
            'email_client_attendu' => $changement->nouveau_statut->notifieLeClient(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function formatClient(?Client $client): ?array
    {
        if ($client === null) {
            return null;
        }

        return [
            'id' => $client->id,
            'prenom' => $client->prenom,
            'nom' => $client->nom,
            'telephone' => $client->telephone,
            'email' => $client->email,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function formatFacture(?CommandeFacture $facture): ?array
    {
        if ($facture === null) {
            return null;
        }

        return [
            'numero' => $facture->numero,
            'emise_le' => $facture->emise_le->toIso8601String(),
            'total_ttc' => (float) $facture->total_ttc,
            'acquittee' => $facture->estAcquittee(),
            'client_nom' => $facture->instantane['client']['professionnel']
                ? $facture->instantane['client']['raison_sociale']
                : $facture->instantane['client']['nom'],
            'avoir_a_etablir_le' => $facture->avoir_a_etablir_le?->toIso8601String(),
            'deposee_sur_site_le' => $facture->deposee_sur_site_le?->toIso8601String(),
            'url_pdf' => route('vente.commandes.facture', $facture->commande_id),
        ];
    }

    /**
     * @return array{numero: string, emis_le: string, url_pdf: string}|null
     */
    protected function formatBonLivraison(?CommandeBonLivraison $bonLivraison): ?array
    {
        if ($bonLivraison === null) {
            return null;
        }

        return [
            'numero' => $bonLivraison->numero,
            'emis_le' => $bonLivraison->emis_le->toIso8601String(),
            'url_pdf' => route('vente.commandes.bon-livraison', $bonLivraison->commande_id),
        ];
    }

    /**
     * @return array{total_regle: float, reste_a_du: float, montant_du: int}
     */
    protected function formatTotaux(Commande $commande): array
    {
        return [
            'montant_du' => $commande->montantDu(),
            'total_regle' => $commande->totalRegle(),
            'reste_a_du' => $commande->resteADu(),
        ];
    }
}

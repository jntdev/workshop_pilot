<?php

namespace App\Services\Commandes;

use App\Enums\NatureArticle;
use App\Models\Commande;
use App\Models\CommandeArticle;
use App\Models\CommandeArticleReception;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Réception des articles d'une commande web : nature confirmée par le magasin (VAE, vélo, accessoire) et numéros de
 * chaque exemplaire (série du vélo, série de la batterie pour un VAE, marquage facultatif). Saisie à l'arrivée des
 * vélos ; exigée complète pour passer à « Prête à retirer » ou « Retirée ». Figée une fois le bon de livraison émis.
 */
class ReceptionCommande
{
    /**
     * @param  list<array{id: int, nature: string, unites?: list<array{velo?: string|null, batterie?: string|null, marquage?: string|null}>|null}>  $lignes
     */
    public function enregistrer(Commande $commande, array $lignes, User $user): void
    {
        $commande->loadMissing(['articles', 'bonLivraison']);

        if ($commande->bonLivraison !== null) {
            throw ValidationException::withMessages([
                'reception' => "Le bon de livraison {$commande->bonLivraison->numero} a été émis : les numéros ne se modifient plus.",
            ]);
        }

        $articles = $commande->articles->keyBy('id');

        foreach ($lignes as $index => $ligne) {
            if (! $articles->has($ligne['id'])) {
                throw ValidationException::withMessages(["reception.{$index}.id" => 'Cet article n\'appartient pas à la commande.']);
            }
        }

        foreach ($lignes as $ligne) {
            /** @var CommandeArticle $article */
            $article = $articles->get($ligne['id']);
            $nature = NatureArticle::from($ligne['nature']);

            CommandeArticleReception::query()->updateOrCreate(
                ['commande_article_id' => $article->id],
                [
                    'commande_id' => $commande->id,
                    'nature' => $nature,
                    'unites' => $this->unites($nature, $article->quantite, $ligne['unites'] ?? []),
                    'user_id' => $user->id,
                ],
            );
        }

        $commande->unsetRelation('receptions');
    }

    /**
     * Ce qui manque pour remettre la commande au client, une phrase par manque.
     *
     * @return list<string>
     */
    public function manquants(Commande $commande): array
    {
        $commande->loadMissing(['articles', 'receptions']);
        $receptions = $commande->receptions->keyBy('commande_article_id');
        $manquants = [];

        foreach ($commande->articles as $article) {
            /** @var CommandeArticleReception|null $reception */
            $reception = $receptions->get($article->id);

            if ($reception === null) {
                $manquants[] = "{$article->velo} : nature et numéros à saisir";

                continue;
            }

            if (! $reception->nature->aUnNumeroDeSerie()) {
                continue;
            }

            foreach (range(0, $article->quantite - 1) as $rang) {
                $unite = $reception->unites[$rang] ?? [];
                $aSaisir = array_values(array_filter([
                    blank($unite['velo'] ?? null) ? 'n° de série du vélo' : null,
                    $reception->nature->aUneBatterie() && blank($unite['batterie'] ?? null) ? 'n° de série de la batterie' : null,
                ]));

                if ($aSaisir !== []) {
                    $exemplaire = $article->quantite > 1 ? ' (exemplaire '.($rang + 1).')' : '';
                    $manquants[] = $article->velo.$exemplaire.' : '.implode(', ', $aSaisir);
                }
            }
        }

        return $manquants;
    }

    /**
     * Pour l'écran : nature enregistrée (sinon estimée) et numéros de chaque exemplaire.
     *
     * @return array{lignes: list<array{commande_article_id: int, velo: string, quantite: int, nature: string, nature_estimee: bool, unites: list<array{velo: string|null, batterie: string|null, marquage: string|null}>}>, complete: bool, manquants: list<string>}
     */
    public function detail(Commande $commande): array
    {
        $commande->loadMissing(['articles', 'receptions']);
        $receptions = $commande->receptions->keyBy('commande_article_id');

        $lignes = $commande->articles->map(function (CommandeArticle $article) use ($receptions) {
            /** @var CommandeArticleReception|null $reception */
            $reception = $receptions->get($article->id);
            $nature = $reception?->nature ?? NatureArticle::estimer($article);

            return [
                'commande_article_id' => $article->id,
                'velo' => $article->velo,
                'quantite' => $article->quantite,
                'nature' => $nature->value,
                'nature_estimee' => $reception === null,
                'unites' => $this->unites($nature, $article->quantite, $reception?->unites ?? []),
            ];
        })->values()->all();

        $manquants = $this->manquants($commande);

        return ['lignes' => $lignes, 'complete' => $manquants === [], 'manquants' => $manquants];
    }

    /**
     * Un exemplaire par unité commandée pour un vélo ou un VAE ; aucun pour un accessoire.
     *
     * @param  array<int, array{velo?: string|null, batterie?: string|null, marquage?: string|null}>  $saisies
     * @return list<array{velo: string|null, batterie: string|null, marquage: string|null}>
     */
    private function unites(NatureArticle $nature, int $quantite, array $saisies): array
    {
        if (! $nature->aUnNumeroDeSerie()) {
            return [];
        }

        return array_map(fn (int $rang) => [
            'velo' => $this->nettoyer($saisies[$rang]['velo'] ?? null),
            'batterie' => $nature->aUneBatterie() ? $this->nettoyer($saisies[$rang]['batterie'] ?? null) : null,
            'marquage' => $this->nettoyer($saisies[$rang]['marquage'] ?? null),
        ], range(0, max($quantite, 1) - 1));
    }

    private function nettoyer(?string $valeur): ?string
    {
        $valeur = trim((string) $valeur);

        return $valeur === '' ? null : $valeur;
    }
}

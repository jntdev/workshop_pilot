# Ticket 09 : Prix d'achat, livraison et marge dans le dashboard

**Type** : Backend / Frontend / KPI

## Tâches

- [ ] Table `commande_article_couts` et colonnes `vendue_le`, `montant_vendu_ttc` sur `commande_suivis` (voir `../01-modele-donnees.md`).
- [ ] `CommandeStatut::estVendue()` (réglée, commandée, prête, retirée), exposé dans les options de statut (`est_vendue`).
- [ ] `App\Services\Commandes\CalculRentabilite` : TVA (`company.vente_tva_rate`), coûts, marge HT, détail par ligne avec l'écart de prix confirmé.
- [ ] `CommandeStatutUpdater` : date la vente en entrant dans un statut vendu, l'annule en en sortant, et recalcule le KPI Web des mois concernés.
- [ ] `PUT /api/commandes/{commande}/couts` (`UpdateCommandeCoutsRequest`) : refuse un article d'une autre commande (422), recalcule le mois de vente.
- [ ] Le détail d'une commande renvoie `rentabilite` et `suivi.vendue_le`.
- [ ] Les paiements ajoutés ou supprimés recalculent le KPI Web de leur mois.
- [ ] `MonthlyKpiUpdater::rebuildWebKpiForMonth()` et `rebuildAllWebKpis()`, branchés sur « Recalculer les KPIs » et sur `kpis:rebuild-monthly --metier=web`.
- [ ] Métier `Metier::Web`. Dashboard : colonne « Web » (mois, saison, année, exercice) avec lien vers les commandes web.
- [ ] Encaissements du jour : source « Web ».
- [ ] Fiche commande : carte « Rentabilité », masquée en mode Comptoir (`sensitive-column`) :
  - saisie du prix d'achat et de la livraison par ligne ;
  - marge par ligne et marge de la commande, recalculées pendant la saisie ;
  - alerte si des prix d'achat manquent ;
  - mois de comptage dans le dashboard.
- [ ] Fenêtre de statut : annonce que la marge sera comptée (ou retirée), avec une alerte si des prix d'achat manquent.

## Critères d'acceptation

- Une commande de 2 400 € TTC, achetée 1 500 € HT avec 50 € HT de livraison, affiche une marge de 450 € HT.
- Passée à « Réglée » en octobre, sa marge est dans la colonne Web d'octobre. Son CA y est selon les mois de ses paiements.
- Repassée à « Annulée », sa marge disparaît du dashboard.
- En mode Comptoir, la carte « Rentabilité » n'apparaît pas.
- Tests : `CommandeRentabiliteTest`, `MonthlyKpiUpdaterWebTest`, `PaymentsHistoryTest`, `CalculRentabiliteTest`, `CommandeStatutTest`.

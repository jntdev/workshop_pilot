# Ticket 01 : Site public — prix confirmé et index

**Repo** : `lesvelosdarmor` (branche `panier`)
**Type** : Migration / Vue

## Tâches

- [ ] Migration `2026_10_14_100000_add_total_confirme_to_commandes` :
  - `commandes.total_confirme` unsigned int nullable, après `total` ;
  - index sur `statut` et sur `email`.
- [ ] `App\Models\Commande` :
  - casts `total` et `total_confirme` en integer ;
  - méthodes `montant()` et `prixModifie()`.
- [ ] « Mon compte » (`resources/views/vitrine/compte/index.blade.php`) : afficher `montant()`, et le total demandé en rappel si `prixModifie()`.
- [ ] Libellé `compte.commandes.prix_confirme` dans `lang/{fr,en,de,nl}/compte.php`.
- [ ] `feature/07-panier-et-comptes/backoffice-commandes.md` mis à jour (colonne, écritures autorisées, GRANT), et copié dans `features/30-commande-site-public/documentation.md` du backoffice.

## Critères d'acceptation

- `php artisan migrate` passe sur la base locale du site.
- Une commande avec `total_confirme` différent de `total` affiche le prix confirmé et le rappel « demande : … » dans « Mon compte ».
- Une commande sans `total_confirme` affiche `total`, comme avant.

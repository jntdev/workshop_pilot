# Ticket 03 : Tables de suivi du backoffice

**Type** : Migrations / Modèles

## Tâches

- [ ] Migrations et modèles, conformes à `../01-modele-donnees.md` § 2 :
  - `commande_suivis` → `CommandeSuivi` ;
  - `commande_paiements` → `CommandePaiement` ;
  - `commande_changements_statut` → `CommandeChangementStatut` ;
  - `demande_recontact_traitements` → `DemandeRecontactTraitement`.
- [ ] Pas de clé étrangère vers les tables du site. Clés étrangères vers `clients` et `users` en `nullOnDelete`.
- [ ] `casts()` et relations typées (`client()`, `user()`) ; factories.

## Critères d'acceptation

- `php artisan migrate` passe, et le `down()` de chaque migration supprime sa table.
- Supprimer un `Client` ou un `User` ne supprime aucune ligne de suivi.

# Ticket 08 : Tests

**Type** : Tests PHPUnit

## Tâches

- [ ] Trait `tests/Concerns/CreatesSitePublicSchema.php` :
  - connexion `tracking` en SQLite mémoire ;
  - tables du site recréées : `commandes` (avec `total_confirme`), `commandes_articles`, `users`, `paniers`, `paniers_articles`, `demandes_recontact`.
- [ ] `tests/Feature/Api/CommandeControllerTest.php` :
  - liste, filtre et recherche ; détail ; compteurs ;
  - base non configurée ; base injoignable (503) ; non authentifié (401) ;
  - changement de statut :
    - colonnes écrites côté site limitées à `statut`, `total_confirme` et `updated_at` ;
    - historique écrit ;
    - e-mail envoyé dans la langue de la commande pour les 4 statuts, et pas pour les autres ;
    - échec d'envoi signalé sans bloquer le changement ;
  - confirmation : rapprochement Client par e-mail, puis par téléphone, sinon création ;
  - suivi : note, délai.
- [ ] `tests/Feature/Api/CommandePaiementTest.php` : ajout, suppression, reste dû, paiement d'une autre commande (404).
- [ ] `tests/Feature/Api/DemandeRecontactTest.php` et `PanierTest.php` : listes, traitement, « tout marquer comme traité ».
- [ ] Unit : `CommandeStatut`, `CommandeArticle::estConfigurableAdris()`, `ClientRapprocheur::proposerIdentite()`.

## Critères d'acceptation

- `php artisan test --filter=Commande`, `--filter=DemandeRecontact`, `--filter=Panier` et `--filter=WebsiteVisits` sont verts.
- Les tests vident la base de test `workshop_pilot` (pas la base de dev `prod_imports`). Ensuite, la restaurer avec `DB_DATABASE=workshop_pilot php artisan migrate:fresh --force` puis `DB_DATABASE=workshop_pilot php artisan db:seed --force`, sans réimporter le catalogue. Ne jamais déclencher le téléchargement du catalogue sur le FTP du fournisseur.

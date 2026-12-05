# Ticket 11 : Numéros de série et bon de livraison

**Type** : Backend / PDF / Frontend

## Tâches

- [ ] Enum `NatureArticle` (VAE, vélo, accessoire), avec l'estimation `estimer()` et les numéros attendus (`aUnNumeroDeSerie()`, `aUneBatterie()`).
- [ ] Table `commande_article_receptions` (nature, `unites` JSON par exemplaire : vélo, batterie, marquage) et modèle.
- [ ] `App\Services\Commandes\ReceptionCommande` :
  - `enregistrer()` (refusé une fois le bon de livraison émis) ;
  - `manquants()` ;
  - `detail()` (nature enregistrée ou estimée).
- [ ] `PUT /api/commandes/{commande}/reception` (`UpdateCommandeReceptionRequest`, règles partagées `ValidatesReception`).
- [ ] `CommandeStatutUpdater` :
  - réception enregistrée depuis la fenêtre ;
  - réception complète exigée pour « Prête à retirer » et « Retirée » (422 sinon) ;
  - bon de livraison émis au passage à « Retirée ».
- [ ] Table `commande_bons_livraison`, service `EmissionBonLivraison` (instantané, PDF archivé), vue `pdf/commande-bon-livraison.blade.php` :
  - nature, désignation, référence, numéros de chaque exemplaire ;
  - références de la commande et de la facture ;
  - cases de signature.
- [ ] `GET /vente/commandes/{commande}/bon-livraison` : PDF.
- [ ] `IdentiteVendeur` : identité légale partagée par la facture et le bon de livraison.
- [ ] Interface :
  - carte « Réception et numéros de série » (saisie, puis lecture seule avec le lien du bon) ;
  - formulaire de réception dans la fenêtre « Prête à retirer » / « Retirée ».

## Critères d'acceptation

- Passer à « Prête à retirer » sans le n° de série d'un vélo, ou sans celui de la batterie d'un VAE, est refusé, avec la liste de ce qui manque.
- Une ligne de 2 vélos demande 2 numéros de série. Un accessoire n'en demande aucun.
- Passer à « Retirée » émet `BL-CMD-…`, avec les numéros et la référence de la facture. Ensuite, les numéros ne se modifient plus.
- Tests : `CommandeReceptionTest`, `NatureArticleTest`, et les tests des commandes adaptés.

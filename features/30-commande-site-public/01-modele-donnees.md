# Modèle de données — Feature 30

## 1. Tables du site public (connexion `tracking`, lecture)

Schéma détaillé : `documentation.md`. Modèles backoffice, tous avec `protected $connection = 'tracking'` :

| Modèle | Table | Écriture backoffice |
|---|---|---|
| `Commande` | `commandes` | `statut`, `total_confirme`, `updated_at` uniquement |
| `CommandeArticle` | `commandes_articles` | aucune |
| `CompteClient` | `users` | aucune. Colonnes lues : `id, name, email, telephone, role, email_verified_at, created_at` |
| `DemandeRecontact` | `demandes_recontact` | aucune |
| `Panier` | `paniers` | aucune |
| `PanierArticle` | `paniers_articles` | aucune |
| `FactureDeposee` | `factures` | **ajout de lignes** : copie de chaque facture émise (numéro, date, total TTC, PDF), pour « Mon compte » |

Points d'attention :
- **Montants** : `total`, `total_confirme` et `prix` sont des **euros TTC entiers**.
- **Dates** : en UTC (l'application aussi). On les affiche en `Europe/Paris`.
- **`commandes.user_id`** peut passer de `NULL` à un id après coup : le site rattache les commandes à la confirmation d'un compte. On ne le garde jamais en cache.
- **`commandes.updated_at`** change aussi lors de ce rattachement : ce n'est pas la date du dernier changement de statut.
- **Enum `App\Enums\CommandeStatut`** : `nouvelle`, `confirmee`, `reglee`, `commandee`, `prete`, `retiree`, `annulee`, les 7 valeurs connues du site. `notifieLeClient()` vaut vrai pour `confirmee`, `reglee`, `prete` et `annulee`.

## 2. Tables du backoffice (base principale)

Il n'y a pas de clé étrangère vers `commandes`, qui est dans une autre base : `commande_id` est un simple entier indexé.

### `commande_suivis` : une ligne par commande suivie

| Colonne | Type | Contenu |
|---|---|---|
| `id` | bigint | |
| `commande_id` | bigint unsigned, unique | `commandes.id` du site |
| `client_id` | FK nullable → `clients`, `nullOnDelete` | Fiche Client rattachée à la confirmation |
| `delai_semaines` | tinyint unsigned nullable | Délai annoncé au client. `0` = disponible tout de suite ; `NULL` = non renseigné |
| `note_interne` | text nullable | Jamais montrée au client |
| `created_at`, `updated_at` | timestamp | |

Le délai est un nombre de semaines, pas un texte libre : il est repris dans l'e-mail au client, qui peut être en en/de/nl.

### `commande_paiements` : règlements reçus

Calqué sur `quote_payments`.

| Colonne | Type | Contenu |
|---|---|---|
| `id` | bigint | |
| `commande_id` | bigint unsigned, indexé | |
| `amount` | decimal(10,2) | Euros |
| `method` | string(20) | Valeurs de `PaymentMethod` (`cb`, `liquide`, `cheque`, `virement`, `autre`) |
| `paid_at` | datetime | |
| `note` | text nullable | |
| `user_id` | FK nullable → `users`, `nullOnDelete` | Qui a saisi le paiement |
| `created_at`, `updated_at` | timestamp | |

### `commande_changements_statut` : historique des statuts

| Colonne | Type | Contenu |
|---|---|---|
| `id` | bigint | |
| `commande_id` | bigint unsigned, indexé | |
| `ancien_statut` | string(20) | |
| `nouveau_statut` | string(20) | |
| `user_id` | FK nullable → `users`, `nullOnDelete` | |
| `email_client_envoye_le` | timestamp nullable | Rempli si l'e-mail au client est parti |
| `created_at` | timestamp | Pas d'`updated_at` : une ligne d'historique ne change pas |

### `commande_article_couts` : coûts internes d'une ligne

Jamais montrés au client ni sur la facture.

| Colonne | Type | Contenu |
|---|---|---|
| `id` | bigint | |
| `commande_id` | bigint unsigned, indexé | `commandes.id` du site |
| `commande_article_id` | bigint unsigned, unique | `commandes_articles.id` du site |
| `quantite` | tinyint unsigned | Recopiée de la ligne du site (figée), pour recalculer les KPI sans la base du site |
| `prix_achat_ht` | decimal(10,2) nullable | Prix d'achat HT **unitaire**. `NULL` : pas encore saisi |
| `frais_livraison_ht` | decimal(10,2) nullable | Frais de livraison HT **de la ligne** |
| `created_at`, `updated_at` | timestamp | |

### Colonnes de vente sur `commande_suivis`

| Colonne | Type | Contenu |
|---|---|---|
| `vendue_le` | datetime nullable, indexé | Entrée dans un statut « vendu » (réglée, commandée, prête, retirée) : mois où la marge est comptée. `NULL` si la commande n'est pas (ou plus) vendue |
| `montant_vendu_ttc` | int unsigned nullable | Montant dû retenu à ce moment (prix confirmé, sinon total demandé) |

### `commande_article_receptions` : réception des articles

| Colonne | Type | Contenu |
|---|---|---|
| `commande_id` | bigint unsigned, indexé | |
| `commande_article_id` | bigint unsigned, unique | Ligne du site |
| `nature` | string(20) | `vae`, `velo` ou `accessoire`, choisie par le magasin (pré-remplie par `NatureArticle::estimer()`) |
| `unites` | json | Une entrée par exemplaire (vélo ou VAE) : `velo` (n° de série du vélo), `batterie` (VAE), `marquage` (facultatif). Vide pour un accessoire |
| `user_id` | FK nullable → `users` | |

Exigée complète pour « Prête à retirer » et « Retirée ». Figée une fois le bon de livraison émis.

### `commande_bons_livraison` : bon de livraison

Émis au passage à « Retirée ». Numéro `BL-CMD-…`. Il est figé (`instantane` : vendeur, client, commande, facture, lignes avec leurs numéros de série) et son PDF est archivé dans `storage/app/private/bons-livraison/commandes/AAAA/`.

### `commande_factures` et `facture_sequences`

Voir `03-facture-mentions-legales.md` § 8. Colonne `deposee_sur_site_le` : date du dépôt de la copie dans la table `factures` du site. `NULL` tant que la copie n'est pas déposée (échec, ou facture émise avant ce dépôt).

### `demande_recontact_traitements` : questions traitées

| Colonne | Type | Contenu |
|---|---|---|
| `id` | bigint | |
| `demande_recontact_id` | bigint unsigned, unique | `demandes_recontact.id` du site |
| `user_id` | FK nullable → `users`, `nullOnDelete` | |
| `traitee_le` | datetime | |
| `created_at`, `updated_at` | timestamp | |

Une question est « traitée » quand elle a une ligne dans cette table. Revenir à « non traitée », c'est supprimer cette ligne.

## 3. Calculs

- **Montant dû** = `commandes.total_confirme ?? commandes.total` (entier).
- **Total réglé** = somme de `commande_paiements.amount` (float).
- **Reste dû** = montant dû − total réglé.
- **Marge HT d'une commande** = montant dû TTC ÷ (1 + TVA `company.vente_tva_rate`, 20 %) − Σ (prix d'achat HT × quantité) − Σ frais de livraison HT. Un coût non saisi compte pour zéro (marge surestimée : la fiche le signale). Calcul : `App\Services\Commandes\CalculRentabilite`.
- **KPI Web du dashboard** (`monthly_kpis`, métier `web`), recalculé mois par mois par `MonthlyKpiUpdater::rebuildWebKpiForMonth()` :
  - CA TTC / HT : paiements `commande_paiements` reçus dans le mois (comme la location) ;
  - nombre : commandes ayant reçu un paiement dans le mois (panier moyen = CA ÷ nombre) ;
  - marge HT : commandes dont `vendue_le` tombe dans le mois.
  Recalcul à chaque paiement ajouté ou supprimé, à chaque entrée ou sortie d'un statut vendu, à chaque modification des coûts d'une commande vendue, et par « Recalculer les KPIs » (`rebuildAllWebKpis()`, aussi `kpis:rebuild-monthly --metier=web`).
- **Prix à vérifier** (vélo configurable Adris) : `CommandeArticle::estConfigurableAdris()`. Une ligne l'est quand `configuration` contient des options numérotées (`|1:…,4:…,`), le format propre aux vélos configurables. Les fiches à sélecteur n'utilisent que des clés en lettres (`v:`, `c:`, `t:`, `s:`), dans un ordre variable (`adonis-3|c:Bleu gris`, `pomera|c:Vert|v:14071`).

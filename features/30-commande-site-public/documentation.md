# Demandes de commande : lecture par le backoffice

Ce document décrit comment le site enregistre les demandes de commande, et ce que le backoffice peut lire ou modifier dans la base partagée. Il couvre aussi les tables liées : comptes clients, questions des fiches, paniers en cours et visites.

> **État au 10 octobre 2026.** Les tables `commandes`, `commandes_articles`, `paniers`, `paniers_articles` et les colonnes « compte » de `users` existent sur la branche `panier`. Elles n'existent pas encore en production. Elles y arriveront avec ces trois migrations :
> - `2026_10_12_100000_create_paniers_et_commandes_tables`
> - `2026_10_13_100000_add_comptes_clients`
> - `2026_10_14_100000_add_total_confirme_to_commandes`

## 1. Le parcours d'une demande

1. **Panier.** Le client ajoute des vélos ou des accessoires depuis les fiches. Le prix de chaque ligne est fixé par le site, pas par la page.
2. **Envoi.** Le client donne son nom, son e-mail et son téléphone, puis envoie sa demande. Il n'y a pas de paiement en ligne. Avant l'envoi, il coche une case obligatoire : il a compris que sa demande ne l'engage pas et que la vente se conclut au magasin (feature 08).
3. **Enregistrement.** Une seule transaction crée :
   - une ligne dans `commandes`, avec le statut `nouvelle` et un numéro `CMD-00001` ;
   - une ligne par article dans `commandes_articles` ;
   - puis le panier est vidé.
4. **E-mails.** L'un part à la vente (`VENTE_EMAIL`, par défaut vente@lesvelosdarmor.bzh). L'autre part au client, dans sa langue. Un échec d'envoi n'annule pas la demande : elle reste en base.
5. **Suite, côté magasin.** Le magasin confirme au client la disponibilité, le délai et le prix. Le client vient ensuite au magasin signer le bon de commande et verser un acompte : c'est là que la vente est conclue (voir `feature/08-vente-en-magasin-et-pages-legales/README.md`). Le magasin commande alors chez la marque ; le client règle le solde et retire sa commande au magasin. Le site ne fait rien de ces étapes : c'est au backoffice de les suivre avec les champs `statut` et `total_confirme` (section 4).

Une demande n'engage pas le client tant qu'elle n'est pas confirmée et réglée.

## 2. Table `commandes` : une ligne par demande

| Colonne | Type | Contenu |
|---|---|---|
| `id` | bigint | Identifiant. |
| `numero` | varchar(20), unique | `CMD-` suivi de l'`id` sur 5 chiffres (`CMD-00012`). C'est le numéro donné au client. Il est attribué dans la même transaction que la création : une ligne visible a toujours son numéro. Les numéros peuvent sauter (transaction annulée). |
| `user_id` | bigint, nullable | Compte client (`users.id`). `NULL` si la demande n'est rattachée à aucun compte. Voir plus bas. |
| `nom` | varchar(120) | Nom et prénom saisis par le client. |
| `email` | varchar(190) | En minuscules, sans espaces autour. |
| `telephone` | varchar(30) | Chiffres seulement, avec un `+` éventuel en tête : 9 à 15 chiffres (`0612345678`, `+33612345678`). |
| `message` | text, nullable | Message libre du client (3 000 caractères au plus). |
| `total` | int | Somme de `prix × quantite` des lignes, en euros TTC entiers. Ne change plus après l'envoi. |
| `total_confirme` | int, nullable | Prix confirmé par le magasin, en euros TTC entiers. Écrit par le backoffice à la confirmation. `NULL` tant que la demande n'est pas confirmée. « Mon compte » affiche ce montant à la place de `total`, avec le total demandé en rappel s'il diffère. |
| `statut` | varchar(20) | `nouvelle` à la création. Le backoffice le fait évoluer (section 4). |
| `locale` | varchar(5) | Langue du client : `fr`, `en`, `de` ou `nl`. À utiliser pour lui répondre. |
| `email_envoye_le` | timestamp, nullable | Moment où l'e-mail est parti à la vente. **`NULL` : l'e-mail n'est pas parti.** La demande n'a donc été vue de personne : le backoffice doit la signaler. |
| `created_at`, `updated_at` | timestamp | En **UTC**. Afficher en `Europe/Paris`. |

**Quand `user_id` est rempli :**
- le client était connecté en envoyant sa demande ;
- ou un compte confirmé existait déjà avec la même adresse e-mail ;
- ou plus tard : quand un client confirme son compte, puis à chaque connexion, le site rattache toutes les demandes encore sans compte faites avec la même adresse.

`user_id` peut donc passer de `NULL` à un identifiant après coup : le backoffice ne doit pas le garder en cache. Si le compte est supprimé, `user_id` repasse à `NULL` (`ON DELETE SET NULL`). La demande, elle, reste.

## 3. Table `commandes_articles` : une ligne par article

Chaque ligne est une copie figée de la ligne du panier au moment de l'envoi. Elle ne change plus ensuite, même si le catalogue change.

| Colonne | Type | Contenu |
|---|---|---|
| `id` | bigint | Identifiant. L'ordre des `id` est l'ordre du panier. |
| `commande_id` | bigint | `commandes.id`. Supprimer la demande supprime ses lignes (`ON DELETE CASCADE`). |
| `immat` | varchar(16) | Immatriculation de la configuration : `VDA-` et 6 caractères, parfois plus en cas de doublon. Une même configuration a toujours la même immatriculation. |
| `configuration` | text | Description technique de la configuration (format ci-dessous). Sert au site, pas à l'affichage. |
| `slug` | varchar(120) | Identifiant du modèle dans le catalogue (`adonis-3`, `adris-allure-axp`, `mavic-comete-sl`). |
| `velo` | varchar(200) | Marque et modèle, prêts à afficher (`Neomouv ADONIS 3`). Le nom vaut aussi pour les accessoires (`Mavic Comete SL`). |
| `resume` | json, nullable | L'essentiel, en une ligne : version, couleur, taille. Exemple : `["105 Di2", "Blanc Lunaire", "Taille M"]`. |
| `options` | json, nullable | Vélos configurables seulement : les choix qui diffèrent de l'équipement d'origine, avec leur supplément. Exemple : `["Roues : MAVIC KSYRIUM 30 (+200 €)"]`. Vide (`[]`) ailleurs. |
| `details` | json | La configuration complète, une ligne `Élément : choix` par élément. Pour un vélo configurable Adris, une quinzaine de lignes. |
| `prix` | int | Prix unitaire, en euros TTC entiers. |
| `quantite` | tinyint | De 1 à 10. |
| `image` | varchar(300), nullable | Vignette, en chemin relatif au dossier public du site. L'URL complète est `APP_URL + "/" + image`, par exemple `https://lesvelosdarmor.bzh/images/catalogue/neomouv/14535_0_thumb.webp`. |
| `lien` | text | URL absolue de la fiche, ouverte sur cette configuration. |
| `created_at`, `updated_at` | timestamp | En UTC. |

**Afficher une ligne lisiblement**, comme le font le panier et les e-mails :
1. `velo` ;
2. `resume` joint par « · » ;
3. puis `options`, s'il y en a, sous le titre « Options choisies ».

Si `details` a plus de lignes que `resume` et `options` réunis (vélo configurable), le reste est l'équipement d'origine : le détail complet est dans `details`. Si `resume` est vide, afficher `details`.

**Fiabilité du prix :**
- Pour toutes les fiches sauf les vélos configurables Adris, le site recalcule lui-même le prix de la version, de la couleur et de la taille. Il refuse une configuration en rupture.
- Pour un vélo configurable Adris, le prix est calculé par la page (version et options). Le site vérifie seulement qu'il n'est pas sous la version la moins chère. Le magasin le confirme en ouvrant `lien`.

**Ouvrir une configuration** depuis son immatriculation : `https://lesvelosdarmor.bzh/fr/vente/immatriculation?immat=VDA-XXXXXX` redirige vers la fiche, sur cette configuration. On peut aussi utiliser `lien` directement.

**Format de `configuration`**, pour information :
- **fiches à sélecteur** (Neomouv, NCM, MMR, Adris de série, Mavic) : `{slug}|v:{version}|c:{couleur}|t:{taille}` ;
- **vélos configurables Adris** : `{slug}|v:{version}|{champ}:{option},{champ}:{option},…`, suivi de `|s:{série}` pour un vélo de série en stock.

## 4. Statuts : ce que le backoffice écrit

Le site crée les demandes en `nouvelle`. Ensuite, c'est le backoffice qui fait évoluer `statut`. Le client voit le libellé correspondant dans « Mon compte », dans sa langue.

| `statut` | Libellé affiché au client (fr) | Sens proposé |
|---|---|---|
| `nouvelle` | Envoyée, en attente de confirmation | Reçue, pas encore traitée. |
| `confirmee` | Confirmée | Disponibilité, délai et prix confirmés au client. |
| `reglee` | Réglée | Règlement total reçu. |
| `commandee` | Commandée | Commandée chez la marque. |
| `prete` | Prête à retirer | Arrivée au magasin, le client est prévenu. |
| `retiree` | Retirée | Le client est reparti avec. |
| `annulee` | Annulée | Abandonnée, à tout moment. |

Le site ne connaît que ces 7 valeurs. Une autre valeur s'afficherait telle quelle (clé de traduction brute) dans « Mon compte ». Pour en ajouter une, il faut ajouter son libellé dans `lang/*/compte.php` (`commandes.statuts`) du site.

Le site n'envoie aucun e-mail au client quand le statut change. C'est le backoffice qui prévient le client, dans la langue `locale`, pour les statuts `confirmee`, `reglee`, `prete` et `annulee`.

## 5. Règles pour le backoffice

- **Le site est le seul propriétaire du schéma.** Le backoffice ne crée ni ne modifie ces tables. S'il lui faut une colonne (note interne, date de retrait, montant réglé…) ou une table (historique des statuts), on l'ajoute par une migration du site.
- **Écritures autorisées :** `commandes.statut`, `commandes.total_confirme` et `commandes.updated_at`, en UTC, et l'ajout de lignes dans `factures` (section 7). Rien d'autre. Le suivi interne du magasin (paiements, délai annoncé, notes, historique des statuts) est gardé dans la base du backoffice. Les lignes de `commandes_articles` sont l'historique de ce que le client a demandé.
- **Suppressions :** aucune, sauf demande d'effacement d'un client (RGPD). Supprimer une ligne de `commandes` supprime ses articles.
- **Accès en base conseillé :** un utilisateur MySQL propre au backoffice, avec ces droits :
  ```sql
  GRANT SELECT ON lesvelosdarmor.commandes TO 'backoffice'@'%';
  GRANT SELECT ON lesvelosdarmor.commandes_articles TO 'backoffice'@'%';
  GRANT SELECT ON lesvelosdarmor.demandes_recontact TO 'backoffice'@'%';
  GRANT SELECT ON lesvelosdarmor.visites_fiches TO 'backoffice'@'%';
  GRANT SELECT ON lesvelosdarmor.mesure_evenements TO 'backoffice'@'%';
  GRANT UPDATE (statut, total_confirme, updated_at) ON lesvelosdarmor.commandes TO 'backoffice'@'%';
  GRANT SELECT, INSERT ON lesvelosdarmor.factures TO 'backoffice'@'%';
  GRANT SELECT ON lesvelosdarmor.paniers TO 'backoffice'@'%';
  GRANT SELECT ON lesvelosdarmor.paniers_articles TO 'backoffice'@'%';
  GRANT SELECT (id, name, email, telephone, role, email_verified_at, created_at) ON lesvelosdarmor.users TO 'backoffice'@'%';
  ```
  Adapter le nom de la base et l'hôte à la production.
- **Données personnelles :** nom, e-mail et téléphone des clients. L'accès au backoffice doit être réservé à l'équipe.

## 6. Requêtes utiles

**Demandes à traiter, les plus récentes d'abord :**
```sql
SELECT id, numero, created_at, nom, email, telephone, total, total_confirme, statut, locale
FROM commandes
WHERE statut = 'nouvelle'
ORDER BY created_at DESC;
```

**Demandes dont l'e-mail à la vente n'est pas parti** (à signaler) :
```sql
SELECT numero, created_at, nom, email, telephone, total
FROM commandes
WHERE email_envoye_le IS NULL
ORDER BY created_at DESC;
```

**Articles d'une demande :**
```sql
SELECT a.quantite, a.velo, a.resume, a.options, a.prix, a.prix * a.quantite AS sous_total, a.immat, a.lien, a.image
FROM commandes_articles a
JOIN commandes c ON c.id = a.commande_id
WHERE c.numero = 'CMD-00012'
ORDER BY a.id;
```

**Historique d'un client**, par compte ou par adresse :
```sql
SELECT numero, created_at, total, statut
FROM commandes
WHERE user_id = 42 OR email = 'client@exemple.fr'
ORDER BY created_at DESC;
```

**Passer une demande à « confirmée », avec le prix confirmé :**
```sql
UPDATE commandes SET statut = 'confirmee', total_confirme = 2290, updated_at = UTC_TIMESTAMP() WHERE numero = 'CMD-00012';
```

**Chiffre d'affaires demandé par mois**, hors annulées (heure de Paris) :
```sql
SELECT DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', 'Europe/Paris'), '%Y-%m') AS mois, COUNT(*) AS demandes, SUM(COALESCE(total_confirme, total)) AS montant
FROM commandes
WHERE statut <> 'annulee'
GROUP BY mois
ORDER BY mois DESC;
```
`CONVERT_TZ` avec un nom de fuseau demande les tables de fuseaux de MySQL. À défaut, convertir dans le code du backoffice.

**Si le backoffice est en Laravel**, des modèles en lecture suffisent :
```php
class Commande extends Model
{
    protected $table = 'commandes';
    protected $casts = ['email_envoye_le' => 'datetime', 'total' => 'integer', 'total_confirme' => 'integer'];

    public function articles()
    {
        return $this->hasMany(CommandeArticle::class)->orderBy('id');
    }
}

class CommandeArticle extends Model
{
    protected $table = 'commandes_articles';
    protected $casts = ['details' => 'array', 'resume' => 'array', 'options' => 'array'];
}
```

## 7. Tables liées

### `factures` : copie des factures pour « Mon compte » (écrite par le backoffice)

Le client connecté retrouve dans « Mon compte », sous chaque demande, les factures et avoirs émis par le magasin, et peut télécharger le PDF. Le site ne les produit pas : **à chaque émission, le backoffice dépose ici une copie**. L'original reste au backoffice (`commande_factures` et son PDF archivé).

| Colonne | Contenu |
|---|---|
| `commande_id` | `commandes.id` de la demande. Seul le client du compte lié à cette demande (`commandes.user_id`) voit la facture. Supprimer la demande supprime la copie. |
| `type` | `facture` ou `avoir`. |
| `numero` | Numéro du document au backoffice (`AAAAMMJJ-N`), unique. |
| `emise_le` | Date d'émission, en UTC. |
| `total_ttc` | Montant TTC imprimé sur le document, avec ses centimes. |
| `pdf` | Le PDF tel qu'émis (MEDIUMBLOB, 16 Mo au plus). Jamais modifié ensuite. |
| `created_at`, `updated_at` | En UTC. |

**Côté backoffice**, juste après l'émission, avec la connexion qui mène à la base du site (`tracking` dans le backoffice) :
```php
DB::connection('tracking')->table('factures')->insertOrIgnore([
    'commande_id' => $facture->commande_id,
    'type' => 'facture',
    'numero' => $facture->numero,
    'emise_le' => $facture->emise_le->utc(),
    'total_ttc' => $facture->total_ttc,
    'pdf' => $emission->contenuPdf($facture),
    'created_at' => now()->utc(),
    'updated_at' => now()->utc(),
]);
```
`insertOrIgnore` sur le numéro unique : déposer deux fois la même facture ne crée pas de doublon. Pour une facture déjà émise avant cette table, le même code peut être lancé une fois pour toutes. Un avoir se dépose de la même façon, avec `type` = `avoir`.

Une demande envoyée sans compte n'a pas de `user_id` : ses factures apparaissent dès que le client crée son compte avec la même adresse e-mail (rattachement automatique, section 2).

### `users` : comptes clients

Les comptes sont facultatifs. Un client crée son compte après une demande, ou depuis « Mon compte ». Il confirme son adresse avec un code à 6 chiffres reçu par e-mail, puis se connecte par e-mail et mot de passe. Le backoffice a ses propres comptes : il n'utilise pas cette table pour se connecter.

| Colonne | Contenu |
|---|---|
| `id`, `name`, `email`, `telephone` | Identité du client. `email` en minuscules. `telephone` facultatif, au même format que dans `commandes`. |
| `email_verified_at` | Adresse confirmée par le code. `NULL` : compte jamais confirmé, sans accès ni demande rattachée. |
| `role` | `client`, ou `equipe` pour un membre de l'équipe : ses visites des fiches ne sont pas comptées quand il est connecté. Rôle donné avec `php artisan compte:equipe adresse@exemple.fr` (`--retirer` pour l'enlever). |
| `created_at`, `updated_at` | En UTC. |

**Ne jamais lire ni afficher** : `password`, `remember_token`, `code_hash`, `code_expire_le`, `code_essais`.

### `demandes_recontact` : questions posées depuis les fiches

Elles viennent du bouton « Poser une question », qui ouvre une fenêtre de contact sur la configuration affichée.

| Colonne | Contenu |
|---|---|
| `immat`, `slug`, `velo`, `details`, `lien` | Configuration concernée, comme dans `commandes_articles`. `details` est la liste complète. |
| `objet` | Depuis le panier : `question`. Il existe aussi des valeurs historiques : `commander` (ancien bouton « Je suis intéressé·e », avant le panier) et `NULL` (plus anciennes). |
| `prix` | Prix tel qu'affiché sur la fiche, en texte (`2 340 €`, ou `À partir de 1 499 €` pour une fiche sans sélecteur). Ce n'est pas un nombre. |
| `email`, `telephone` | Au moins l'un des deux. |
| `message`, `locale`, `email_envoye_le`, `created_at` | Comme pour `commandes`. |

### `paniers` et `paniers_articles` : paniers en cours

Ce sont les paniers pas encore envoyés. Les colonnes des articles sont les mêmes que `commandes_articles`, plus `empreinte` (une ligne par configuration). Ils sont utiles pour suivre les paniers abandonnés.

- `paniers.user_id` est rempli si le client est connecté. Les autres paniers n'ont aucune donnée personnelle.
- Les paniers sans compte inactifs depuis plus de 45 jours sont effacés au passage, quand un nouveau panier est créé. Un panier lié à un compte est gardé.
- Le prix des articles est revérifié à chaque affichage du panier.

### `visites_fiches` : fréquentation des fiches

Une ligne par fiche et par jour (`jour`, `slug`, `marque`, `visiteurs`, `vues`). Ne sont pas comptés : les robots, l'adresse IP du magasin (`MAGASIN_IP`) et les comptes `equipe` connectés.

### `mesure_evenements` : mesure d'audience du site

Visiteurs uniques par mois, pages vues, provenance, appareils, clics de contact et tunnel (catalogue, fiche, panier, demande), sans outil tiers. Voir `feature/09-mesure-audience/README.md`.

## 8. Où regarder dans le code du site

| Sujet | Fichier |
|---|---|
| Création des demandes, e-mails | `app/Http/Controllers/Paniers.php` (`commander`) |
| Prix contrôlé par le site | `app/Http/Controllers/Catalogue.php` (`article`) |
| Rattachement des demandes à un compte | `app/Models/User.php` (`rattacherCommandes`) |
| Schéma | `database/migrations/2026_10_12_100000_create_paniers_et_commandes_tables.php`, `database/migrations/2026_10_13_100000_add_comptes_clients.php`, `database/migrations/2026_10_14_100000_add_total_confirme_to_commandes.php` |
| Libellés des statuts | `lang/{fr,en,de,nl}/compte.php` (`commandes.statuts`) |
| E-mails envoyés | `resources/views/emails/commande-vente.blade.php`, `resources/views/emails/commande-client.blade.php` |

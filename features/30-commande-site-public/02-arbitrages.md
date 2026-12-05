# Arbitrages produit — Feature 30

## Arbitrage 1 : le suivi magasin vit dans la base du backoffice

Le site reste seul propriétaire de son schéma. Le backoffice n'y écrit que ce que le client doit voir : le statut et le prix confirmé (`commandes.statut`, `commandes.total_confirme`, `commandes.updated_at`). Tout le reste est dans des tables du backoffice liées par `commandes.id` : paiements, délai, note interne, historique, rattachement Client.
Raison : un nouveau besoin du magasin ne demande pas de migrer et redéployer le site, et le site n'a pas à connaître les données internes.

## Arbitrage 2 : prix confirmé écrit côté site

Si le magasin confirme un prix différent du total demandé (correction d'un prix Adris, remise), il l'écrit dans `commandes.total_confirme` (colonne ajoutée par la migration du site `2026_10_14_100000_add_total_confirme_to_commandes`). « Mon compte » affiche alors ce prix, avec le total demandé en rappel.
Raison : le client doit voir le même montant dans son compte et dans l'e-mail de confirmation.

## Arbitrage 3 : statuts libres

Tous les statuts sont accessibles à tout moment, sans enchaînement imposé.
Raison : simplicité. Il faut pouvoir sauter « Commandée » quand l'article est en stock, ou corriger une erreur. L'historique garde la trace de chaque changement (qui, quand).

## Arbitrage 4 : e-mails automatiques pour 4 statuts

Le passage à `confirmee`, `reglee`, `prete` ou `annulee` envoie un e-mail au client, dans sa langue (`commandes.locale` : fr, en, de ou nl). Les autres statuts n'envoient rien. La fenêtre de changement de statut annonce l'envoi avant validation.
- Un échec d'envoi ne bloque pas le changement de statut. Il est signalé à l'écran, et l'historique montre que l'e-mail n'est pas parti.
- Les e-mails sont envoyés à chaque passage, même si la commande est déjà passée par ce statut. Avec des statuts libres, c'est au magasin de juger.

## Arbitrage 5 : rapprochement Client à la confirmation

En passant à `confirmee`, la commande est rattachée à une fiche `Client`. On cherche d'abord par e-mail, puis par téléphone (comparaison sur les 9 derniers chiffres). À défaut, on crée la fiche : prénom et nom proposés à partir du champ `nom` de la commande, corrigeables dans la fenêtre, et `origine_contact` = « Site web ».
Raison : la fiche Client servira à la facture « achat » (phase B) et regroupe l'historique du client avec l'atelier et la location.

## Arbitrage 6 : paiements saisis sur la commande

Plusieurs paiements sont possibles (acompte puis solde), comme pour les devis. Atteindre le montant dû ne change pas le statut tout seul : l'écran propose « Passer à Réglée ».
Raison : cohérent avec les statuts libres et avec `QuotePayment`. La caisse (`Sale`) n'est pas utilisée : un seul moyen de paiement par vente, et pas de lien avec ces articles.

## Arbitrage 7 : délai en semaines

Le délai annoncé est un nombre de semaines (`0` = disponible tout de suite), pas un texte.
Raison : il est repris dans l'e-mail, qui peut être en anglais, allemand ou néerlandais.

## Arbitrage 8 : connexion `tracking` conservée

On garde le nom de connexion `tracking` (et les variables `DB_TRACKING_*`), même s'il sert maintenant à plus que les visites.
En production, le compte MySQL doit avoir `UPDATE (statut, total_confirme, updated_at)` sur `commandes` en plus des `SELECT` (voir `documentation.md` § 5).

## Arbitrage 9 (révisé le 11 octobre 2026) : facture avancée, avoirs en phase B

La facture d'une commande web relève d'un flux « achat », qui couvre plus que les VAE. Elle devait attendre le ticket 23. À la demande de l'utilisateur, elle est finalement livrée tout de suite (arbitrages 14 à 16), sans dépendre du ticket 23 :
- elle a son propre instantané figé ;
- la numérotation est commune avec l'atelier.

Restent pour la phase B : les avoirs et l'alignement sur le ticket 23.

## Arbitrage 10 : CA au fil des paiements, marge au passage à « Réglée »

Dans le dashboard, le CA Web d'un mois est la somme des paiements reçus ce mois-là. La marge d'une commande est comptée entière le mois où elle passe à « Réglée ».
- Passer directement à un statut ultérieur (commandée, prête, retirée) compte aussi la vente.
- Passer d'un statut vendu à un autre ne change rien : le mois de vente reste celui du passage à « Réglée ».
- Revenir à nouvelle, confirmée ou annulée retire la marge.
- Les coûts peuvent être saisis ou corrigés après coup : la marge du mois de vente est recalculée.

Raison : choix de l'utilisateur. Le CA suit l'encaissement réel, et la marge suit la vente ferme, quand le prix et les coûts sont arrêtés.

## Arbitrage 11 : une colonne « Web » dans le dashboard

Les commandes web ont leur propre métier `web` dans `monthly_kpis`, et donc leur colonne dans le résultat mensuel, la saison, l'année et l'exercice. Elles ne sont pas mélangées à la colonne « Vente ».
Raison : suivre ce canal à part.

## Arbitrage 12 : prix d'achat et livraison saisis par article

Chaque ligne a son prix d'achat HT (unitaire, multiplié par la quantité) et ses frais de livraison HT (pour la ligne). Ce sont des coûts internes, jamais montrés au client ni sur la future facture, et masqués en mode Comptoir.
- Ils sont saisis à la main : les vélos du site ne sont pas reliés au catalogue `Article`.
- Le prix de vente reste celui du site (TTC), ramené en HT avec la TVA à 20 % (`company.vente_tva_rate`).
- Si un prix confirmé diffère du total demandé, l'écart pèse sur la marge de la commande.

## Arbitrage 13 : encaissements du jour

Les paiements des commandes web apparaissent dans les encaissements du jour du dashboard, sous la source « Web », par mode de paiement.

## Arbitrage 14 : facture émise au passage à un statut vendu

La facture est émise quand la commande entre dans un statut vendu (en pratique au passage à « Réglée »), et elle est jointe à l'e-mail « Réglée ». Elle est figée (instantané) et en français. Les informations du client (adresse, identité professionnelle) sont saisies dans la fenêtre de statut.
Raison : l'e-mail « Réglée » doit porter la facture. Depuis 2023, la TVA est exigible à l'encaissement des acomptes sur livraisons de biens.

## Arbitrage 15 : série de numérotation commune avec l'atelier

Les factures web prennent leur numéro dans la série `AAAAMMJJ-N` des devis facturés, sous un verrou commun.
Raison : choix de l'utilisateur. La numérotation des devis facturés a été adaptée (même service) pour ne jamais produire de doublon.

## Arbitrage 16 : avoirs plus tard

Pas d'avoir automatique pour l'instant. Une facture dont la commande sort des statuts vendus est signalée « avoir à établir ».
Raison : choix de l'utilisateur, pour livrer la facture d'abord.

## Arbitrage 17 : numéros de série à la réception, sur le bon de livraison

Les numéros de série sont relevés à la réception des vélos : le n° du vélo, et celui de la batterie pour un VAE. Le n° de marquage est facultatif. La facture, émise à « Réglée », ne les porte pas. Le bon de livraison, émis à « Retirée », les porte et cite la facture.
Raison : choix de l'utilisateur. Au paiement, le vélo n'est en général pas encore commandé chez la marque, et une facture émise ne se modifie plus.

## Arbitrage 18 : nature des articles choisie à la main

Le magasin choisit pour chaque ligne : VAE, vélo ou accessoire. Le choix est pré-rempli par une estimation (marque, batterie, moteur).
Raison : choix de l'utilisateur. Le site n'enregistre pas la nature de l'article dans la commande.

## Arbitrage 19 : réception exigée pour « Prête à retirer » et « Retirée »

On ne peut annoncer une commande prête, ni la remettre, sans les numéros de chaque vélo. Une fois le bon de livraison émis, les numéros sont figés.

## Arbitrage 20 : copie des factures dans « Mon compte »

Le site garde une copie de chaque facture (avec son PDF) dans sa propre table `factures`, alimentée par le backoffice à l'émission. L'original reste au backoffice.
Raison : choix du site (feature 07). Le client télécharge ses factures sans que le site ait à interroger le backoffice. Le dépôt est idempotent ; un échec se rattrape depuis la fiche ou par une commande.

# Feature 30 : Commandes du site public dans le backoffice

## Contexte

Le site public (repo `lesvelosdarmor`, branche `panier`) permet désormais d'envoyer une **demande de commande** depuis un panier : vélos et accessoires, sans paiement en ligne. Le client peut aussi créer un compte et suivre ses demandes dans « Mon compte ».

Le site enregistre les demandes dans sa propre base (`commandes`, `commandes_articles`). C'est la même base que `visites_fiches`, déjà lue par le backoffice via la connexion `tracking` (onglet « Visites du site »). Le contrat entre les deux applications est décrit dans `documentation.md` (copie du document du site `feature/07-panier-et-comptes/backoffice-commandes.md`).

Après l'envoi, tout se passe au magasin, et le site ne fait rien de ces étapes :
1. confirmer au client la disponibilité, le délai et le prix ;
2. encaisser le règlement total ;
3. commander chez la marque ;
4. prévenir le client quand c'est arrivé ;
5. remettre la commande au client.

## Objectif produit

Donner au magasin un écran « Commandes web » pour :
- voir les demandes arrivées, en particulier celles dont l'e-mail à la vente n'est pas parti ;
- suivre chaque demande : statut, prix confirmé, délai, paiements, note interne, historique ;
- prévenir automatiquement le client, dans sa langue, aux étapes clés ;
- rattacher la demande à une fiche Client du backoffice ;
- traiter les questions posées depuis les fiches et repérer les paniers abandonnés ;
- saisir les prix d'achat et les frais de livraison de chaque article (coûts internes, jamais montrés au client) pour calculer la marge, et faire apparaître les commandes web dans le résultat du dashboard (colonne « Web ») et dans les encaissements du jour.

## Phasage

- **Phase A (cette feature)** : lecture, suivi, paiements, e-mails, alertes, questions, paniers, marge. Elle comprend aussi la facture, émise au passage à « Réglée » et jointe à l'e-mail (voir `03-facture-mentions-legales.md`). Elle a été avancée à la demande de l'utilisateur, sans attendre le ticket 23.
- **Phase B (plus tard)** : avoirs (annulation d'une facture émise) et alignement sur le ticket 23 (branche `feature/23-conformite-factures`, non fusionnée).

## Ce qui est écrit dans la base du site

Seulement `commandes.statut`, `commandes.total_confirme` et `commandes.updated_at`, voir `documentation.md` § 5. Le reste du suivi vit dans la base du backoffice.

## Hors périmètre (phase A)

- La facture « achat » (phase B).
- Les mouvements de stock : les articles du site (`slug`, `immat`) ne sont pas reliés au catalogue `Article`.
- Les relances automatiques des paniers abandonnés : la liste sert à relancer à la main.
- Toute modification des lignes d'une commande : elles restent la copie figée de la demande du client.

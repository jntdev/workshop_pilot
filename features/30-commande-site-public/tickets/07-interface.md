# Ticket 07 : Interface « Commandes web »

**Type** : Frontend (Inertia + React + SCSS BEM)

## Tâches

- [ ] Navigation (`MainLayout.tsx`) : lien « Commandes web » avec un badge (nouvelles commandes + questions non traitées), rafraîchi toutes les 60 s.
- [ ] Page `Vente/Commandes/Index`, trois onglets :
  - **Commandes** : filtres de statut avec compteurs, recherche, liste, bandeau si des e-mails à la vente ne sont pas partis ;
  - **Questions** : liste, filtre « non traitées » / « toutes », bouton « Traitée », bouton « Tout marquer comme traité » (questions d'avant cet écran) ;
  - **Paniers** : paniers non vides, avec le compte client s'il y en a un.
- [ ] Page `Vente/Commandes/Show` :
  - en-tête (numéro, date à l'heure de Paris, contact, langue, alerte e-mail à la vente) ;
  - articles (vignette, résumé, options, détail repliable, lien vers la configuration, badge « Prix à vérifier ») ;
  - changement de statut via une fenêtre :
    - pour **Confirmée**, prix, délai et fiche Client ;
    - pour tous les statuts, annonce de l'e-mail et de sa langue ;
  - paiements (ajout, suppression, reste dû, proposition « Passer à Réglée ») ;
  - note interne, historique, autres commandes du client.
- [ ] Encart « Commandes web » sur le Dashboard (onglet Activité).
- [ ] États « non configuré » et « injoignable » gérés comme dans `WebsiteVisitsPanel`.
- [ ] SCSS `resources/scss/vente/_commandes.scss`.

## Critères d'acceptation

- `npm run build` passe sans erreur TypeScript.
- Passer une commande à Confirmée avec un prix modifié affiche le nouveau prix sur la fiche, et dans « Mon compte » côté site.

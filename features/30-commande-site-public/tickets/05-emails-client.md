# Ticket 05 : E-mails au client, en 4 langues

**Type** : Backend / Mail

## Tâches

- [ ] Mailable `App\Mail\CommandeStatutMail` (commande + statut) :
  - Reply-To : `config('company.vente_email')` (env `VENTE_EMAIL`) ;
  - sujet traduit ;
  - vues HTML et texte.
- [ ] Vues `resources/views/emails/commande-statut.blade.php` et `commande-statut-texte.blade.php`, au style des e-mails du site (fond `#f5eee2`, carte blanche, accent `#e95a1a`). Contenu :
  - **commun** : salutation, numéro, rappel des articles (`velo`, résumé, options), lien vers « Mon compte » (`{SITE_PUBLIC_URL}/{locale}/compte`), coordonnées du magasin ;
  - **Confirmée** : prix confirmé (et rappel du total demandé s'il diffère), délai, invitation à régler la totalité au magasin ou par virement, avec le RIB (`config('location.rib')`) et le numéro de commande en libellé ;
  - **Réglée** : montant reçu, suite des étapes ;
  - **Prête** : adresse du magasin ;
  - **Annulée** : message neutre, mention du remboursement si un règlement a été reçu.
- [ ] Traductions `lang/{fr,en,de,nl}/commandes.php`.
- [ ] Config `company.vente_email` et `services.site_public.url` (env `SITE_PUBLIC_URL`), documentées dans `.env.example`.

## Critères d'acceptation

- Un e-mail envoyé pour une commande en `de` est entièrement en allemand (sujet et corps).
- Aucun texte en dur dans les vues : tout passe par `__()`.

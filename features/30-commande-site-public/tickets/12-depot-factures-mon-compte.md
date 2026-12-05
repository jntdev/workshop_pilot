# Ticket 12 : Copie des factures dans « Mon compte »

**Type** : Backend / Frontend
**Référence** : `../documentation.md` § 7 (`factures`, écrite par le backoffice)

## Tâches

- [ ] Modèle `FactureDeposee` (connexion `tracking`, table `factures` du site).
- [ ] Colonne `commande_factures.deposee_sur_site_le`.
- [ ] Service `DepotFactureSite` :
  - `deposer()` : `insertOrIgnore` avec le PDF tel qu'émis, emise_le en UTC ;
  - `tenterDeposer()` : signale l'échec sans rien bloquer.
- [ ] Dépôt automatique après l'émission (changement de statut et émission manuelle).
- [ ] `POST /api/commandes/{commande}/facture/depot` : nouvelle tentative de dépôt.
- [ ] Commande `commandes:deposer-factures` (`--toutes`).
- [ ] Carte « Facture » : visible dans « Mon compte » depuis le …, ou bouton « Déposer maintenant ».
- [ ] Schéma de test : table `factures` dans `CreatesSitePublicSchema`.

## Critères d'acceptation

- Passer une commande à « Réglée » dépose la copie (numéro, type `facture`, total TTC, PDF) dans la table du site.
- Si le dépôt échoue, la vente passe quand même et l'échec est signalé. Le bouton ou la commande le rattrapent sans doublon.
- Tests : `CommandeFactureTest` (dépôt, échec puis reprise, commande).

# Ticket 10 : Facture des commandes web

**Type** : Backend / PDF / Frontend
**Référence** : `../03-facture-mentions-legales.md` (mentions obligatoires et décisions)

## Tâches

- [ ] `config/company.php` : `legal_form` (SAS), `siren`, `siret` du siège (984 374 736 00010), adresse « Chateaubriand ».
- [ ] Numérotation commune `App\Services\Facturation\NumerotationFactures`, sous verrou (`facture_sequences`). `Quote::convertToInvoice()` l'utilise.
- [ ] Table `commande_factures` (numéro unique, instantané JSON, totaux, chemin du PDF, `avoir_a_etablir_le`) et modèle `CommandeFacture`.
- [ ] `App\Services\Commandes\EmissionFactureCommande` :
  - instantané (vendeur, client, commande, lignes avec remise ou ajustement, TVA, paiements, mentions) ;
  - PDF archivé ;
  - adresse reportée sur la fiche Client si elle n'en a pas.
- [ ] Vue `pdf/commande-facture.blade.php`, inspirée de `pdf/quote.blade.php`, avec toutes les mentions du § 1 à 6.
- [ ] `CommandeStatutUpdater` :
  - émission au passage d'un statut non vendu à un statut vendu (422 sans informations de facturation) ;
  - signalement « avoir à établir » en sortant des statuts vendus, levé en y revenant.
- [ ] Validation `facture.*` (`ValidatesFactureClient`) : adresse obligatoire sauf opposition d'un particulier ; raison sociale pour un professionnel ; formats du SIREN et du n° de TVA.
- [ ] `POST /api/commandes/{commande}/facture` : émission manuelle d'une commande vendue sans facture.
- [ ] `GET /vente/commandes/{commande}/facture` : PDF.
- [ ] E-mail « Réglée » : facture en pièce jointe et phrase « facture jointe » dans les 4 langues.
- [ ] Interface :
  - informations de facturation dans la fenêtre de statut ;
  - carte « Facture » (PDF, acquittée, alerte avoir, émission manuelle).

## Critères d'acceptation

- Passer une commande à « Réglée » sans adresse (et sans opposition) est refusé. Avec les informations, la facture `AAAAMMJJ-N` est émise, archivée et jointe à l'e-mail.
- Un devis facturé le même jour qu'une commande web prend le numéro suivant, sans doublon.
- Un prix confirmé inférieur au total demandé apparaît en ligne « Remise accordée ». Total HT + TVA = Total TTC.
- Repasser la commande à « Annulée » signale un avoir à établir. Revenir à « Réglée » garde la même facture.
- Tests : `CommandeFactureTest`, `NumerotationFacturesTest`, et les tests existants des devis facturés et des commandes web.

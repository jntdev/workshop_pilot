# Facture des commandes web : mentions légales obligatoires

Liste établie le 11 octobre 2026. **À faire valider par l'expert-comptable avant la première facture.**

Sources :
- fiche Service Public « Mentions obligatoires sur une facture » (vérifiée par l'administration le 11 août 2026) ;
- CGI, annexe II, art. 242 nonies A ;
- code de commerce, art. L441-9 ;
- code de la consommation, art. L211-2, et décret n° 2021-609 ;
- BOFiP (TVA sur les acomptes) ;
- registre des entreprises (API recherche-entreprises).

Envers un particulier, une facture n'est pas obligatoire dans tous les cas. Mais une facture émise doit comporter toutes les mentions qui s'appliquent. Une mention absente ou inexacte expose à une amende de 15 € par omission, plafonnée au quart du montant de la facture.

## 1. Vendeur

| Mention | Valeur pour Les Vélos d'Armor | Remarque |
|---|---|---|
| Dénomination sociale | LES VELOS D'ARMOR | Registre |
| Forme juridique et capital social | **SAS** au capital de 1 000 € | Registre : nature juridique 5710 = SAS. Capital : à confirmer sur le Kbis |
| Adresse du siège | 23 avenue Chateaubriand, 22500 Paimpol | Registre |
| SIREN, immatriculation RCS | 984 374 736, RCS Saint-Brieuc | Greffe à confirmer sur le Kbis |
| SIRET du siège | **984 374 736 00010** | Registre (1 seul établissement) |
| N° de TVA intracommunautaire | FR57 984 374 736 | Clé de contrôle vérifiée |
| Adresse de facturation | Seulement si elle diffère du siège | Non concerné |

## 2. Client

| Mention | Quand | Pour les commandes web |
|---|---|---|
| Nom complet | Toujours | Champ `nom` de la commande, ou fiche Client |
| Adresse | Toujours, sauf **opposition d'un particulier** | **Le site ne la demande pas** : à saisir à l'émission. Sinon, cocher « le client s'oppose à l'affichage de son adresse » |
| Dénomination sociale (raison sociale) | Client professionnel | À saisir à l'émission |
| N° de TVA intracommunautaire du client | Client professionnel assujetti, sauf facture ≤ 150 € HT | À saisir à l'émission |
| SIREN du client | Client professionnel : obligatoire pour les PME à partir du 1er septembre 2027 | À saisir à l'émission (dès maintenant si connu) |
| N° de bon de commande | S'il a été émis par l'acheteur | Numéro de commande du site (`CMD-…`), affiché en référence |

## 3. Facture

| Mention | Pour les commandes web |
|---|---|
| Numéro unique, issu d'une séquence chronologique et continue (séries distinctes possibles) | Série dédiée, attribuée sous verrou à l'émission. Un numéro attribué ne se supprime jamais |
| Date d'émission | Date de l'émission (passage à « Réglée ») |
| Date de la vente (livraison) ou du versement de l'acompte, si elle diffère de la date d'émission | Date du ou des règlements. Depuis 2023, la TVA est exigible à l'encaissement des acomptes sur livraisons de biens. Les biens doivent alors être désignés précisément |
| Nature des opérations : biens, services ou mixte | « Livraison de biens ». Obligatoire pour les PME au 1er septembre 2027, affichée dès maintenant |
| Adresse de livraison, si elle diffère de l'adresse du client | « Retrait au magasin », avec l'adresse du magasin. Même calendrier |

## 4. Lignes et montants

| Mention | Pour les commandes web |
|---|---|
| Désignation précise : nature, marque, référence | Ex. : « Vélo · Neomouv ADONIS 3 · 500 Wh · Bleu gris · Taille M · réf. VDA-XXXXXX », avec les options choisies |
| Quantité | `quantite` |
| Prix unitaire HT | Prix TTC du site ramené en HT, TVA 20 % |
| Taux de TVA applicable | 20 % |
| Réductions (rabais, remises, ristournes) acquises au moment de la vente | Ligne « Remise » quand le prix confirmé est inférieur au total demandé |
| Majorations facturées (transport, emballage) | Aucune : la livraison fournisseur reste un coût interne, jamais facturé |
| Total HT, montant de TVA par taux, total TTC | Calculés depuis le montant dû |

## 5. Règlement

| Mention | Quand | Pour les commandes web |
|---|---|---|
| Date d'échéance | Toujours | Facture réglée : « Facture acquittée le … », avec le détail des paiements |
| Escompte pour paiement anticipé, ou « néant » | Client professionnel | « Escompte pour paiement anticipé : néant », affiché pour tous |
| Taux des pénalités de retard | Client professionnel | Taux configuré (au moins 3 fois le taux d'intérêt légal), affiché pour tous |
| Indemnité forfaitaire de 40 € pour frais de recouvrement | Client professionnel uniquement | Affichée seulement pour un client professionnel |

## 6. Mentions particulières

| Mention | Applicable ? |
|---|---|
| Garantie légale de conformité : existence et durée (2 ans minimum) | **Oui, à afficher.** Elle est obligatoire pour les « articles de sport » vendus au consommateur (décret 2021-609). Rattacher les vélos à cette catégorie est une interprétation, et l'obligation vise d'abord les ventes en établissement. On l'affiche dans tous les cas : elle est sans risque |
| « TVA non applicable, art. 293 B du CGI » (franchise) | Non : l'entreprise est assujettie |
| « Autoliquidation », « Autofacturation » | Non |
| « Option pour le paiement de la taxe d'après les débits » | Non : livraisons de biens |
| Éco-participation | **À vérifier** avec l'expert-comptable et les fournisseurs pour les VAE et leurs batteries. La fiche ne la cite que pour les équipements électriques et électroniques (DEEE) et l'ameublement |
| Assurance professionnelle | Non : elle vise les activités qui imposent une assurance (artisans, notamment du bâtiment) |

## 7. Règles de gestion

- **Facture figée à l'émission** : vendeur, client, lignes, montants et mentions sont recopiés dans un instantané. Le PDF est toujours produit depuis cet instantané, jamais depuis les données courantes (config, fiche client, commande).
- **Aucune suppression ni modification** après l'émission. Une correction ou une annulation passe par un **avoir** qui cite la facture d'origine.
- **Conservation** : 10 ans (code de commerce), sous leur forme d'origine.
- **Langue** : facture en français. L'e-mail « Réglée » qui la joint reste dans la langue du client.

## 8. Décisions de mise en œuvre (11 octobre 2026)

- **Identité confirmée** par l'utilisateur d'après le Kbis : SAS au capital de 1 000 €, RCS Saint-Brieuc, SIRET 984 374 736 00010. Corrigé dans `config/company.php` : `legal_form`, `siren`, `siret`.
- **Émission** : automatique au passage d'un statut non vendu à un statut vendu (réglée, commandée, prête, retirée), s'il n'y a pas encore de facture. La fenêtre de statut demande alors :
  - le nom du client et son adresse (ou l'opposition d'un particulier) ;
  - pour un professionnel, sa raison sociale, son SIREN et son n° de TVA.

  L'adresse est reportée sur la fiche Client si elle n'en a pas. Une commande déjà vendue sans facture peut être facturée par le bouton « Émettre la facture ».
- **Numérotation** : **même série que l'atelier** (choix de l'utilisateur), `AAAAMMJJ-N`. Le numéro est attribué sous verrou (table `facture_sequences`) : plus grand numéro du jour, factures atelier (supprimées comprises) et factures web confondues, + 1. `Quote::convertToInvoice()` passe désormais par ce même service (`App\Services\Facturation\NumerotationFactures`).
  - **Risque préexistant, non corrigé** : les devis non facturés reçoivent eux aussi une référence `AAAAMMJJ-N` (`QuoteController::generateReference()`), dans la même colonne unique que les numéros de facture. Facturer un devis peut donc buter sur la référence d'un autre devis créé le même jour. À traiter à part, par exemple avec un préfixe distinct pour les devis.
- **Instantané** : `commande_factures.instantane` contient vendeur, client, commande, lignes, TVA, paiements et mentions. Le PDF (`resources/views/pdf/commande-facture.blade.php`) ne lit que l'instantané. Il est archivé dans `storage/app/private/factures/commandes/AAAA/` et servi par `/vente/commandes/{id}/facture`.
- **Pénalités et escompte** : affichés pour tous, comme sur les factures atelier. **Indemnité de 40 €** : clients professionnels seulement. **Garantie légale de conformité** : particuliers seulement.
- **E-mail « Réglée »** : joint la facture (PDF en français) et l'annonce dans la langue du client.
- **Avoir : plus tard** (choix de l'utilisateur). Si la commande sort des statuts vendus, la facture est signalée « avoir à établir » (`avoir_a_etablir_le`), à traiter à la main en attendant. Si elle y revient, le signalement est levé et la même facture reste valable.

### Copie dans « Mon compte » (11 octobre 2026)

Le site a ajouté une table `factures` (feature 07 du site, `documentation.md` § 7). À chaque émission, le backoffice y dépose une copie : numéro, date, total TTC et PDF tel qu'émis. Le client connecté la télécharge depuis « Mon compte ».
- Le dépôt passe par `App\Services\Commandes\DepotFactureSite`, idempotent car le numéro est unique côté site.
- Un échec ne bloque pas la vente : la fiche affiche « Pas encore visible dans « Mon compte » » avec un bouton « Déposer maintenant ».
- `php artisan commandes:deposer-factures` dépose les factures manquantes (option `--toutes` pour tout redéposer).
- En production, le compte MySQL du backoffice a besoin de `GRANT SELECT, INSERT ON factures`.

### Numéros de série et bon de livraison (11 octobre 2026)

- **Numéros de série** :
  - VAE : n° du vélo et n° de la batterie ;
  - vélo musculaire : n° du vélo ;
  - accessoire : aucun ;
  - n° de marquage (Paravol, Bicycode…) : facultatif.

  Ils sont saisis **à la réception des vélos**, dans la carte « Réception » ou dans la fenêtre « Prête à retirer », qui les exige.
- La nature de chaque ligne est **choisie à la main**. Elle est pré-remplie par une estimation : Neomouv et NCM donnent un VAE, Mavic un accessoire ; une batterie, un moteur ou une famille « E-… » signalent aussi un VAE.
- La **facture reste émise à « Réglée », sans numéros de série** : le vélo n'est souvent pas encore commandé à ce moment-là, et une facture émise ne se modifie plus.
- Les numéros figurent sur le **bon de livraison**, émis au passage à « Retirée ». Il cite la facture, se signe par le client au retrait et est figé une fois émis.

## 9. Écarts constatés sur la facture actuelle des devis (pour le ticket 23)

- Forme juridique absente.
- « SIRET : 984 374 736 » affichait en fait le SIREN. C'est corrigé par la configuration (11 octobre 2026), qui donne désormais 984 374 736 00010.
- Adresse du client facultative, alors qu'elle est obligatoire sauf opposition d'un particulier.
- Pas de mention d'escompte (« Escompte pour paiement anticipé : néant »).
- Pas de date de réalisation de la prestation quand elle diffère de la date de facture.
- PDF régénéré depuis les données courantes : une ancienne facture peut changer.
- Numérotation `AAAAMMJJ-N`, remise à zéro chaque jour : sa continuité est à faire valider.
- La branche `feature/23-conformite-factures` a de mauvaises valeurs par défaut : `legal_form = SARL` (le registre dit SAS) et `siret = …00019` (le registre dit …00010).

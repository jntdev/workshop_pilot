# Tickets — Feature 30 : Commandes du site public dans le backoffice (phase A)

Contexte, modèle de données et arbitrages : voir `../00-contexte.md`, `../01-modele-donnees.md`, `../02-arbitrages.md`. Contrat avec le site : `../documentation.md`.

## Ordre d'exécution

| # | Ticket | Dépend de |
|---|--------|-----------|
| 01 | [Site public : prix confirmé et index](01-site-total-confirme.md) | — |
| 02 | [Modèles du site en lecture (`tracking`) et enum de statut](02-modeles-site.md) | 01 |
| 03 | [Tables de suivi du backoffice](03-tables-suivi.md) | — |
| 04 | [Services : changement de statut, rapprochement Client](04-services.md) | 02, 03 |
| 05 | [E-mails au client, en 4 langues](05-emails-client.md) | 02 |
| 06 | [API Commandes web](06-api.md) | 04, 05 |
| 07 | [Interface « Commandes web »](07-interface.md) | 06 |
| 08 | [Tests](08-tests.md) | 02 à 06 |
| 09 | [Prix d'achat, livraison et marge dans le dashboard](09-couts-et-marge.md) | 03, 04, 06, 07 |
| 10 | [Facture des commandes web](10-facture.md) | 04, 05, 09 |
| 11 | [Numéros de série et bon de livraison](11-numeros-serie-bon-livraison.md) | 10 |
| 12 | [Copie des factures dans « Mon compte »](12-depot-factures-mon-compte.md) | 10 |

Le ticket 01 se fait dans le repo du site (`lesvelosdarmor`, branche `panier`).

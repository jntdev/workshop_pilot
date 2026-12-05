# Ticket 06 : API Commandes web

**Type** : Backend / API

## Tâches

- [ ] Trait de contrôleur pour la base du site :
  - base non configurée : `{ configured: false }` en lecture, 503 en écriture ;
  - base injoignable (`QueryException`) : `report()` puis 503 avec un message en français.
- [ ] Routes `routes/api.php` (groupe `web`, `auth`), routes fixes avant `{commande}` :
  ```
  GET    /api/commandes                          liste (statut, q, page) + compteurs par statut
  GET    /api/commandes/compteurs                badge et dashboard
  GET    /api/commandes/questions                questions des fiches (filtre traitées / non traitées)
  POST   /api/commandes/questions/traiter-tout    marque toutes les questions restantes (historique d'avant l'écran)
  POST   /api/commandes/questions/{id}/traitement
  DELETE /api/commandes/questions/{id}/traitement
  GET    /api/commandes/paniers                  paniers non vides
  GET    /api/commandes/{commande}               détail
  PUT    /api/commandes/{commande}/statut
  PUT    /api/commandes/{commande}/suivi         note interne, délai
  POST   /api/commandes/{commande}/paiements
  DELETE /api/commandes/{commande}/paiements/{paiement}
  ```
- [ ] Form Requests avec messages en français : `ChangeCommandeStatutRequest`, `UpdateCommandeSuiviRequest`, `StoreCommandePaiementRequest`.
- [ ] Le détail renvoie :
  - articles, suivi, paiements, historique, fiche Client liée ;
  - suggestion de rapprochement (fiche trouvée ou identité proposée) ;
  - autres commandes du même e-mail ou du même compte.
- [ ] Pages Inertia `routes/web.php` : `/vente/commandes` (`Vente/Commandes/Index`) et `/vente/commandes/{id}` (`Vente/Commandes/Show`).

## Critères d'acceptation

- Non authentifié : 401 sur toutes les routes API.
- Un paiement d'une autre commande passé dans l'URL renvoie 404.
- Un statut inconnu renvoie 422.

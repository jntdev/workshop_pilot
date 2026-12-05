# Ticket 02 : Modèles du site en lecture (`tracking`) et enum de statut

**Type** : Backend

## Tâches

- [ ] Helper `App\Services\Tracking\TrackingConnection::isConfigured()`, réutilisé par `WebsiteVisitsReport::isConfigured()`.
- [ ] Enum `App\Enums\CommandeStatut` (7 cas en TitleCase) avec `label()` et `notifieLeClient()`.
- [ ] Modèle `Commande` (`$connection = 'tracking'`) :
  - casts `statut` (enum), `email_envoye_le`, `total`, `total_confirme` ;
  - relations `articles()`, `compteClient()`, `suivi()`, `paiements()`, `changementsStatut()` ;
  - méthodes `montantDu()`, `totalRegle()`, `resteADu()`.
- [ ] Modèle `CommandeArticle` : casts JSON, `estConfigurableAdris()`.
- [ ] Modèles `CompteClient` (`users`, colonnes non sensibles seulement), `DemandeRecontact`, `Panier`, `PanierArticle`.
- [ ] Factories pour `Commande`, `CommandeArticle`, `DemandeRecontact`, `Panier`, `PanierArticle`, `CompteClient` (utilisées par les tests).

## Critères d'acceptation

- Aucun modèle du site ne lit `password`, `remember_token` ni `code_*`.
- `CommandeArticle::estConfigurableAdris()` est vrai pour `adris-rouleur-axp2|v:…|1:…,4:…,` et faux pour `adonis-3|c:Bleu gris` ou `mavic-comete-sl|v:HR2703|c:Gris|t:`.
- L'onglet « Visites du site » fonctionne toujours (tests `WebsiteVisits` verts).

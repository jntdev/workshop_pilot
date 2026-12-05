# Ticket 04 : Services — changement de statut, rapprochement Client

**Type** : Backend

## Tâches

- [ ] `App\Services\Commandes\ClientRapprocheur` :
  - `trouver(Commande): ?Client` : par e-mail, sinon par téléphone (9 derniers chiffres) ;
  - `proposerIdentite(string $nom): array{prenom, nom}` : le premier mot devient le prénom ;
  - `creer(Commande, prenom, nom): Client` avec `origine_contact` = « Site web ».
- [ ] `App\Services\Commandes\CommandeStatutUpdater::changer(Commande, CommandeStatut, User, array $donnees)` :
  - pour `Confirmee` :
    - écrit `total_confirme` (prix saisi, total demandé par défaut) ;
    - enregistre `delai_semaines` ;
    - rattache la fiche Client choisie, ou en crée une ;
  - écrit côté site uniquement `statut`, `total_confirme` et `updated_at` ;
  - ajoute une ligne à `commande_changements_statut` ;
  - si `notifieLeClient()`, envoie l'e-mail dans `commandes.locale` (try/catch) et note `email_client_envoye_le` ;
  - retourne si l'e-mail est parti.

## Critères d'acceptation

- Un changement de statut ne modifie aucune autre colonne de `commandes`.
- Un échec d'envoi de l'e-mail n'annule ni le statut ni l'historique, et il est signalé.
- Confirmer une commande dont l'e-mail correspond à une fiche Client la rattache sans créer de doublon.

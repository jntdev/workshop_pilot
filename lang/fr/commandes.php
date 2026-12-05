<?php

/*
| E-mails au client d'une commande web du site public (App\Mail\CommandeStatutMail), envoyés dans la langue de sa demande.
| Mêmes clés dans lang/{fr,en,de,nl}/commandes.php.
*/

return [
    'sujets' => [
        'confirmee' => 'Votre commande :numero est confirmée',
        'reglee' => 'Règlement reçu pour votre commande :numero',
        'prete' => 'Votre commande :numero est prête à retirer',
        'annulee' => 'Votre commande :numero est annulée',
    ],
    'titres' => [
        'confirmee' => 'Commande confirmée',
        'reglee' => 'Règlement bien reçu',
        'prete' => 'Votre commande vous attend',
        'annulee' => 'Commande annulée',
    ],
    'intros' => [
        'confirmee' => 'Bonne nouvelle : nous confirmons votre commande n° :numero. Voici le prix et le délai.',
        'reglee' => 'Merci ! Nous avons bien reçu votre règlement pour la commande n° :numero.',
        'prete' => 'Votre commande n° :numero est arrivée au magasin. Vous pouvez venir la retirer aux heures d\'ouverture.',
        'annulee' => 'Votre commande n° :numero a été annulée.',
    ],
    'email' => [
        'bonjour' => 'Bonjour :nom,',
        'prix_confirme' => 'Prix confirmé : :montant',
        'prix_modifie' => 'Ce prix remplace le total de :total indiqué dans votre demande.',
        'delai' => 'Délai : :delai',
        'delai_semaines' => '{0} disponible tout de suite|{1} environ :count semaine|[2,*] environ :count semaines',
        'reglement' => 'Pour lancer la commande, merci de régler la totalité, soit :montant, au magasin ou par virement.',
        'virement' => 'Coordonnées pour le virement',
        'iban' => 'IBAN : :iban',
        'bic' => 'BIC : :bic',
        'titulaire' => 'Titulaire : :titulaire',
        'libelle' => 'Libellé du virement : :numero',
        'montant_recu' => 'Montant reçu : :montant',
        'suite_reglee' => 'Nous vous prévenons dès que votre commande est prête à retirer au magasin.',
        'facture_jointe' => 'Votre facture n° :numero est jointe à cet e-mail.',
        'retrait' => 'Retrait au magasin',
        'remboursement' => 'Vous avez déjà effectué un règlement : nous revenons vers vous pour le rembourser.',
        'recapitulatif' => 'Votre commande',
        'options' => 'Options choisies',
        'configuration' => 'Voir toute la configuration',
        'suivi_compte' => 'Suivre votre commande dans votre compte',
        'repondre' => 'Une question ? Répondez simplement à cet e-mail.',
        'signature' => 'L\'équipe :magasin',
    ],
];

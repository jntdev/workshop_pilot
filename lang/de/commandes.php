<?php

/*
| E-Mails an den Kunden einer Bestellung über die Website (App\Mail\CommandeStatutMail), in der Sprache seiner Anfrage.
| Gleiche Schlüssel in lang/{fr,en,de,nl}/commandes.php.
*/

return [
    'sujets' => [
        'confirmee' => 'Ihre Bestellung :numero ist bestätigt',
        'reglee' => 'Zahlung für Ihre Bestellung :numero erhalten',
        'prete' => 'Ihre Bestellung :numero ist abholbereit',
        'annulee' => 'Ihre Bestellung :numero wurde storniert',
    ],
    'titres' => [
        'confirmee' => 'Bestellung bestätigt',
        'reglee' => 'Zahlung erhalten',
        'prete' => 'Ihre Bestellung wartet auf Sie',
        'annulee' => 'Bestellung storniert',
    ],
    'intros' => [
        'confirmee' => 'Gute Nachricht: Wir bestätigen Ihre Bestellung Nr. :numero. Hier sind Preis und Lieferzeit.',
        'reglee' => 'Vielen Dank! Wir haben Ihre Zahlung für die Bestellung Nr. :numero erhalten.',
        'prete' => 'Ihre Bestellung Nr. :numero ist im Geschäft eingetroffen. Sie können sie während der Öffnungszeiten abholen.',
        'annulee' => 'Ihre Bestellung Nr. :numero wurde storniert.',
    ],
    'email' => [
        'bonjour' => 'Guten Tag :nom,',
        'prix_confirme' => 'Bestätigter Preis: :montant',
        'prix_modifie' => 'Dieser Preis ersetzt die in Ihrer Anfrage angegebene Summe von :total.',
        'delai' => 'Lieferzeit: :delai',
        'delai_semaines' => '{0} sofort verfügbar|{1} etwa :count Woche|[2,*] etwa :count Wochen',
        'reglement' => 'Damit wir die Bestellung aufgeben können, bitten wir Sie, den Gesamtbetrag von :montant im Geschäft oder per Überweisung zu bezahlen.',
        'virement' => 'Bankverbindung für die Überweisung',
        'iban' => 'IBAN: :iban',
        'bic' => 'BIC: :bic',
        'titulaire' => 'Kontoinhaber: :titulaire',
        'libelle' => 'Verwendungszweck: :numero',
        'montant_recu' => 'Erhaltener Betrag: :montant',
        'suite_reglee' => 'Wir benachrichtigen Sie, sobald Ihre Bestellung im Geschäft abholbereit ist.',
        'facture_jointe' => 'Ihre Rechnung Nr. :numero ist dieser E-Mail beigefügt (auf Französisch).',
        'retrait' => 'Abholung im Geschäft',
        'remboursement' => 'Sie haben bereits eine Zahlung geleistet: Wir melden uns bei Ihnen, um sie zu erstatten.',
        'recapitulatif' => 'Ihre Bestellung',
        'options' => 'Gewählte Optionen',
        'configuration' => 'Gesamte Konfiguration ansehen',
        'suivi_compte' => 'Ihre Bestellung in Ihrem Konto verfolgen',
        'repondre' => 'Eine Frage? Antworten Sie einfach auf diese E-Mail.',
        'signature' => 'Ihr Team von :magasin',
    ],
];

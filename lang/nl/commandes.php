<?php

/*
| E-mails aan de klant van een bestelling via de website (App\Mail\CommandeStatutMail), in de taal van de aanvraag.
| Dezelfde sleutels in lang/{fr,en,de,nl}/commandes.php.
*/

return [
    'sujets' => [
        'confirmee' => 'Uw bestelling :numero is bevestigd',
        'reglee' => 'Betaling ontvangen voor uw bestelling :numero',
        'prete' => 'Uw bestelling :numero ligt klaar om af te halen',
        'annulee' => 'Uw bestelling :numero is geannuleerd',
    ],
    'titres' => [
        'confirmee' => 'Bestelling bevestigd',
        'reglee' => 'Betaling ontvangen',
        'prete' => 'Uw bestelling ligt voor u klaar',
        'annulee' => 'Bestelling geannuleerd',
    ],
    'intros' => [
        'confirmee' => 'Goed nieuws: wij bevestigen uw bestelling nr. :numero. Hieronder vindt u de prijs en de levertijd.',
        'reglee' => 'Bedankt! Wij hebben uw betaling voor bestelling nr. :numero ontvangen.',
        'prete' => 'Uw bestelling nr. :numero is in de winkel aangekomen. U kunt ze tijdens de openingsuren afhalen.',
        'annulee' => 'Uw bestelling nr. :numero is geannuleerd.',
    ],
    'email' => [
        'bonjour' => 'Beste :nom,',
        'prix_confirme' => 'Bevestigde prijs: :montant',
        'prix_modifie' => 'Deze prijs vervangt het totaal van :total uit uw aanvraag.',
        'delai' => 'Levertijd: :delai',
        'delai_semaines' => '{0} meteen beschikbaar|{1} ongeveer :count week|[2,*] ongeveer :count weken',
        'reglement' => 'Om de bestelling te plaatsen, vragen wij u het volledige bedrag van :montant te betalen in de winkel of via overschrijving.',
        'virement' => 'Gegevens voor de overschrijving',
        'iban' => 'IBAN: :iban',
        'bic' => 'BIC: :bic',
        'titulaire' => 'Rekeninghouder: :titulaire',
        'libelle' => 'Mededeling: :numero',
        'montant_recu' => 'Ontvangen bedrag: :montant',
        'suite_reglee' => 'Wij laten u weten zodra uw bestelling klaarligt in de winkel.',
        'facture_jointe' => 'Uw factuur nr. :numero is bij deze e-mail gevoegd (in het Frans).',
        'retrait' => 'Afhalen in de winkel',
        'remboursement' => 'U hebt al een betaling gedaan: wij nemen contact met u op voor de terugbetaling.',
        'recapitulatif' => 'Uw bestelling',
        'options' => 'Gekozen opties',
        'configuration' => 'Volledige configuratie bekijken',
        'suivi_compte' => 'Volg uw bestelling in uw account',
        'repondre' => 'Een vraag? Beantwoord gewoon deze e-mail.',
        'signature' => 'Het team van :magasin',
    ],
];

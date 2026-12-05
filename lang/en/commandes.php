<?php

/*
| Emails to the customer of a website order (App\Mail\CommandeStatutMail), sent in the language of their request.
| Same keys in lang/{fr,en,de,nl}/commandes.php.
*/

return [
    'sujets' => [
        'confirmee' => 'Your order :numero is confirmed',
        'reglee' => 'Payment received for your order :numero',
        'prete' => 'Your order :numero is ready for collection',
        'annulee' => 'Your order :numero has been cancelled',
    ],
    'titres' => [
        'confirmee' => 'Order confirmed',
        'reglee' => 'Payment received',
        'prete' => 'Your order is waiting for you',
        'annulee' => 'Order cancelled',
    ],
    'intros' => [
        'confirmee' => 'Good news: we confirm your order no. :numero. Here are the price and the lead time.',
        'reglee' => 'Thank you! We have received your payment for order no. :numero.',
        'prete' => 'Your order no. :numero has arrived in store. You can collect it during opening hours.',
        'annulee' => 'Your order no. :numero has been cancelled.',
    ],
    'email' => [
        'bonjour' => 'Hello :nom,',
        'prix_confirme' => 'Confirmed price: :montant',
        'prix_modifie' => 'This price replaces the total of :total shown in your request.',
        'delai' => 'Lead time: :delai',
        'delai_semaines' => '{0} available now|{1} about :count week|[2,*] about :count weeks',
        'reglement' => 'To place the order, please pay the full amount of :montant in store or by bank transfer.',
        'virement' => 'Bank transfer details',
        'iban' => 'IBAN: :iban',
        'bic' => 'BIC: :bic',
        'titulaire' => 'Account holder: :titulaire',
        'libelle' => 'Transfer reference: :numero',
        'montant_recu' => 'Amount received: :montant',
        'suite_reglee' => 'We will let you know as soon as your order is ready for collection in store.',
        'facture_jointe' => 'Your invoice no. :numero is attached to this email (in French).',
        'retrait' => 'Collection in store',
        'remboursement' => 'You have already made a payment: we will get back to you to refund it.',
        'recapitulatif' => 'Your order',
        'options' => 'Selected options',
        'configuration' => 'View the full configuration',
        'suivi_compte' => 'Track your order in your account',
        'repondre' => 'A question? Simply reply to this email.',
        'signature' => 'The :magasin team',
    ],
];

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Company Information
    |--------------------------------------------------------------------------
    |
    | Information légale de l'entreprise utilisée dans les documents PDF
    | (devis, factures, etc.)
    |
    */

    'name' => env('COMPANY_NAME', 'Les vélos d\'Armor'),
    'legal_name' => env('COMPANY_LEGAL_NAME', 'Les vélos d\'Armor'),
    // Registre des entreprises : nature juridique 5710 (SAS), confirmé par le Kbis
    'legal_form' => env('COMPANY_LEGAL_FORM', 'SAS'),
    'address' => env('COMPANY_ADDRESS', '23 avenue Chateaubriand'),
    'postal_code' => env('COMPANY_POSTAL_CODE', '22500'),
    'city' => env('COMPANY_CITY', 'Paimpol'),
    'country' => env('COMPANY_COUNTRY', 'France'),
    'phone' => env('COMPANY_PHONE', '06 36 19 61 75'),
    'email' => env('COMPANY_EMAIL', 'contact@lesvelosdarmor.bzh'),
    'vente_email' => env('VENTE_EMAIL', 'vente@lesvelosdarmor.bzh'),

    // Taux de TVA des ventes de vélos et accessoires (commandes web) : prix TTC → HT pour le CA et la marge
    'vente_tva_rate' => env('COMPANY_VENTE_TVA_RATE', 20),
    'siren' => env('COMPANY_SIREN', '984 374 736'),
    // SIRET du siège (SIREN + NIC), d'après le registre des entreprises
    'siret' => env('COMPANY_SIRET', '984 374 736 00010'),
    'tva_number' => env('COMPANY_TVA_NUMBER', 'FR57 984 374 736'),
    'rcs' => env('COMPANY_RCS', 'RCS Saint-Brieuc 984 374 736'),
    'capital' => env('COMPANY_CAPITAL', '1 000'),

    // Tarif horaire de la main d'œuvre atelier, en centimes TTC (60 €/h, indiqué par le gérant le 2026-10-14)
    'hourly_rate_ttc' => (int) env('COMPANY_HOURLY_RATE_TTC', 6000),

    /*
    |--------------------------------------------------------------------------
    | Payment Terms
    |--------------------------------------------------------------------------
    |
    | Conditions de paiement par défaut
    |
    */

    'payment_terms' => env('COMPANY_PAYMENT_TERMS', '30'),
    'payment_terms_text' => env('COMPANY_PAYMENT_TERMS_TEXT', 'Paiement à 30 jours'),

    /*
    |--------------------------------------------------------------------------
    | Late Payment Penalties
    |--------------------------------------------------------------------------
    |
    | Pénalités de retard de paiement
    |
    */

    'late_payment_penalty_rate' => env('COMPANY_LATE_PAYMENT_PENALTY_RATE', '10'),
    'late_payment_fixed_compensation' => env('COMPANY_LATE_PAYMENT_FIXED_COMPENSATION', '40'),

    /*
    |--------------------------------------------------------------------------
    | Quote Validity
    |--------------------------------------------------------------------------
    |
    | Durée de validité par défaut des devis (en jours)
    |
    */

    'quote_validity_days' => env('COMPANY_QUOTE_VALIDITY_DAYS', '30'),

];

{{-- Facture d'une commande web (App\Services\Commandes\EmissionFactureCommande), inspirée de pdf/quote.blade.php.
     Tout vient de l'instantané figé à l'émission : ne jamais lire ici la configuration ni les données courantes.
     Mentions obligatoires : features/30-commande-site-public/03-facture-mentions-legales.md --}}
@php
    $i = $facture->instantane;
    $vendeur = $i['vendeur'];
    $client = $i['client'];
    $mentions = $i['mentions'];
    $euros = fn ($montant) => number_format((float) $montant, 2, ',', ' ').' €';
    $date = fn (?string $jour) => $jour ? \Carbon\Carbon::parse($jour)->format('d/m/Y') : '—';
    $resteARegler = round((float) $facture->total_ttc - (float) $i['total_regle'], 2);
    $dernierPaiement = collect($i['paiements'])->max('date');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facture {{ $facture->numero }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; line-height: 1.5; color: #333; margin: 0; padding: 5px 20px 150px; }
        .header { text-align: center; margin-bottom: 5px; }
        .header h1 { margin: 0 0 3px; font-size: 24px; color: #333; }
        .header .reference { font-size: 14px; color: #666; }
        .contact-row { width: 100%; margin-bottom: 15px; padding: 10px 0 8px; border-top: 2px solid #333; border-bottom: 2px solid #333; }
        .contact-row:after { content: ""; display: table; clear: both; }
        .contact-row > div { width: 48%; font-size: 11px; float: left; min-height: 90px; }
        .contact-row > div:first-child { margin-right: 4%; }
        .contact-row h3 { margin: 0 0 6px; font-size: 14px; color: #333; }
        .contact-row p { margin: 2px 0; color: #555; }
        .contact-label { font-size: 9px; text-transform: uppercase; color: #999; margin-bottom: 2px; }
        .info-box { margin-bottom: 15px; padding: 8px 12px; background-color: #f8f9fa; border: 1px solid #e9ecef; border-radius: 4px; font-size: 11px; }
        .info-box:after { content: ""; display: table; clear: both; }
        .info-box-col { float: left; width: 50%; }
        .info-row { padding: 1px 0; }
        .info-label { font-weight: bold; color: #555; }
        .section-title { font-size: 14px; font-weight: bold; color: #333; border-bottom: 1px solid #ddd; padding-bottom: 3px; margin: 0 0 8px; }
        table.lignes { width: 100%; border-collapse: collapse; }
        table.lignes th { background-color: #f5f5f5; font-weight: bold; text-align: left; padding: 6px; border: 1px solid #ddd; font-size: 10px; }
        table.lignes td { padding: 6px; border: 1px solid #ddd; font-size: 10px; vertical-align: top; }
        .nombre { text-align: right; white-space: nowrap; }
        .ligne-details { color: #666; font-size: 9px; margin-top: 2px; }
        .summary-row { width: 100%; margin-top: 15px; }
        .summary-row:after { content: ""; display: table; clear: both; }
        .reglements { float: left; width: 55%; font-size: 11px; }
        .reglements-title { font-weight: bold; margin-bottom: 4px; }
        .reglements table { width: 100%; border-collapse: collapse; }
        .reglements td { padding: 3px 0; border-bottom: 1px solid #eee; }
        .acquittee { margin-top: 8px; padding: 6px 8px; border: 1px solid #4CAF50; color: #2e7d32; font-weight: bold; border-radius: 3px; }
        .reste { margin-top: 8px; padding: 6px 8px; border: 1px solid #e65100; color: #e65100; font-weight: bold; border-radius: 3px; }
        .totals { float: right; width: 38%; }
        .totals table { width: 100%; border-collapse: collapse; }
        .totals td { padding: 6px 8px; border-bottom: 1px solid #ddd; font-size: 12px; }
        .totals .total td { font-weight: bold; font-size: 14px; background-color: #f5f5f5; border-top: 2px solid #333; }
        .conditions { clear: both; margin-top: 20px; padding-top: 10px; border-top: 1px solid #ddd; font-size: 9.5px; color: #555; }
        .conditions p { margin: 2px 0; }
        .legal-mentions { position: fixed; bottom: 0; left: 0; right: 0; padding: 10px 20px; border-top: 1px solid #ddd; font-size: 8.5px; color: #777; text-align: center; background-color: white; }
        .legal-mentions p { margin: 2px 0; }
    </style>
</head>
<body>
    <div class="header">
        <h1>FACTURE</h1>
        <div class="reference">N° {{ $facture->numero }}</div>
    </div>

    <div class="contact-row">
        <div>
            <div class="contact-label">Vendeur</div>
            <h3>{{ $vendeur['nom_commercial'] }}</h3>
            <p>{{ $vendeur['adresse'] }}</p>
            <p>{{ $vendeur['code_postal'] }} {{ $vendeur['ville'] }}</p>
            <p>Tél : {{ $vendeur['telephone'] }}</p>
            <p>Email : {{ $vendeur['email'] }}</p>
        </div>
        <div>
            <div class="contact-label">Client</div>
            @if($client['professionnel'])
                <h3>{{ $client['raison_sociale'] }}</h3>
                <p>À l'attention de {{ $client['nom'] }}</p>
            @else
                <h3>{{ $client['nom'] }}</h3>
            @endif
            @if($client['adresse'])
                <p style="white-space: pre-line;">{{ $client['adresse'] }}</p>
            @endif
            @if($client['siren'])
                <p>SIREN : {{ $client['siren'] }}</p>
            @endif
            @if($client['tva'])
                <p>N° TVA : {{ $client['tva'] }}</p>
            @endif
            @if($client['email'])
                <p>Email : {{ $client['email'] }}</p>
            @endif
            @if($client['telephone'])
                <p>Tél : {{ $client['telephone'] }}</p>
            @endif
        </div>
    </div>

    <div class="info-box">
        <div class="info-box-col">
            <div class="info-row"><span class="info-label">Date de facture :</span> {{ $facture->emise_le->format('d/m/Y') }}</div>
            @if($i['commande']['numero'])
                <div class="info-row"><span class="info-label">Commande :</span> {{ $i['commande']['numero'] }} du {{ $date($i['commande']['date']) }}</div>
            @endif
            <div class="info-row"><span class="info-label">Nature de l'opération :</span> {{ $mentions['nature'] }}</div>
        </div>
        <div class="info-box-col">
            <div class="info-row"><span class="info-label">Livraison :</span> {{ $mentions['livraison'] }}</div>
            @if($dernierPaiement && $dernierPaiement !== $facture->emise_le->toDateString())
                <div class="info-row"><span class="info-label">Date du règlement :</span> {{ $date($dernierPaiement) }}</div>
            @endif
            <div class="info-row"><span class="info-label">Conditions :</span> {{ $mentions['conditions'] }}</div>
        </div>
    </div>

    <h2 class="section-title">Articles</h2>
    <table class="lignes">
        <thead>
            <tr>
                <th style="width: 46%;">Désignation</th>
                <th class="nombre" style="width: 6%;">Qté</th>
                <th class="nombre" style="width: 12%;">Prix unit. HT</th>
                <th class="nombre" style="width: 8%;">TVA</th>
                <th class="nombre" style="width: 14%;">Total HT</th>
                <th class="nombre" style="width: 14%;">Total TTC</th>
            </tr>
        </thead>
        <tbody>
            @foreach($i['lignes'] as $ligne)
                <tr>
                    <td>
                        {{ $ligne['designation'] }}
                        @foreach($ligne['details'] as $detail)
                            <div class="ligne-details">{{ $detail }}</div>
                        @endforeach
                        @if($ligne['reference'])
                            <div class="ligne-details">Réf. {{ $ligne['reference'] }}</div>
                        @endif
                    </td>
                    <td class="nombre">{{ $ligne['quantite'] }}</td>
                    <td class="nombre">{{ $euros($ligne['prix_unitaire_ht']) }}</td>
                    <td class="nombre">{{ number_format((float) $ligne['taux_tva'], 0, ',', ' ') }} %</td>
                    <td class="nombre">{{ $euros($ligne['total_ht']) }}</td>
                    <td class="nombre">{{ $euros($ligne['total_ttc']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary-row">
        <div class="reglements">
            <div class="reglements-title">Règlements reçus</div>
            @if(count($i['paiements']) > 0)
                <table>
                    @foreach($i['paiements'] as $paiement)
                        <tr>
                            <td>{{ $date($paiement['date']) }}</td>
                            <td>{{ $paiement['mode'] }}</td>
                            <td class="nombre">{{ $euros($paiement['montant']) }}</td>
                        </tr>
                    @endforeach
                </table>
            @else
                <p>Aucun règlement reçu à la date de la facture.</p>
            @endif
            @if($resteARegler <= 0)
                <div class="acquittee">Facture acquittée le {{ $date($dernierPaiement ?? $facture->emise_le->toDateString()) }}</div>
            @else
                <div class="reste">Reste à régler : {{ $euros($resteARegler) }} — échéance le {{ $date($mentions['echeance']) }}</div>
            @endif
        </div>
        <div class="totals">
            <table>
                <tr>
                    <td>Total HT</td>
                    <td class="nombre">{{ $euros($facture->total_ht) }}</td>
                </tr>
                @foreach($i['tva'] as $tva)
                    <tr>
                        <td>TVA {{ number_format((float) $tva['taux'], 0, ',', ' ') }} % (base {{ $euros($tva['base_ht']) }})</td>
                        <td class="nombre">{{ $euros($tva['montant']) }}</td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td>Total TTC</td>
                    <td class="nombre">{{ $euros($facture->total_ttc) }}</td>
                </tr>
            </table>
        </div>
    </div>

    <div class="conditions">
        <p>{{ $mentions['escompte'] }}</p>
        <p>{{ $mentions['penalites'] }}</p>
        @if($mentions['indemnite'])
            <p>{{ $mentions['indemnite'] }}</p>
        @endif
        @if($mentions['garantie'])
            <p>{{ $mentions['garantie'] }}</p>
        @endif
    </div>

    <div class="legal-mentions">
        <p><strong>{{ $vendeur['denomination'] }}</strong> — {{ $vendeur['forme_juridique'] }} au capital de {{ $vendeur['capital'] }} € — Siège social : {{ $vendeur['adresse'] }}, {{ $vendeur['code_postal'] }} {{ $vendeur['ville'] }}</p>
        <p>SIREN {{ $vendeur['siren'] }} — {{ $vendeur['rcs'] }} — SIRET {{ $vendeur['siret'] }} — N° TVA intracommunautaire {{ $vendeur['tva'] }}</p>
    </div>
</body>
</html>

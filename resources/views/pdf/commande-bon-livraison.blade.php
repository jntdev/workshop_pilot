{{-- Bon de livraison d'une commande web (App\Services\Commandes\EmissionBonLivraison), émis au retrait.
     Tout vient de l'instantané figé : ne jamais lire ici la configuration ni les données courantes. --}}
@php
    $i = $bon->instantane;
    $vendeur = $i['vendeur'];
    $client = $i['client'];
    $date = fn (?string $jour) => $jour ? \Carbon\Carbon::parse($jour)->format('d/m/Y') : '—';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bon de livraison {{ $bon->numero }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; line-height: 1.5; color: #333; margin: 0; padding: 5px 20px 120px; }
        .header { text-align: center; margin-bottom: 5px; }
        .header h1 { margin: 0 0 3px; font-size: 22px; color: #333; }
        .header .reference { font-size: 14px; color: #666; }
        .contact-row { width: 100%; margin-bottom: 15px; padding: 10px 0 8px; border-top: 2px solid #333; border-bottom: 2px solid #333; }
        .contact-row:after { content: ""; display: table; clear: both; }
        .contact-row > div { width: 48%; font-size: 11px; float: left; min-height: 80px; }
        .contact-row > div:first-child { margin-right: 4%; }
        .contact-row h3 { margin: 0 0 6px; font-size: 14px; color: #333; }
        .contact-row p { margin: 2px 0; color: #555; }
        .contact-label { font-size: 9px; text-transform: uppercase; color: #999; margin-bottom: 2px; }
        .info-box { margin-bottom: 15px; padding: 8px 12px; background-color: #f8f9fa; border: 1px solid #e9ecef; border-radius: 4px; font-size: 11px; }
        .info-box:after { content: ""; display: table; clear: both; }
        .info-box-col { float: left; width: 50%; }
        .info-label { font-weight: bold; color: #555; }
        .section-title { font-size: 14px; font-weight: bold; color: #333; border-bottom: 1px solid #ddd; padding-bottom: 3px; margin: 0 0 8px; }
        table.lignes { width: 100%; border-collapse: collapse; }
        table.lignes th { background-color: #f5f5f5; font-weight: bold; text-align: left; padding: 6px; border: 1px solid #ddd; font-size: 10px; }
        table.lignes td { padding: 6px; border: 1px solid #ddd; font-size: 10px; vertical-align: top; }
        .nombre { text-align: right; white-space: nowrap; }
        .ligne-details { color: #666; font-size: 9px; margin-top: 2px; }
        .numeros { font-family: "Courier New", monospace; font-size: 10px; }
        .numeros div { margin: 1px 0; }
        .signatures { width: 100%; margin-top: 30px; }
        .signatures:after { content: ""; display: table; clear: both; }
        .signature { float: left; width: 44%; min-height: 90px; padding: 8px 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 10.5px; }
        .signature:first-child { margin-right: 4%; }
        .signature-title { font-weight: bold; margin-bottom: 4px; }
        .legal-mentions { position: fixed; bottom: 0; left: 0; right: 0; padding: 10px 20px; border-top: 1px solid #ddd; font-size: 8.5px; color: #777; text-align: center; background-color: white; }
        .legal-mentions p { margin: 2px 0; }
    </style>
</head>
<body>
    <div class="header">
        <h1>BON DE LIVRAISON</h1>
        <div class="reference">N° {{ $bon->numero }}</div>
    </div>

    <div class="contact-row">
        <div>
            <div class="contact-label">Vendeur</div>
            <h3>{{ $vendeur['nom_commercial'] }}</h3>
            <p>{{ $vendeur['adresse'] }}</p>
            <p>{{ $vendeur['code_postal'] }} {{ $vendeur['ville'] }}</p>
            <p>Tél : {{ $vendeur['telephone'] }}</p>
        </div>
        <div>
            <div class="contact-label">Client</div>
            @if($client['professionnel'] && $client['raison_sociale'])
                <h3>{{ $client['raison_sociale'] }}</h3>
                <p>À l'attention de {{ $client['nom'] }}</p>
            @else
                <h3>{{ $client['nom'] }}</h3>
            @endif
            @if($client['adresse'])
                <p style="white-space: pre-line;">{{ $client['adresse'] }}</p>
            @endif
            @if($client['telephone'])
                <p>Tél : {{ $client['telephone'] }}</p>
            @endif
        </div>
    </div>

    <div class="info-box">
        <div class="info-box-col">
            <div><span class="info-label">Date de remise :</span> {{ $bon->emis_le->format('d/m/Y') }}</div>
            <div><span class="info-label">Livraison :</span> {{ $i['livraison'] }}</div>
        </div>
        <div class="info-box-col">
            @if($i['commande']['numero'])
                <div><span class="info-label">Commande :</span> {{ $i['commande']['numero'] }} du {{ $date($i['commande']['date']) }}</div>
            @endif
            @if($i['facture'])
                <div><span class="info-label">Facture :</span> n° {{ $i['facture']['numero'] }} du {{ $date($i['facture']['date']) }}</div>
            @endif
        </div>
    </div>

    <h2 class="section-title">Articles remis</h2>
    <table class="lignes">
        <thead>
            <tr>
                <th style="width: 44%;">Désignation</th>
                <th class="nombre" style="width: 6%;">Qté</th>
                <th style="width: 50%;">Numéros</th>
            </tr>
        </thead>
        <tbody>
            @foreach($i['lignes'] as $ligne)
                <tr>
                    <td>
                        {{ $ligne['nature'] }} · {{ $ligne['designation'] }}
                        @foreach($ligne['details'] as $detail)
                            <div class="ligne-details">{{ $detail }}</div>
                        @endforeach
                        @if($ligne['reference'])
                            <div class="ligne-details">Réf. {{ $ligne['reference'] }}</div>
                        @endif
                    </td>
                    <td class="nombre">{{ $ligne['quantite'] }}</td>
                    <td class="numeros">
                        @forelse($ligne['unites'] as $rang => $unite)
                            <div>
                                @if(count($ligne['unites']) > 1)<strong>{{ $rang + 1 }}.</strong> @endif
                                Vélo : {{ $unite['velo'] ?? '—' }}
                                @if($ligne['a_une_batterie'])
                                    · Batterie : {{ $unite['batterie'] ?? '—' }}
                                @endif
                                @if($unite['marquage'] ?? null)
                                    · Marquage : {{ $unite['marquage'] }}
                                @endif
                            </div>
                        @empty
                            <div>—</div>
                        @endforelse
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="signatures">
        <div class="signature">
            <div class="signature-title">Le client</div>
            <div>Articles reçus en bon état le ___ / ___ / ______</div>
            <div style="margin-top: 6px;">Signature :</div>
        </div>
        <div class="signature">
            <div class="signature-title">Pour {{ $vendeur['nom_commercial'] }}</div>
            <div>Nom et signature :</div>
        </div>
    </div>

    <div class="legal-mentions">
        <p><strong>{{ $vendeur['denomination'] }}</strong> — {{ $vendeur['forme_juridique'] }} au capital de {{ $vendeur['capital'] }} € — Siège social : {{ $vendeur['adresse'] }}, {{ $vendeur['code_postal'] }} {{ $vendeur['ville'] }}</p>
        <p>SIREN {{ $vendeur['siren'] }} — {{ $vendeur['rcs'] }} — SIRET {{ $vendeur['siret'] }} — N° TVA intracommunautaire {{ $vendeur['tva'] }}</p>
    </div>
</body>
</html>

{{--
    Cartes cadeaux en PDF côté serveur (dompdf), pour l'API AI : téléchargement et envoi par mail.
    Même carte que GiftCardVisual.tsx, aux mêmes proportions (toutes les tailles en « u » = 1 % de la largeur de la carte) :
    - le fond (photo, arrondi crème, filet orange) est l'image fond-carte.jpg, tirée du rendu de la carte à l'écran :
      la refaire si le dessin de la carte change ;
    - les textes sont en Montserrat (police de repli de la carte à l'écran ; Avenir Next n'existe pas sur le serveur).
    Formats : A5 paysage, une carte par page ; A6, 4 cartes par page A4 paysage, bord à bord, à couper en croix.

    Variables : $feuilles (liste de pages, chacune une liste de cartes), $format ('a5' | 'a6'), $page (largeur, hauteur en mm),
    $carte (largeur, hauteur en mm), $colonnes.
--}}
@php
    $u = $carte['largeur'] / 100;
    $mm = fn (float $cqw) => round($cqw * $u, 3) . 'mm';
    $hauteurCqw = $carte['hauteur'] / $u;
    $piedCqw = 7;
    $montant = function ($value) {
        $value = (float) $value;
        $decimales = floor($value) == $value ? 0 : 2;

        return number_format($value, $decimales, ',', "\u{202F}") . "\u{00A0}€";
    };
    $fonts = resource_path('fonts/montserrat');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <style>
        @font-face { font-family: 'Montserrat'; font-weight: 400; src: url('{{ $fonts }}/Montserrat-Regular.ttf') format('truetype'); }
        @font-face { font-family: 'Montserrat'; font-weight: 700; src: url('{{ $fonts }}/Montserrat-Bold.ttf') format('truetype'); }
        @font-face { font-family: 'Montserrat'; font-weight: 800; src: url('{{ $fonts }}/Montserrat-ExtraBold.ttf') format('truetype'); }

        @page { size: {{ $page['largeur'] }}mm {{ $page['hauteur'] }}mm; margin: 0; }

        * { margin: 0; padding: 0; }

        body { font-family: 'Montserrat', sans-serif; color: #0b585d; }

        .feuille { position: relative; width: {{ $page['largeur'] }}mm; height: {{ $page['hauteur'] }}mm; overflow: hidden; page-break-after: always; }
        .feuille--derniere { page-break-after: auto; }

        .carte { position: absolute; width: {{ $carte['largeur'] }}mm; height: {{ $carte['hauteur'] }}mm; overflow: hidden; }
        .carte__fond { position: absolute; top: 0; left: 0; width: {{ $carte['largeur'] }}mm; height: {{ $carte['hauteur'] }}mm; }

        /* Colonne de droite : même boîte que .gift-card-visual__contenu (60 % de large, marges 3 / 3 / 3 / 4) */
        .carte__contenu { position: absolute; top: {{ $mm(3) }}; left: {{ $mm(44) }}; width: {{ $mm(53) }}; }
        .carte__contenu table { border-collapse: collapse; width: 100%; }
        .carte__contenu td { text-align: center; padding: 0; }
        .principal { height: {{ $mm($hauteurCqw - 6 - $piedCqw) }}; vertical-align: middle; }
        .pied { height: {{ $mm($piedCqw) }}; vertical-align: bottom; }

        table.entete { width: auto; margin: 0 auto {{ $mm(2.4) }}; }
        .entete td { vertical-align: middle; }
        .logo-cercle { width: {{ $mm(23.9) }}; height: {{ $mm(23.9) }}; border-radius: {{ $mm(11.95) }}; background: #ffffff; }
        .logo-cercle img { width: {{ $mm(23) }}; height: {{ $mm(23) }}; margin-top: {{ $mm(0.45) }}; }
        .titre { padding-left: {{ $mm(2.6) }} !important; text-align: left !important; }
        .surtitre { font-size: {{ $mm(2.6) }}; font-weight: 700; letter-spacing: {{ $mm(0.416) }}; text-transform: uppercase; white-space: nowrap; }
        .montant { font-size: {{ $mm(10) }}; font-weight: 800; line-height: 1; color: #e2621f; white-space: nowrap; }

        .pour { font-size: {{ $mm(2.8) }}; line-height: 1.2; margin-top: {{ $mm(0.6) }}; }
        .pour b { font-weight: 800; }
        .de { font-size: {{ $mm(1.9) }}; letter-spacing: {{ $mm(0.152) }}; text-transform: uppercase; opacity: 0.85; margin-top: {{ $mm(1.8) }}; }
        .donateur { font-size: {{ $mm(2.5) }}; font-weight: 700; line-height: 1.2; margin-top: {{ $mm(0.6) }}; }
        .code { font-family: 'DejaVu Sans Mono', monospace; font-size: {{ $mm(2.8) }}; font-weight: 700; letter-spacing: {{ $mm(0.224) }}; margin-top: {{ $mm(2.6) }}; }
        .code span { font-family: 'Montserrat', sans-serif; font-size: {{ $mm(1.4) }}; font-weight: 800; letter-spacing: {{ $mm(0.28) }}; text-transform: uppercase; color: #e2621f; padding-right: {{ $mm(0.8) }}; }

        .infos, .adresse { font-size: {{ $mm(1.6) }}; line-height: 1.4; }
        .adresse { opacity: 0.8; margin-top: {{ $mm(0.4) }}; }
    </style>
</head>
<body>
@foreach ($feuilles as $f => $cartes)
    <div class="feuille {{ $loop->last ? 'feuille--derniere' : '' }}">
        @foreach ($cartes as $i => $card)
            @php
                $offerte = $card->payment_method === 'don';
                $x = ($i % $colonnes) * $carte['largeur'];
                $y = intdiv($i, $colonnes) * $carte['hauteur'];
            @endphp
            <div class="carte" style="left: {{ $x }}mm; top: {{ $y }}mm;">
                <img class="carte__fond" src="{{ public_path('images/cartes-cadeaux/fond-carte.jpg') }}" alt="">
                <div class="carte__contenu">
                    <table>
                        <tr>
                            <td class="principal">
                                <table class="entete">
                                    <tr>
                                        <td><div class="logo-cercle"><img src="{{ public_path('images/cartes-cadeaux/logo-rond.png') }}" alt=""></div></td>
                                        <td class="titre">
                                            <div class="surtitre">Carte cadeau</div>
                                            <div class="montant">{{ $montant($card->initial_amount) }}</div>
                                        </td>
                                    </tr>
                                </table>
                                @if ($card->beneficiary_name)
                                    <div class="pour">Pour <b>{{ $card->beneficiary_name }}</b></div>
                                @endif
                                @if ($card->buyer_name || $offerte)
                                    <div class="de">{{ $offerte ? 'Offerte par' : 'De la part de' }}</div>
                                    <div class="donateur">{{ $card->buyer_name ?: "Les Vélos d'Armor" }}</div>
                                @endif
                                <div class="code"><span>Code</span>{{ $card->code }}</div>
                            </td>
                        </tr>
                        <tr>
                            <td class="pied">
                                <div class="infos">
                                    {{ $card->expires_at
                                        ? "Valable jusqu'au " . $card->expires_at->locale('fr')->translatedFormat('j F Y') . ', en une ou plusieurs fois'
                                        : 'Utilisable en une ou plusieurs fois' }}
                                </div>
                                <div class="adresse">23 avenue Châteaubriand, 22500 Paimpol · 06 36 19 61 75</div>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
@endforeach
</body>
</html>

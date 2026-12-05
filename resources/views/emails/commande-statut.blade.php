{{-- E-mail au client d'une commande web, dans sa langue, quand son statut change (App\Mail\CommandeStatutMail).
     Mise en page reprise des e-mails du site public. --}}
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
   <meta charset="utf-8">
   <title>{{ __("commandes.sujets.{$etape}", ['numero' => $commande->numero]) }}</title>
</head>
<body style="margin:0;padding:24px;background:#f5eee2;font-family:Arial,Helvetica,sans-serif;color:#1f3d3a;">
   <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:12px;">
      <tr>
         <td style="padding:24px 28px;">
            <p style="margin:0 0 4px;font-size:13px;color:#6b7d7a;">{{ $magasin['nom'] }}</p>
            <p style="margin:0 0 16px;font-size:22px;font-weight:bold;">{{ __("commandes.titres.{$etape}") }}</p>
            <p style="margin:0 0 6px;font-size:15px;">{{ __('commandes.email.bonjour', ['nom' => $commande->nom]) }}</p>
            <p style="margin:0 0 18px;font-size:15px;line-height:1.6;">{{ __("commandes.intros.{$etape}", ['numero' => $commande->numero]) }}</p>

            @if($etape === 'confirmee')
               <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 18px;background:#f5eee2;border-radius:8px;">
                  <tr>
                     <td style="padding:14px 18px;font-size:15px;line-height:1.7;">
                        <strong>{{ __('commandes.email.prix_confirme', ['montant' => $montantDu]) }}</strong>
                        @if($prixModifie)
                           <br><span style="font-size:13px;color:#6b7d7a;">{{ __('commandes.email.prix_modifie', ['total' => $totalDemande]) }}</span>
                        @endif
                        @if($delaiSemaines !== null)
                           <br>{{ __('commandes.email.delai', ['delai' => trans_choice('commandes.email.delai_semaines', $delaiSemaines, ['count' => $delaiSemaines])]) }}
                        @endif
                     </td>
                  </tr>
               </table>
               <p style="margin:0 0 8px;font-size:15px;line-height:1.6;">{{ __('commandes.email.reglement', ['montant' => $montantDu]) }}</p>
               @if(filled($rib['iban'] ?? null))
                  <p style="margin:0 0 18px;font-size:14px;line-height:1.7;">
                     <strong>{{ __('commandes.email.virement') }}</strong><br>
                     {{ __('commandes.email.iban', ['iban' => $rib['iban']]) }}<br>
                     {{ __('commandes.email.bic', ['bic' => $rib['bic']]) }}<br>
                     {{ __('commandes.email.titulaire', ['titulaire' => $rib['titulaire']]) }}<br>
                     {{ __('commandes.email.libelle', ['numero' => $commande->numero]) }}
                  </p>
               @endif
            @elseif($etape === 'reglee')
               <p style="margin:0 0 18px;font-size:15px;line-height:1.6;"><strong>{{ __('commandes.email.montant_recu', ['montant' => $totalRegle]) }}</strong><br>{{ __('commandes.email.suite_reglee') }}</p>
               @if($numeroFacture)
                  <p style="margin:0 0 18px;font-size:15px;line-height:1.6;">{{ __('commandes.email.facture_jointe', ['numero' => $numeroFacture]) }}</p>
               @endif
            @elseif($etape === 'prete')
               <p style="margin:0 0 4px;font-size:14px;font-weight:bold;">{{ __('commandes.email.retrait') }}</p>
               <p style="margin:0 0 18px;font-size:14px;line-height:1.6;">{{ $magasin['nom'] }}<br>{{ $magasin['adresse'] }}<br>{{ $magasin['telephone'] }}</p>
            @elseif($etape === 'annulee' && $aDejaRegle)
               <p style="margin:0 0 18px;font-size:15px;line-height:1.6;">{{ __('commandes.email.remboursement') }}</p>
            @endif

            <p style="margin:0 0 10px;font-size:15px;font-weight:bold;">{{ __('commandes.email.recapitulatif') }}</p>
            @foreach($commande->articles as $article)
               <p style="margin:0 0 2px;font-size:15px;font-weight:bold;">{{ $article->quantite }} × {{ $article->velo }}</p>
               <p style="margin:0 0 4px;font-size:14px;line-height:1.5;">{{ implode(' · ', $article->resume ?: ($article->details ?? [])) }}</p>
               @if($article->options)
                  <p style="margin:6px 0 2px;font-size:13px;font-weight:bold;">{{ __('commandes.email.options') }}</p>
                  <ul style="margin:0 0 4px;padding-left:18px;font-size:13px;line-height:1.6;">
                     @foreach($article->options as $option)
                        <li>{{ $option }}</li>
                     @endforeach
                  </ul>
               @endif
               <p style="margin:0 0 16px;font-size:14px;"><a href="{{ $article->lien }}" style="color:#e95a1a;">{{ __('commandes.email.configuration') }} ({{ $article->immat }})</a></p>
            @endforeach

            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;"><a href="{{ $lienCompte }}" style="color:#e95a1a;">{{ __('commandes.email.suivi_compte') }}</a></p>

            <p style="margin:0 0 4px;font-size:13px;color:#6b7d7a;">{{ __('commandes.email.repondre') }}</p>
            <p style="margin:0;font-size:13px;color:#6b7d7a;">{{ __('commandes.email.signature', ['magasin' => $magasin['nom']]) }} · {{ $magasin['adresse'] }} · {{ $magasin['telephone'] }}</p>
         </td>
      </tr>
   </table>
</body>
</html>

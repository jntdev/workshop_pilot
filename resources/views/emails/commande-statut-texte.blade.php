{{-- Version texte de l'e-mail au client d'une commande web (App\Mail\CommandeStatutMail). Texte brut : rien à échapper. --}}
{!! __("commandes.titres.{$etape}") !!}

{!! __('commandes.email.bonjour', ['nom' => $commande->nom]) !!}
{!! __("commandes.intros.{$etape}", ['numero' => $commande->numero]) !!}

@if($etape === 'confirmee')
{!! __('commandes.email.prix_confirme', ['montant' => $montantDu]) !!}
@if($prixModifie)
{!! __('commandes.email.prix_modifie', ['total' => $totalDemande]) !!}
@endif
@if($delaiSemaines !== null)
{!! __('commandes.email.delai', ['delai' => trans_choice('commandes.email.delai_semaines', $delaiSemaines, ['count' => $delaiSemaines])]) !!}
@endif

{!! __('commandes.email.reglement', ['montant' => $montantDu]) !!}
@if(filled($rib['iban'] ?? null))
{!! __('commandes.email.virement') !!}
{!! __('commandes.email.iban', ['iban' => $rib['iban']]) !!}
{!! __('commandes.email.bic', ['bic' => $rib['bic']]) !!}
{!! __('commandes.email.titulaire', ['titulaire' => $rib['titulaire']]) !!}
{!! __('commandes.email.libelle', ['numero' => $commande->numero]) !!}
@endif

@elseif($etape === 'reglee')
{!! __('commandes.email.montant_recu', ['montant' => $totalRegle]) !!}
{!! __('commandes.email.suite_reglee') !!}
@if($numeroFacture)
{!! __('commandes.email.facture_jointe', ['numero' => $numeroFacture]) !!}
@endif

@elseif($etape === 'prete')
{!! __('commandes.email.retrait') !!}
{!! $magasin['nom'] !!}, {!! $magasin['adresse'] !!} · {!! $magasin['telephone'] !!}

@elseif($etape === 'annulee' && $aDejaRegle)
{!! __('commandes.email.remboursement') !!}

@endif
{!! __('commandes.email.recapitulatif') !!}
@foreach($commande->articles as $article)
{!! $article->quantite !!} × {!! $article->velo !!}
  {!! implode(' · ', $article->resume ?: ($article->details ?? [])) !!}
@if($article->options)
  {!! __('commandes.email.options') !!}
@foreach($article->options as $option)
  - {!! $option !!}
@endforeach
@endif
  {!! __('commandes.email.configuration') !!} ({!! $article->immat !!})
  {!! $article->lien !!}

@endforeach
{!! __('commandes.email.suivi_compte') !!}
{!! $lienCompte !!}

{!! __('commandes.email.repondre') !!}
{!! __('commandes.email.signature', ['magasin' => $magasin['nom']]) !!} · {!! $magasin['adresse'] !!} · {!! $magasin['telephone'] !!}

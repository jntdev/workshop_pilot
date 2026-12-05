<?php

namespace App\Mail;

use App\Enums\CommandeStatut;
use App\Models\Commande;
use App\Models\CommandeFacture;
use App\Services\Commandes\EmissionFactureCommande;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * E-mail au client d'une commande web quand son statut change (confirmée, réglée, prête, annulée),
 * dans la langue de sa demande : textes dans `lang/{fr,en,de,nl}/commandes.php`.
 * L'e-mail « Réglée » joint la facture (PDF en français).
 */
class CommandeStatutMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @var list<string> */
    public const LOCALES = ['fr', 'en', 'de', 'nl'];

    public function __construct(
        public Commande $commande,
        public CommandeStatut $statut,
    ) {}

    public static function localePour(Commande $commande): string
    {
        return in_array($commande->locale, self::LOCALES, true) ? $commande->locale : 'fr';
    }

    public static function formaterMontant(int|float $montant): string
    {
        $decimales = fmod((float) $montant, 1.0) === 0.0 ? 0 : 2;

        return number_format((float) $montant, $decimales, ',', ' ').' €';
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address(config('company.vente_email'), config('company.name'))],
            subject: __("commandes.sujets.{$this->statut->value}", ['numero' => $this->commande->numero]),
        );
    }

    public function content(): Content
    {
        $suivi = $this->commande->suivi;

        return new Content(
            view: 'emails.commande-statut',
            text: 'emails.commande-statut-texte',
            with: [
                'commande' => $this->commande,
                'etape' => $this->statut->value,
                'montantDu' => self::formaterMontant($this->commande->montantDu()),
                'totalDemande' => self::formaterMontant($this->commande->total),
                'prixModifie' => $this->commande->total_confirme !== null && $this->commande->total_confirme !== $this->commande->total,
                'totalRegle' => self::formaterMontant($this->commande->totalRegle()),
                'aDejaRegle' => $this->commande->totalRegle() > 0,
                'delaiSemaines' => $suivi?->delai_semaines,
                'rib' => config('location.rib'),
                'magasin' => [
                    'nom' => config('company.name'),
                    'adresse' => config('company.address').', '.config('company.postal_code').' '.config('company.city'),
                    'telephone' => config('company.phone'),
                ],
                'lienCompte' => config('services.site_public.url').'/'.self::localePour($this->commande).'/compte',
                'numeroFacture' => $this->factureJointe()?->numero,
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $facture = $this->factureJointe();

        if ($facture === null) {
            return [];
        }

        $emission = app(EmissionFactureCommande::class);

        return [
            Attachment::fromData(fn () => $emission->contenuPdf($facture), $emission->nomFichier($facture))
                ->withMime('application/pdf'),
        ];
    }

    private function factureJointe(): ?CommandeFacture
    {
        return $this->statut === CommandeStatut::Reglee ? $this->commande->facture : null;
    }
}

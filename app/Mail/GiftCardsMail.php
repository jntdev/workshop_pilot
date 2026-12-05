<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Une ou plusieurs cartes cadeaux en PDF (GiftCardPdf), envoyées par l'API AI. Signé au nom du gérant.
 */
class GiftCardsMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $subjectLine,
        public string $body,
        public string $pdf,
        public string $filename,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.gift-cards');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->pdf, $this->filename)->withMime('application/pdf'),
        ];
    }

    /** Objet proposé quand l'appel n'en donne pas */
    public static function defaultSubject(int $count): string
    {
        return $count > 1 ? "Vos cartes cadeaux Les Vélos d'Armor" : "Votre carte cadeau Les Vélos d'Armor";
    }

    /** Message proposé quand l'appel n'en donne pas */
    public static function defaultBody(int $count): string
    {
        $cartes = $count > 1
            ? "les {$count} cartes cadeaux des Vélos d'Armor. Elles s'utilisent"
            : "la carte cadeau des Vélos d'Armor. Elle s'utilise";

        return "Bonjour,\n\nVeuillez trouver ci-joint {$cartes} au magasin, en une ou plusieurs fois : "
            .'il suffit de présenter la carte ou son code.';
    }
}

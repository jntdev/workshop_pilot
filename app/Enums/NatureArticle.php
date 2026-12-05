<?php

namespace App\Enums;

use App\Models\CommandeArticle;

/**
 * Nature d'un article de commande web, choisie par le magasin à la réception : elle fixe les numéros à relever
 * (VAE : vélo et batterie ; vélo musculaire : vélo ; accessoire : aucun).
 */
enum NatureArticle: string
{
    case Vae = 'vae';
    case Velo = 'velo';
    case Accessoire = 'accessoire';

    public function label(): string
    {
        return match ($this) {
            self::Vae => 'Vélo à assistance électrique',
            self::Velo => 'Vélo',
            self::Accessoire => 'Accessoire',
        };
    }

    public function aUnNumeroDeSerie(): bool
    {
        return $this !== self::Accessoire;
    }

    public function aUneBatterie(): bool
    {
        return $this === self::Vae;
    }

    /**
     * Estimation proposée au magasin, qui confirme ou corrige :
     * Neomouv et NCM ne vendent que des VAE, Mavic que des accessoires ; ailleurs, une batterie (Wh), un moteur ou une
     * famille « E-… » d'Adris signalent un VAE.
     */
    public static function estimer(CommandeArticle $article): self
    {
        $velo = mb_strtolower($article->velo);
        $texte = mb_strtolower($article->configuration.' '.implode(' ', $article->details ?? []).' '.implode(' ', $article->resume ?? []));

        return match (true) {
            str_starts_with($velo, 'neomouv') || str_starts_with($velo, 'ncm') => self::Vae,
            str_starts_with($velo, 'mavic') => self::Accessoire,
            str_contains($article->slug, '-e-') || preg_match('/\d\s?wh\b|batterie|moteur|assistance/u', $texte) === 1 => self::Vae,
            default => self::Velo,
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $nature) => ['value' => $nature->value, 'label' => $nature->label()], self::cases());
    }
}

<?php

namespace App\Services\GiftCards;

use App\Models\GiftCard;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

/**
 * PDF des cartes cadeaux fabriqué par le serveur (vue pdf.gift-cards), pour l'API AI :
 * - a5 : une carte par page A5 paysage (210 × 148 mm), le format à joindre à un mail ;
 * - a6 : 4 cartes par page A4 paysage (297 × 210 mm), bord à bord, à couper en croix au milieu.
 * La page Cartes cadeaux du workshop fabrique son propre PDF dans le navigateur (lib/giftCardPdf.ts).
 */
class GiftCardPdf
{
    public const FORMATS = ['a5', 'a6'];

    /** @var array<string, array{page: array{largeur: float, hauteur: float}, carte: array{largeur: float, hauteur: float}, colonnes: int, par_page: int}> */
    private const GABARITS = [
        'a5' => ['page' => ['largeur' => 210, 'hauteur' => 148], 'carte' => ['largeur' => 210, 'hauteur' => 148], 'colonnes' => 1, 'par_page' => 1],
        'a6' => ['page' => ['largeur' => 297, 'hauteur' => 210], 'carte' => ['largeur' => 148.5, 'hauteur' => 105], 'colonnes' => 2, 'par_page' => 4],
    ];

    /**
     * @param  Collection<int, GiftCard>  $cards
     */
    public function render(Collection $cards, string $format): string
    {
        $gabarit = self::GABARITS[$format];

        return Pdf::loadView('pdf.gift-cards', [
            'feuilles' => $cards->values()->chunk($gabarit['par_page'])->map->values(),
            'format' => $format,
            'page' => $gabarit['page'],
            'carte' => $gabarit['carte'],
            'colonnes' => $gabarit['colonnes'],
        ])->setPaper([0, 0, $gabarit['page']['largeur'] * 72 / 25.4, $gabarit['page']['hauteur'] * 72 / 25.4])->output();
    }

    /**
     * @param  Collection<int, GiftCard>  $cards
     */
    public function filename(Collection $cards, string $format): string
    {
        return $cards->count() === 1
            ? sprintf('carte-cadeau-%s.pdf', $cards->first()->code)
            : sprintf('cartes-cadeaux-%s-%s.pdf', strtoupper($format), now()->format('Y-m-d'));
    }

    public function pageCount(int $cardCount, string $format): int
    {
        return (int) ceil($cardCount / self::GABARITS[$format]['par_page']);
    }
}

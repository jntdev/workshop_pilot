<?php

namespace Tests\Unit\Commandes;

use App\Enums\NatureArticle;
use App\Models\CommandeArticle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class NatureArticleTest extends TestCase
{
    /**
     * @return array<string, array{string, string, string, list<string>, NatureArticle}>
     */
    public static function articles(): array
    {
        return [
            'Neomouv' => ['Neomouv LINARIA NG', 'linaria-ng', 'linaria-ng|c:Bordeaux|t:S/M', [], NatureArticle::Vae],
            'NCM' => ['NCM Munich N8C', 'ncm-munich-n8c', 'ncm-munich-n8c|c:Noir', [], NatureArticle::Vae],
            'Mavic' => ['Mavic Comete 55/65', 'mavic-comete-55-65', 'mavic-comete-55-65|v:ns|c:|t:', [], NatureArticle::Accessoire],
            'Adris de route' => ['Adris ROULEUR AXP2', 'adris-rouleur-axp2', 'adris-rouleur-axp2|v:1|1:a,', ['Transmission : Force AXS'], NatureArticle::Velo],
            'Adris électrique' => ['Adris E-ENDURANCE AXP', 'adris-e-endurance-axp', 'adris-e-endurance-axp|v:1|1:a,', [], NatureArticle::Vae],
            'Batterie dans la configuration' => ['MMR X-BOLT', 'mmr-x-bolt', 'mmr-x-bolt|v:630wh|c:Noir|t:M', [], NatureArticle::Vae],
        ];
    }

    #[Test]
    #[DataProvider('articles')]
    public function it_estimates_the_nature_of_an_article(string $velo, string $slug, string $configuration, array $details, NatureArticle $attendue): void
    {
        $article = (new CommandeArticle)->forceFill(compact('velo', 'slug', 'configuration', 'details') + ['resume' => []]);

        $this->assertSame($attendue, NatureArticle::estimer($article));
    }

    #[Test]
    public function only_bikes_have_serial_numbers_and_only_e_bikes_a_battery(): void
    {
        $this->assertTrue(NatureArticle::Vae->aUnNumeroDeSerie());
        $this->assertTrue(NatureArticle::Vae->aUneBatterie());
        $this->assertTrue(NatureArticle::Velo->aUnNumeroDeSerie());
        $this->assertFalse(NatureArticle::Velo->aUneBatterie());
        $this->assertFalse(NatureArticle::Accessoire->aUnNumeroDeSerie());
    }
}

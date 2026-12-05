<?php

namespace Tests\Unit\Commandes;

use App\Models\CommandeArticle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class CommandeArticleTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function configurations(): array
    {
        return [
            'Adris configurable' => ['adris-rouleur-axp2|v:15679169593669|1:ml7v7ui3-59i,4:mpuw9ok6-7pn,', true],
            'Adris configurable de série' => ['adris-vitesse-axr2|v:15671608410437|1:mkmp129l-hur,3:mljnxpkf-vw6,|s:42', true],
            'Neomouv couleur seule' => ['adonis-3|c:Bleu gris', false],
            'Neomouv ordre libre' => ['pomera|c:Vert|v:14071', false],
            'Accessoire Mavic' => ['mavic-comete-sl|v:HR2703|c:Gris|t:', false],
            'Linaria complet' => ['linaria-ng|v:489.6wh|c:Bordeaux|t:S/M', false],
        ];
    }

    #[Test]
    #[DataProvider('configurations')]
    public function it_detects_configurable_adris_bikes(string $configuration, bool $estConfigurable): void
    {
        $article = (new CommandeArticle)->forceFill(['configuration' => $configuration]);

        $this->assertSame($estConfigurable, $article->estConfigurableAdris());
    }
}

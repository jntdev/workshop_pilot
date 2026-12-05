<?php

namespace Tests\Unit\Commandes;

use App\Services\Commandes\ClientRapprocheur;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ClientRapprocheurTest extends TestCase
{
    #[Test]
    public function it_proposes_the_first_word_as_first_name(): void
    {
        $rapprocheur = new ClientRapprocheur;

        $this->assertSame(['prenom' => 'Marie', 'nom' => 'Le Goff'], $rapprocheur->proposerIdentite('  Marie   Le Goff '));
        $this->assertSame(['prenom' => '', 'nom' => 'Dupont'], $rapprocheur->proposerIdentite('Dupont'));
        $this->assertSame(['prenom' => '', 'nom' => ''], $rapprocheur->proposerIdentite('  '));
    }

    #[Test]
    public function phone_numbers_in_any_format_share_the_same_key(): void
    {
        $rapprocheur = new ClientRapprocheur;

        $this->assertSame('612345678', $rapprocheur->cleTelephone('06 12 34 56 78'));
        $this->assertSame('612345678', $rapprocheur->cleTelephone('+33612345678'));
        $this->assertSame('612345678', $rapprocheur->cleTelephone('06.12.34.56.78'));
        $this->assertNull($rapprocheur->cleTelephone('1234'));
        $this->assertNull($rapprocheur->cleTelephone(null));
    }

    #[Test]
    public function it_formats_french_numbers_like_hand_typed_records(): void
    {
        $rapprocheur = new ClientRapprocheur;

        $this->assertSame('06 12 34 56 78', $rapprocheur->formaterTelephone('0612345678'));
        $this->assertSame('+33612345678', $rapprocheur->formaterTelephone('+33612345678'));
    }
}

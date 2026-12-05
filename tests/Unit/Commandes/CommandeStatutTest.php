<?php

namespace Tests\Unit\Commandes;

use App\Enums\CommandeStatut;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class CommandeStatutTest extends TestCase
{
    #[Test]
    public function it_knows_the_seven_statuses_of_the_public_site(): void
    {
        $this->assertSame(
            ['nouvelle', 'confirmee', 'reglee', 'commandee', 'prete', 'retiree', 'annulee'],
            array_map(fn (CommandeStatut $statut) => $statut->value, CommandeStatut::cases()),
        );
    }

    #[Test]
    public function only_four_statuses_notify_the_client(): void
    {
        $notifies = array_values(array_filter(CommandeStatut::cases(), fn (CommandeStatut $statut) => $statut->notifieLeClient()));

        $this->assertSame([CommandeStatut::Confirmee, CommandeStatut::Reglee, CommandeStatut::Prete, CommandeStatut::Annulee], $notifies);
    }

    #[Test]
    public function an_order_is_sold_from_paid_to_collected(): void
    {
        $vendues = array_values(array_filter(CommandeStatut::cases(), fn (CommandeStatut $statut) => $statut->estVendue()));

        $this->assertSame([CommandeStatut::Reglee, CommandeStatut::Commandee, CommandeStatut::Prete, CommandeStatut::Retiree], $vendues);
    }
}

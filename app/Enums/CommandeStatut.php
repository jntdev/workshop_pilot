<?php

namespace App\Enums;

/**
 * Statut d'une demande de commande du site public (`commandes.statut`).
 * Le site ne connaît que ces 7 valeurs : en ajouter une demande aussi son libellé dans `lang/{fr,en,de,nl}/compte.php` du site.
 */
enum CommandeStatut: string
{
    case Nouvelle = 'nouvelle';
    case Confirmee = 'confirmee';
    case Reglee = 'reglee';
    case Commandee = 'commandee';
    case Prete = 'prete';
    case Retiree = 'retiree';
    case Annulee = 'annulee';

    public function label(): string
    {
        return match ($this) {
            self::Nouvelle => 'Nouvelle',
            self::Confirmee => 'Confirmée',
            self::Reglee => 'Réglée',
            self::Commandee => 'Commandée',
            self::Prete => 'Prête à retirer',
            self::Retiree => 'Retirée',
            self::Annulee => 'Annulée',
        };
    }

    /**
     * Statuts dont le passage envoie un e-mail au client, dans sa langue.
     */
    public function notifieLeClient(): bool
    {
        return in_array($this, [self::Confirmee, self::Reglee, self::Prete, self::Annulee], true);
    }

    /**
     * Statuts d'une commande vendue : réglée, puis commandée, prête, retirée. Y entrer compte la marge de la commande
     * dans le dashboard (mois du passage) ; en sortir (retour à nouvelle, confirmée ou annulée) la retire.
     */
    public function estVendue(): bool
    {
        return in_array($this, [self::Reglee, self::Commandee, self::Prete, self::Retiree], true);
    }

    /**
     * @return list<array{value: string, label: string, notifie_le_client: bool, est_vendue: bool}>
     */
    public static function options(): array
    {
        return array_map(fn (self $statut) => [
            'value' => $statut->value,
            'label' => $statut->label(),
            'notifie_le_client' => $statut->notifieLeClient(),
            'est_vendue' => $statut->estVendue(),
        ], self::cases());
    }
}

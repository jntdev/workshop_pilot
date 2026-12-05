<?php

namespace App\Services\Commandes;

use App\Models\Client;
use App\Models\Commande;

/**
 * Rattache une demande de commande du site public à une fiche Client du backoffice : par e-mail, sinon par
 * téléphone, sinon en créant la fiche.
 */
class ClientRapprocheur
{
    public const ORIGINE_CONTACT = 'Site web';

    public function trouver(Commande $commande): ?Client
    {
        return Client::query()->where('email', mb_strtolower(trim($commande->email)))->first()
            ?? $this->trouverParTelephone($commande->telephone);
    }

    /**
     * Les fiches Client ont des téléphones en texte libre (« 06 12 34 56 78 ») : on présélectionne en SQL avec un
     * motif tolérant aux séparateurs, puis on compare les clés en PHP.
     */
    public function trouverParTelephone(?string $telephone): ?Client
    {
        $cle = $this->cleTelephone($telephone);

        if ($cle === null) {
            return null;
        }

        return Client::query()
            ->where('telephone', 'like', '%'.implode('%', str_split($cle)))
            ->orderBy('id')
            ->get()
            ->first(fn (Client $client) => $this->cleTelephone($client->telephone) === $cle);
    }

    /**
     * Les 9 derniers chiffres : « 06 12 34 56 78 », « 0612345678 » et « +33612345678 » ont la même clé.
     */
    public function cleTelephone(?string $telephone): ?string
    {
        $chiffres = preg_replace('/\D/', '', (string) $telephone);

        return strlen($chiffres) >= 9 ? substr($chiffres, -9) : null;
    }

    /**
     * Le site n'a qu'un champ « Nom et prénom » : on propose le premier mot comme prénom, corrigeable avant création.
     *
     * @return array{prenom: string, nom: string}
     */
    public function proposerIdentite(string $nomComplet): array
    {
        $mots = preg_split('/\s+/', trim($nomComplet), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($mots) < 2) {
            return ['prenom' => '', 'nom' => $mots[0] ?? ''];
        }

        return ['prenom' => array_shift($mots), 'nom' => implode(' ', $mots)];
    }

    public function creer(Commande $commande, string $prenom, string $nom): Client
    {
        return Client::query()->create([
            'prenom' => trim($prenom),
            'nom' => trim($nom),
            'telephone' => $this->formaterTelephone($commande->telephone),
            'email' => mb_strtolower(trim($commande->email)),
            'origine_contact' => self::ORIGINE_CONTACT,
            'commentaires' => "Fiche créée depuis la commande web {$commande->numero}.",
        ]);
    }

    /**
     * « 0612345678 » devient « 06 12 34 56 78 », comme les fiches saisies à la main ; les autres formats restent tels quels.
     */
    public function formaterTelephone(string $telephone): string
    {
        return preg_match('/^0\d{9}$/', $telephone) === 1
            ? implode(' ', str_split($telephone, 2))
            : $telephone;
    }
}

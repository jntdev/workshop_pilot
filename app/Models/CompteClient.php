<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Compte client du site public (table `users`, connexion `tracking`). Sans rapport avec les utilisateurs du backoffice.
 * Seules les colonnes non sensibles sont lues : jamais `password`, `remember_token` ni `code_*`.
 */
class CompteClient extends Model
{
    /** @use HasFactory<\Database\Factories\CompteClientFactory> */
    use HasFactory;

    /** @var list<string> */
    public const COLONNES_LISIBLES = ['id', 'name', 'email', 'telephone', 'role', 'email_verified_at', 'created_at'];

    protected $connection = 'tracking';

    protected $table = 'users';

    protected $hidden = ['password', 'remember_token', 'code_hash', 'code_expire_le', 'code_essais'];

    protected static function booted(): void
    {
        static::addGlobalScope('colonnesLisibles', fn (Builder $query) => $query->select(
            array_map(fn (string $colonne) => $query->qualifyColumn($colonne), self::COLONNES_LISIBLES)
        ));
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
        ];
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class, 'user_id');
    }
}

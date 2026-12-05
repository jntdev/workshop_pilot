<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carte cadeau vendue au magasin. Le solde n'est modifié que par les méthodes de cette classe, qui écrivent
 * chacune un mouvement (émission, utilisation, recrédit, annulation) dans la même transaction.
 */
class GiftCard extends Model
{
    /** @use HasFactory<\Database\Factories\GiftCardFactory> */
    use HasFactory;

    /** Caractères du code : sans 0/O ni 1/I/L, pour être lus et recopiés sans erreur */
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    protected $fillable = [
        'code',
        'initial_amount',
        'balance',
        'client_id',
        'buyer_name',
        'beneficiary_name',
        'payment_method',
        'issued_at',
        'expires_at',
        'note',
        'cancelled_at',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'initial_amount' => 'decimal:2',
            'balance' => 'decimal:2',
            'issued_at' => 'datetime',
            'expires_at' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(GiftCardMovement::class)->orderBy('id');
    }

    public static function generateCode(): string
    {
        do {
            $code = 'CC-'.self::randomChunk().'-'.self::randomChunk();
        } while (self::query()->where('code', $code)->exists());

        return $code;
    }

    private static function randomChunk(): string
    {
        $alphabet = self::CODE_ALPHABET;

        return collect(range(1, 4))->map(fn () => $alphabet[random_int(0, strlen($alphabet) - 1)])->implode('');
    }

    /** Code saisi à la main : majuscules, tirets et espaces tolérés (« cc abcd efgh » → « CC-ABCD-EFGH ») */
    public static function normalizeCode(string $code): string
    {
        $compact = preg_replace('/[^A-Z0-9]/', '', Str::upper($code));
        if (str_starts_with($compact, 'CC') && strlen($compact) === 10) {
            return 'CC-'.substr($compact, 2, 4).'-'.substr($compact, 6, 4);
        }

        return $compact;
    }

    public static function findByCode(string $code): ?self
    {
        return self::query()->where('code', self::normalizeCode($code))->first();
    }

    /**
     * @param  array{amount: float|string, payment_method: 'cb'|'liquide'|'cheque'|'virement'|'autre'|'don', client_id?: int|null, buyer_name?: string|null, beneficiary_name?: string|null, expires_at?: string|null, note?: string|null}  $data
     */
    public static function issue(array $data, ?User $user = null): self
    {
        return DB::transaction(function () use ($data, $user): self {
            $amount = round((float) $data['amount'], 2);

            $card = self::query()->create([
                'code' => self::generateCode(),
                'initial_amount' => $amount,
                'balance' => $amount,
                'client_id' => $data['client_id'] ?? null,
                'buyer_name' => $data['buyer_name'] ?? null,
                'beneficiary_name' => $data['beneficiary_name'] ?? null,
                'payment_method' => $data['payment_method'],
                'issued_at' => now(),
                'expires_at' => $data['expires_at'] ?? null,
                'note' => $data['note'] ?? null,
                'user_id' => $user?->id,
            ]);

            $card->movements()->create([
                'type' => 'emission',
                'amount' => $amount,
                'balance_after' => $amount,
                'user_id' => $user?->id,
            ]);

            return $card;
        });
    }

    /** Carte offerte par le magasin : pas d'encaissement à sa création */
    public function isDonation(): bool
    {
        return $this->payment_method === 'don';
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->endOfDay()->isPast();
    }

    public function status(): string
    {
        return match (true) {
            $this->isCancelled() => 'annulee',
            $this->isExpired() => 'expiree',
            (float) $this->balance <= 0 => 'epuisee',
            default => 'active',
        };
    }

    /**
     * Décaisse un montant de la carte (achat au magasin ou paiement d'un devis).
     *
     * @throws \DomainException carte annulée ou expirée, montant supérieur au solde
     */
    public function debit(float $amount, ?string $note = null, ?QuotePayment $quotePayment = null, ?User $user = null): GiftCardMovement
    {
        return DB::transaction(function () use ($amount, $note, $quotePayment, $user): GiftCardMovement {
            /** @var self $card */
            $card = self::query()->lockForUpdate()->findOrFail($this->id);
            $amount = round($amount, 2);

            if ($card->isCancelled()) {
                throw new \DomainException("La carte cadeau {$card->code} est annulée.");
            }
            if ($card->isExpired()) {
                throw new \DomainException("La carte cadeau {$card->code} a expiré le {$card->expires_at->format('d/m/Y')}.");
            }
            if ($amount <= 0) {
                throw new \DomainException('Le montant doit être supérieur à 0.');
            }
            if ($amount > (float) $card->balance) {
                throw new \DomainException('Solde insuffisant : il reste '.number_format((float) $card->balance, 2, ',', ' ')." € sur la carte {$card->code}.");
            }

            $balance = round((float) $card->balance - $amount, 2);
            $card->update(['balance' => $balance]);
            $this->setRawAttributes($card->getAttributes());

            return $card->movements()->create([
                'type' => 'utilisation',
                'amount' => -$amount,
                'balance_after' => $balance,
                'quote_id' => $quotePayment?->quote_id,
                'quote_payment_id' => $quotePayment?->id,
                'note' => $note,
                'user_id' => $user?->id,
            ]);
        });
    }

    /** Rend à la carte un montant décaissé par erreur (paiement de devis supprimé, utilisation annulée) */
    public function recredit(float $amount, ?string $note = null, ?int $quoteId = null, ?User $user = null): GiftCardMovement
    {
        return DB::transaction(function () use ($amount, $note, $quoteId, $user): GiftCardMovement {
            /** @var self $card */
            $card = self::query()->lockForUpdate()->findOrFail($this->id);
            $amount = round($amount, 2);

            $balance = round(min((float) $card->initial_amount, (float) $card->balance + $amount), 2);
            $card->update(['balance' => $balance]);
            $this->setRawAttributes($card->getAttributes());

            return $card->movements()->create([
                'type' => 'recredit',
                'amount' => $amount,
                'balance_after' => $balance,
                'quote_id' => $quoteId,
                'note' => $note,
                'user_id' => $user?->id,
            ]);
        });
    }

    /**
     * Annule une carte vendue par erreur ou remboursée. Seulement si elle n'a jamais servi.
     *
     * @throws \DomainException
     */
    public function cancel(?string $note = null, ?User $user = null): void
    {
        DB::transaction(function () use ($note, $user): void {
            /** @var self $card */
            $card = self::query()->lockForUpdate()->findOrFail($this->id);

            if ($card->isCancelled()) {
                return;
            }
            if ((float) $card->balance !== (float) $card->initial_amount) {
                throw new \DomainException('Cette carte a déjà servi : elle ne peut plus être annulée.');
            }

            $card->movements()->create([
                'type' => 'annulation',
                'amount' => -(float) $card->balance,
                'balance_after' => 0,
                'note' => $note,
                'user_id' => $user?->id,
            ]);
            $card->update(['balance' => 0, 'cancelled_at' => now()]);
            $this->setRawAttributes($card->getAttributes());
        });
    }

    /** Champs qu'on peut corriger après coup : ce qui est écrit sur la carte et la note. Ni le montant, ni le paiement. */
    public const EDITABLE_DETAILS = ['buyer_name', 'beneficiary_name', 'expires_at', 'note'];

    /**
     * Corrige l'acheteur (ou le donateur), le bénéficiaire, la date de validité ou la note. Pas sur une carte annulée.
     *
     * @param  array<string, mixed>  $details
     * @return array<string, array{avant: mixed, apres: mixed}> les champs réellement changés
     *
     * @throws \DomainException
     */
    public function updateDetails(array $details, bool $apply = true): array
    {
        if ($this->isCancelled()) {
            throw new \DomainException('Cette carte est annulée : elle ne se modifie plus.');
        }

        $changes = [];
        foreach (array_intersect_key($details, array_flip(self::EDITABLE_DETAILS)) as $field => $value) {
            $before = $field === 'expires_at' ? $this->expires_at?->format('Y-m-d') : $this->{$field};
            if ($before !== $value) {
                $changes[$field] = ['avant' => $before, 'apres' => $value];
            }
        }

        if ($apply && $changes !== []) {
            $this->update(array_map(fn (array $change) => $change['apres'], $changes));
        }

        return $changes;
    }
}

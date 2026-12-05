<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DebitGiftCardRequest;
use App\Http\Requests\StoreGiftCardRequest;
use App\Models\GiftCard;
use App\Models\GiftCardMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GiftCardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', ''));

        $cards = GiftCard::with('client')
            ->when($search !== '', function ($query) use ($search) {
                $code = GiftCard::normalizeCode($search);
                $query->where(function ($q) use ($search, $code) {
                    $q->where('code', 'like', "%{$code}%")
                        ->orWhere('buyer_name', 'like', "%{$search}%")
                        ->orWhere('beneficiary_name', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($c) => $c->where('nom', 'like', "%{$search}%")->orWhere('prenom', 'like', "%{$search}%"));
                });
            })
            ->latest('issued_at')
            ->latest('id')
            ->limit(200)
            ->get();

        return response()->json($cards->map(fn (GiftCard $card) => $this->formatCard($card)));
    }

    public function show(GiftCard $giftCard): JsonResponse
    {
        $giftCard->load(['client', 'movements.quote', 'movements.user']);

        return response()->json($this->formatCard($giftCard, withMovements: true));
    }

    /** Carte retrouvée par son code (paiement d'un devis) */
    public function lookup(Request $request): JsonResponse
    {
        $card = GiftCard::findByCode((string) $request->input('code', ''));
        if (! $card) {
            return response()->json(['message' => 'Aucune carte cadeau ne porte ce code.'], 404);
        }

        return response()->json($this->formatCard($card->load('client')));
    }

    public function store(StoreGiftCardRequest $request): JsonResponse
    {
        $card = GiftCard::issue($request->validated(), $request->user());

        return response()->json($this->formatCard($card->load(['client', 'movements']), withMovements: true), 201);
    }

    public function debit(DebitGiftCardRequest $request, GiftCard $giftCard): JsonResponse
    {
        try {
            $giftCard->debit((float) $request->validated('amount'), $request->validated('note'), user: $request->user());
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return $this->show($giftCard->refresh());
    }

    public function cancel(Request $request, GiftCard $giftCard): JsonResponse
    {
        try {
            $giftCard->cancel($request->input('note'), $request->user());
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return $this->show($giftCard->refresh());
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatCard(GiftCard $card, bool $withMovements = false): array
    {
        $data = [
            'id' => $card->id,
            'code' => $card->code,
            'initial_amount' => (float) $card->initial_amount,
            'balance' => (float) $card->balance,
            'status' => $card->status(),
            'client' => $card->client ? [
                'id' => $card->client->id,
                'prenom' => $card->client->prenom,
                'nom' => $card->client->nom,
            ] : null,
            'buyer_name' => $card->buyer_name,
            'beneficiary_name' => $card->beneficiary_name,
            'payment_method' => $card->payment_method,
            'issued_at' => $card->issued_at->format('Y-m-d\TH:i'),
            'expires_at' => $card->expires_at?->format('Y-m-d'),
            'note' => $card->note,
            'cancelled_at' => $card->cancelled_at?->format('Y-m-d\TH:i'),
        ];

        if ($withMovements) {
            $data['movements'] = $card->movements->map(fn (GiftCardMovement $m) => [
                'id' => $m->id,
                'type' => $m->type,
                'amount' => (float) $m->amount,
                'balance_after' => (float) $m->balance_after,
                'note' => $m->note,
                'quote' => $m->quote ? ['id' => $m->quote->id, 'reference' => $m->quote->reference] : null,
                'user' => $m->user?->name,
                'created_at' => $m->created_at->format('Y-m-d\TH:i'),
            ])->values();
        }

        return $data;
    }
}

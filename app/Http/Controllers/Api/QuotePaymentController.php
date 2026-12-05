<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQuotePaymentRequest;
use App\Models\GiftCard;
use App\Models\Quote;
use App\Models\QuotePayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class QuotePaymentController extends Controller
{
    public function index(Quote $quote): JsonResponse
    {
        return response()->json(
            $quote->payments()->with('giftCard')->get()->map(fn (QuotePayment $payment) => $this->formatPayment($payment))
        );
    }

    public function store(StoreQuotePaymentRequest $request, Quote $quote): JsonResponse
    {
        $validated = $request->validated();

        $giftCard = null;
        if ($validated['method'] === 'carte_cadeau') {
            $giftCard = GiftCard::findByCode($validated['gift_card_code']);
            if (! $giftCard) {
                return response()->json(['message' => 'Aucune carte cadeau ne porte ce code.'], 422);
            }
        }

        try {
            $payment = DB::transaction(function () use ($quote, $validated, $giftCard, $request): QuotePayment {
                $payment = $quote->payments()->create([
                    'amount' => $validated['amount'],
                    'method' => $validated['method'],
                    'gift_card_id' => $giftCard?->id,
                    'paid_at' => $validated['paid_at'],
                    'note' => $validated['note'] ?? null,
                ]);

                $giftCard?->debit((float) $validated['amount'], "Devis {$quote->reference}", $payment, $request->user());

                return $payment;
            });
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $quote->refresh();
        $quote->recalculatePaidAt();

        return response()->json([
            'payment' => $this->formatPayment($payment),
            'total_paid' => $quote->totalPaid(),
            'paid_at' => $quote->fresh()->paid_at?->format('Y-m-d'),
        ], 201);
    }

    public function destroy(QuotePayment $payment): JsonResponse
    {
        $quote = $payment->quote;

        DB::transaction(function () use ($payment, $quote): void {
            $payment->giftCard?->recredit((float) $payment->amount, "Paiement supprimé du devis {$quote->reference}", $quote->id, request()->user());
            $payment->delete();
        });

        $quote->refresh();
        $quote->recalculatePaidAt();

        return response()->json([
            'total_paid' => $quote->totalPaid(),
            'paid_at' => $quote->fresh()->paid_at?->format('Y-m-d'),
        ]);
    }

    protected function formatPayment(QuotePayment $payment): array
    {
        return [
            'id' => $payment->id,
            'quote_id' => $payment->quote_id,
            'amount' => (float) $payment->amount,
            'method' => $payment->method,
            'gift_card_code' => $payment->giftCard?->code,
            'paid_at' => $payment->paid_at->format('Y-m-d\TH:i'),
            'note' => $payment->note,
        ];
    }
}

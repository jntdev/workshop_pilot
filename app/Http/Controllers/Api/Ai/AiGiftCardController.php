<?php

namespace App\Http\Controllers\Api\Ai;

use App\Http\Controllers\Api\GiftCardController;
use App\Http\Requests\Ai\GiftCardsPdfRequest;
use App\Http\Requests\Ai\SendAiGiftCardsRequest;
use App\Http\Requests\Ai\StoreAiGiftCardsRequest;
use App\Http\Requests\Ai\UpdateAiGiftCardRequest;
use App\Mail\GiftCardsMail;
use App\Models\GiftCard;
use App\Services\GiftCards\GiftCardPdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cartes cadeaux pour l'API AI : lister, créer (une ou plusieurs identiques), corriger, télécharger une liste en PDF
 * (A5 : une carte par page ; A6 : 4 par feuille A4) et l'envoyer par mail.
 * Les écritures et l'envoi acceptent `dry_run` (aperçu, rien d'enregistré ni d'envoyé) ; chaque action réelle,
 * réussie ou non, est notée dans le journal (canal single, préfixe « gift-cards. »).
 */
class AiGiftCardController extends GiftCardController
{
    private const STATUSES = ['active', 'epuisee', 'expiree', 'annulee'];

    public function __construct(private GiftCardPdf $pdf) {}

    /**
     * Recherche par code, acheteur, bénéficiaire ou client ; filtre par statut ou par ids, du plus récent au plus ancien.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:'.implode(',', self::STATUSES)],
            'ids' => ['nullable', 'string', 'max:2000'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $ids = $this->parseIds($validated['ids'] ?? null);

        $cards = GiftCard::with('client')
            ->when($ids !== [], fn ($query) => $query->whereIn('id', $ids))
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
            ->get()
            ->when(! empty($validated['status']), fn (Collection $all) => $all->filter(fn (GiftCard $card) => $card->status() === $validated['status']))
            ->take($validated['limit'] ?? 50)
            ->values();

        return response()->json($cards->map(fn (GiftCard $card) => $this->formatCard($card)));
    }

    /**
     * Crée `count` cartes identiques (1 par défaut, 50 au plus). Sans `expires_at`, la carte vaut un an, comme depuis la page ;
     * `expires_at: null` la rend valable sans limite.
     */
    public function storeMany(StoreAiGiftCardsRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $count = (int) ($validated['count'] ?? 1);
        $data = collect($validated)->except(['count', 'dry_run'])->all();
        if (! $request->has('expires_at')) {
            $data['expires_at'] = now()->addYear()->toDateString();
        }

        if ($request->boolean('dry_run')) {
            $amount = round((float) $data['amount'], 2);

            return response()->json([
                'dry_run' => true,
                'message' => "{$count} carte(s) de ".number_format($amount, 2, ',', ' ').' € seraient créées. Rien n\'est enregistré.',
                'count' => $count,
                'card' => [
                    'code' => 'attribué à la création',
                    'initial_amount' => $amount,
                    'balance' => $amount,
                    'payment_method' => $data['payment_method'],
                    'buyer_name' => $data['buyer_name'] ?? null,
                    'beneficiary_name' => $data['beneficiary_name'] ?? null,
                    'expires_at' => $data['expires_at'],
                    'note' => $data['note'] ?? null,
                ],
                'total' => round($amount * $count, 2),
                'encaissement' => $data['payment_method'] === 'don' ? 0 : round($amount * $count, 2),
            ]);
        }

        $cards = DB::transaction(fn () => collect(range(1, $count))->map(fn () => GiftCard::issue($data)));

        Log::channel('single')->info('gift-cards.created', [
            'ids' => $cards->pluck('id')->all(),
            'codes' => $cards->pluck('code')->all(),
            'amount' => $data['amount'],
            'payment_method' => $data['payment_method'],
            'source' => 'api-ai',
        ]);

        return response()->json($cards->map(fn (GiftCard $card) => $this->formatCard($card->load('client')))->values(), 201);
    }

    /**
     * Corrige acheteur (ou donateur), bénéficiaire, validité ou note. Seuls les champs envoyés changent.
     */
    public function updateDetails(UpdateAiGiftCardRequest $request, GiftCard $giftCard): JsonResponse
    {
        $details = collect($request->validated())->except('dry_run')->all();
        if ($details === []) {
            return response()->json(['message' => 'Aucun champ à modifier (buyer_name, beneficiary_name, expires_at, note).'], 422);
        }

        $dryRun = $request->boolean('dry_run');

        try {
            $changes = $giftCard->updateDetails($details, apply: ! $dryRun);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        if ($dryRun) {
            return response()->json([
                'dry_run' => true,
                'message' => $changes === [] ? 'Rien ne changerait.' : 'Ces champs seraient modifiés. Rien n\'est enregistré.',
                'changes' => $changes,
                'card' => $this->formatCard($giftCard->load('client')),
            ]);
        }

        if ($changes !== []) {
            Log::channel('single')->info('gift-cards.updated', ['id' => $giftCard->id, 'code' => $giftCard->code, 'changes' => $changes, 'source' => 'api-ai']);
        }

        return response()->json(['changes' => $changes, 'card' => $this->formatCard($giftCard->refresh()->load('client'))]);
    }

    /**
     * PDF d'une liste de cartes, dans l'ordre demandé : `format` a5 (par défaut) ou a6.
     */
    public function pdf(GiftCardsPdfRequest $request): Response
    {
        $cards = $this->printableCards($request->validated('ids'));
        if ($cards instanceof JsonResponse) {
            return $cards;
        }

        $format = $request->pdfFormat();

        return response($this->pdf->render($cards, $format), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->pdf->filename($cards, $format).'"',
        ]);
    }

    /**
     * Envoie une liste de cartes en PDF par mail. Sans `subject` ni `message`, un texte par défaut est utilisé (voir le dry_run).
     */
    public function send(SendAiGiftCardsRequest $request): JsonResponse
    {
        $cards = $this->printableCards($request->validated('ids'));
        if ($cards instanceof JsonResponse) {
            return $cards;
        }

        $format = $request->pdfFormat();
        $to = $request->validated('to');
        $subject = $request->validated('subject') ?: GiftCardsMail::defaultSubject($cards->count());
        $body = $request->validated('message') ?: GiftCardsMail::defaultBody($cards->count());
        $filename = $this->pdf->filename($cards, $format);

        $summary = [
            'to' => $to,
            'subject' => $subject,
            'message' => $body,
            'attachment' => $filename,
            'format' => $format,
            'pages' => $this->pdf->pageCount($cards->count(), $format),
            'cards' => $cards->map(fn (GiftCard $card) => ['id' => $card->id, 'code' => $card->code, 'initial_amount' => (float) $card->initial_amount])->values(),
        ];

        if ($request->boolean('dry_run')) {
            return response()->json(['dry_run' => true, 'message_preview' => 'Rien n\'est envoyé.'] + $summary);
        }

        $log = ['to' => $to, 'subject' => $subject, 'attachment' => $filename, 'codes' => $cards->pluck('code')->all(), 'source' => 'api-ai'];

        try {
            Mail::to($to)->send(new GiftCardsMail($subject, $body, $this->pdf->render($cards, $format), $filename));
        } catch (\Throwable $e) {
            Log::channel('single')->error('gift-cards.mail-failed', $log + ['error' => $e->getMessage()]);

            return response()->json(['message' => 'Le mail n\'a pas pu être envoyé : '.$e->getMessage()], 502);
        }

        Log::channel('single')->info('gift-cards.mail-sent', $log + ['message' => $body]);

        return response()->json(['sent' => true] + $summary);
    }

    /**
     * Cartes demandées, dans l'ordre des ids ; refus si l'une manque ou est annulée.
     *
     * @param  array<int, int|string>  $ids
     * @return Collection<int, GiftCard>|JsonResponse
     */
    private function printableCards(array $ids): Collection|JsonResponse
    {
        $ids = array_map('intval', $ids);
        $found = GiftCard::query()->whereIn('id', $ids)->get()->keyBy('id');

        $missing = array_values(array_diff($ids, $found->keys()->all()));
        if ($missing !== []) {
            return response()->json(['message' => 'Cartes introuvables : '.implode(', ', $missing).'.', 'missing_ids' => $missing], 404);
        }

        $cancelled = $found->filter(fn (GiftCard $card) => $card->isCancelled());
        if ($cancelled->isNotEmpty()) {
            return response()->json([
                'message' => 'Cartes annulées, à retirer de la liste : '.$cancelled->pluck('code')->implode(', ').'.',
                'cancelled_ids' => $cancelled->keys()->values(),
            ], 422);
        }

        return collect($ids)->map(fn (int $id) => $found[$id]);
    }

    /**
     * @return array<int, int>
     */
    private function parseIds(?string $ids): array
    {
        if ($ids === null || trim($ids) === '') {
            return [];
        }

        return array_values(array_filter(array_map('intval', explode(',', $ids))));
    }
}

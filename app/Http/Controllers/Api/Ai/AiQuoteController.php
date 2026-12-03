<?php

namespace App\Http\Controllers\Api\Ai;

use App\Enums\QuoteStatus;
use App\Http\Controllers\Api\QuoteController;
use App\Models\Client;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Services\Quotes\QuoteCalculator;
use App\Services\Quotes\QuoteMerger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Accès simplifié aux devis pour l'API AI : recherche, création à partir de lignes
 * simples, ajout et modification de lignes (les tarifs, marges et totaux sont calculés
 * côté serveur). Pas de suppression.
 */
class AiQuoteController extends QuoteController
{
    private const DEFAULT_TVA_RATE = '20';

    private const DEFAULT_VALIDITY_DAYS = 30;

    public function __construct(
        private QuoteCalculator $quoteCalculator,
        QuoteMerger $merger,
    ) {
        parent::__construct($quoteCalculator, $merger);
    }

    /**
     * Recherche par référence, client (nom, prénom, téléphone), vélo ou statut.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'in:'.collect(QuoteStatus::cases())->map(fn ($s) => $s->value)->join(',')],
            'client_id' => ['nullable', 'integer'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Quote::with('client')->notArchived()->orderByDesc('id');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['client_id'])) {
            $query->where('client_id', $validated['client_id']);
        }

        if (! empty($validated['search'])) {
            $term = '%'.strtolower($validated['search']).'%';
            $query->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(reference) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(bike_description) LIKE ?', [$term])
                    ->orWhereHas('client', function ($c) use ($term) {
                        $c->whereRaw('LOWER(prenom) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(nom) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(telephone) LIKE ?', [$term]);
                    });
            });
        }

        $quotes = $query->limit($validated['limit'] ?? 20)->get()->map(fn (Quote $quote) => [
            'id' => $quote->id,
            'reference' => $quote->reference,
            'client_id' => $quote->client_id,
            'client_name' => trim($quote->client->prenom.' '.$quote->client->nom),
            'bike_description' => $quote->bike_description,
            'reception_comment' => $quote->reception_comment,
            'status' => $quote->status?->value,
            'status_label' => $quote->status?->label(),
            'total_ttc' => $quote->total_ttc,
            'created_at' => $quote->created_at->toISOString(),
        ]);

        return response()->json($quotes);
    }

    /**
     * Crée un devis (statut « reception »). Le client est soit existant
     * (client_id), soit créé à partir du bloc client.
     */
    public function storeSimple(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'integer', 'exists:clients,id', 'required_without:client'],
            'client' => ['nullable', 'array', 'required_without:client_id'],
            'client.prenom' => ['required_with:client', 'string', 'max:255'],
            'client.nom' => ['required_with:client', 'string', 'max:255'],
            'client.telephone' => ['required_with:client', 'string', 'max:255'],
            'client.email' => ['nullable', 'email', 'max:255', 'unique:clients,email'],
            'bike_description' => ['required', 'string', 'max:255'],
            'reception_comment' => ['required', 'string'],
            'remarks' => ['nullable', 'string'],
            'valid_until' => ['nullable', 'date'],
            'lines' => ['nullable', 'array'],
            'lines.*.title' => ['required', 'string', 'max:255'],
            'lines.*.quantity' => ['nullable', 'numeric', 'min:0.01'],
            'lines.*.purchase_price_ht' => ['nullable', 'numeric', 'min:0'],
            'lines.*.sale_price_ht' => ['nullable', 'numeric', 'min:0', 'required_without:lines.*.sale_price_ttc'],
            'lines.*.sale_price_ttc' => ['nullable', 'numeric', 'min:0', 'required_without:lines.*.sale_price_ht'],
            'lines.*.tva_rate' => ['nullable', 'numeric', 'min:0'],
            'lines.*.estimated_time_minutes' => ['nullable', 'integer', 'min:0'],
        ]);

        $lines = collect($validated['lines'] ?? [])
            ->map(fn (array $line) => $this->computeLine($line))
            ->all();

        $totals = $this->quoteCalculator->aggregateTotals($lines);

        $client = isset($validated['client_id'])
            ? Client::findOrFail($validated['client_id'])
            : Client::create(array_merge(
                ['avantage_type' => 'aucun', 'avantage_valeur' => 0],
                $validated['client'],
            ));

        $quote = Quote::create([
            'client_id' => $client->id,
            'bike_description' => $validated['bike_description'],
            'reception_comment' => $validated['reception_comment'],
            'remarks' => $validated['remarks'] ?? null,
            'reference' => $this->generateReference(),
            'status' => QuoteStatus::Reception,
            'valid_until' => $validated['valid_until'] ?? now()->addDays(self::DEFAULT_VALIDITY_DAYS)->toDateString(),
            'total_ht' => $totals['total_ht'],
            'total_tva' => $totals['total_tva'],
            'total_ttc' => $totals['total_ttc'],
            'margin_total_ht' => $totals['margin_total_ht'],
            'total_estimated_time_minutes' => $this->calculateTotalEstimatedTime($lines),
        ]);

        $this->syncLines($quote, $lines);

        $quote->load('client', 'lines');

        return response()->json($this->formatQuote($quote), 201);
    }

    /**
     * Complète une ligne simple (prix de vente HT ou TTC) avec marges et totaux.
     *
     * @param  array<string, mixed>  $line
     * @return array<string, mixed>
     */
    /**
     * Ajoute des lignes à la fin d'un devis existant (pas d'une facture).
     */
    public function storeLines(Request $request, Quote $quote): JsonResponse
    {
        $validated = $request->validate([
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.title' => ['required', 'string', 'max:255'],
            'lines.*.reference' => ['nullable', 'string', 'max:255'],
            'lines.*.quantity' => ['nullable', 'numeric', 'min:0.01'],
            'lines.*.purchase_price_ht' => ['nullable', 'numeric', 'min:0'],
            'lines.*.sale_price_ht' => ['nullable', 'numeric', 'min:0', 'required_without:lines.*.sale_price_ttc'],
            'lines.*.sale_price_ttc' => ['nullable', 'numeric', 'min:0', 'required_without:lines.*.sale_price_ht'],
            'lines.*.tva_rate' => ['nullable', 'numeric', 'min:0'],
            'lines.*.estimated_time_minutes' => ['nullable', 'integer', 'min:0'],
            'lines.*.needs_order' => ['nullable', 'boolean'],
        ]);

        if ($refus = $this->refusSiFacture($quote)) {
            return $refus;
        }

        $this->validateLines($validated['lines']);

        return DB::transaction(function () use ($quote, $validated) {
            $position = $quote->lines()->exists() ? (int) $quote->lines()->max('position') + 1 : 0;

            foreach ($validated['lines'] as $line) {
                QuoteLine::create($this->lineAttributes($quote, $this->computeLine($line), $position++));
            }

            return response()->json($this->recalculateQuote($quote), 201);
        });
    }

    /**
     * Modifie une ligne d'un devis (pas d'une facture). Seuls les champs envoyés changent.
     * Sans nouveau prix de vente, le prix TTC affiché au client est conservé et la marge recalculée.
     */
    public function updateLine(Request $request, Quote $quote, QuoteLine $line): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'reference' => ['sometimes', 'nullable', 'string', 'max:255'],
            'quantity' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'purchase_price_ht' => ['sometimes', 'required', 'numeric', 'min:0'],
            'sale_price_ht' => ['sometimes', 'required', 'numeric', 'min:0', 'prohibits:sale_price_ttc'],
            'sale_price_ttc' => ['sometimes', 'required', 'numeric', 'min:0'],
            'tva_rate' => ['sometimes', 'required', 'numeric', 'min:0'],
            'estimated_time_minutes' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'needs_order' => ['sometimes', 'boolean'],
        ]);

        if ($validated === []) {
            return response()->json(['message' => 'Aucun champ à modifier.'], 422);
        }

        if ($refus = $this->refusSiFacture($quote)) {
            return $refus;
        }

        $data = [
            'title' => $validated['title'] ?? $line->title,
            'reference' => array_key_exists('reference', $validated) ? $validated['reference'] : $line->reference,
            'quantity' => $validated['quantity'] ?? $line->quantity,
            'purchase_price_ht' => $validated['purchase_price_ht'] ?? $line->purchase_price_ht ?? 0,
            'tva_rate' => $validated['tva_rate'] ?? $line->tva_rate ?? self::DEFAULT_TVA_RATE,
            'estimated_time_minutes' => array_key_exists('estimated_time_minutes', $validated)
                ? $validated['estimated_time_minutes']
                : $line->estimated_time_minutes,
            'needs_order' => $validated['needs_order'] ?? $line->needs_order,
        ];

        if (isset($validated['sale_price_ht'])) {
            $data['sale_price_ht'] = $validated['sale_price_ht'];
        } else {
            $data['sale_price_ttc'] = $validated['sale_price_ttc'] ?? $line->sale_price_ttc ?? 0;
        }

        $this->validateLines([$data]);

        return DB::transaction(function () use ($quote, $line, $data) {
            $attributes = $this->lineAttributes($quote, $this->computeLine($data), $line->position);
            unset($attributes['quote_id'], $attributes['position']);
            $line->update($attributes);

            return response()->json($this->recalculateQuote($quote));
        });
    }

    private function refusSiFacture(Quote $quote): ?JsonResponse
    {
        return $quote->isInvoice()
            ? response()->json(['message' => 'Ce devis est devenu une facture : ses lignes ne se modifient plus.'], 422)
            : null;
    }

    /**
     * @param  array<string, mixed>  $line  ligne passée par computeLine()
     * @return array<string, mixed>
     */
    private function lineAttributes(Quote $quote, array $line, int $position): array
    {
        return [
            'quote_id' => $quote->id,
            'title' => $line['title'],
            'reference' => $line['reference'] ?? null,
            'quantity' => $line['quantity'],
            'purchase_price_ht' => $line['purchase_price_ht'],
            'sale_price_ht' => $line['sale_price_ht'],
            'sale_price_ttc' => $line['sale_price_ttc'],
            'margin_amount_ht' => $line['margin_amount_ht'],
            'margin_rate' => $line['margin_rate'],
            'tva_rate' => $line['tva_rate'],
            'line_purchase_ht' => $line['line_purchase_ht'],
            'line_margin_ht' => $line['line_margin_ht'],
            'line_total_ht' => $line['line_total_ht'],
            'line_total_ttc' => $line['line_total_ttc'],
            'position' => $position,
            'estimated_time_minutes' => $line['estimated_time_minutes'] ?? null,
            'needs_order' => (bool) ($line['needs_order'] ?? false),
        ];
    }

    /**
     * Recalcule les totaux du devis (remise comprise) et le temps estimé, comme à l'enregistrement depuis l'atelier.
     *
     * @return array<string, mixed>
     */
    private function recalculateQuote(Quote $quote): array
    {
        $quote->refresh();
        $lines = $quote->lines()->get()->toArray();
        $totals = $this->quoteCalculator->aggregateTotals($lines);

        if (! empty($quote->discount_value) && (float) $quote->discount_value !== 0.0) {
            $discounted = $this->quoteCalculator->applyDiscount(
                $totals['total_ht'],
                $totals['total_tva'],
                $quote->discount_type ?? 'percent',
                (string) $quote->discount_value,
            );
            $totals = array_merge($totals, $discounted);
        }

        $quote->update($totals + ['total_estimated_time_minutes' => $this->calculateTotalEstimatedTime($lines)]);
        $quote->load('client', 'lines');

        return $this->formatQuote($quote);
    }

    private function computeLine(array $line): array
    {
        $quantity = (string) ($line['quantity'] ?? 1);
        $purchase = (string) ($line['purchase_price_ht'] ?? 0);
        $tva = (string) ($line['tva_rate'] ?? self::DEFAULT_TVA_RATE);

        $prices = isset($line['sale_price_ttc'])
            ? $this->quoteCalculator->fromSalePriceTtc($purchase, (string) $line['sale_price_ttc'], $tva)
            : $this->quoteCalculator->fromSalePriceHt($purchase, (string) $line['sale_price_ht'], $tva);

        return array_merge(
            $line,
            $prices,
            $this->quoteCalculator->calculateLineTotals(
                $quantity,
                $purchase,
                $prices['sale_price_ht'],
                $prices['sale_price_ttc'],
                $prices['margin_amount_ht'],
            ),
            ['quantity' => $quantity, 'purchase_price_ht' => $purchase, 'tva_rate' => $tva],
        );
    }
}

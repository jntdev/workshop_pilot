import { useCallback, useEffect, useRef, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import MainLayout from '@/Layouts/MainLayout';
import GiftCardVisual from '@/Components/Atelier/GiftCardVisual';
import { downloadGiftCardsPdf, imagesLoaded, type GiftCardPdfFormat } from '@/lib/giftCardPdf';
import type { GiftCard, GiftCardMovement, GiftCardPaymentMethod } from '@/types';

/**
 * Atelier > Cartes cadeaux : générer une carte (montant au choix, code unique enregistré en base),
 * la retrouver, décaisser un achat sur son solde, l'imprimer. Le paiement d'un devis par carte cadeau
 * se fait depuis le suivi des paiements du devis (mode « Carte cadeau »).
 */

const AMOUNTS = [20, 30, 50, 80, 100, 150];

const METHODS: { value: GiftCardPaymentMethod; label: string }[] = [
    { value: 'cb', label: 'CB' },
    { value: 'liquide', label: 'Espèces' },
    { value: 'cheque', label: 'Chèque' },
    { value: 'virement', label: 'Virement' },
    { value: 'autre', label: 'Autre' },
    { value: 'don', label: 'Don (carte offerte)' },
];

const STATUS_LABELS: Record<GiftCard['status'], string> = {
    active: 'Active',
    epuisee: 'Épuisée',
    expiree: 'Expirée',
    annulee: 'Annulée',
};

const MOVEMENT_LABELS: Record<GiftCardMovement['type'], string> = {
    emission: 'Achat de la carte',
    utilisation: 'Utilisation',
    recredit: 'Recrédit',
    annulation: 'Annulation',
};

function csrfToken(): string {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

const euros = (value: number) =>
    new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(value);

const dateFr = (value: string | null) => (value ? new Date(value).toLocaleDateString('fr-FR') : '');

const inOneYear = () => {
    const d = new Date();
    d.setFullYear(d.getFullYear() + 1);
    return d.toISOString().slice(0, 10);
};

const emptyDraft = () => ({
    amount: '',
    payment_method: 'cb' as GiftCardPaymentMethod,
    buyer_name: '',
    beneficiary_name: '',
    expires_at: inOneYear(),
    note: '',
});

async function send(url: string, body: object): Promise<{ ok: boolean; data: any }> {
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
        body: JSON.stringify(body),
    });
    const data = await res.json().catch(() => null);
    return { ok: res.ok, data };
}

function firstError(data: any, fallback: string): string {
    const errors = data?.errors ? Object.values(data.errors).flat() : [];
    return (errors[0] as string) || data?.message || fallback;
}

export default function GiftCardsIndex() {
    const [draft, setDraft] = useState(emptyDraft());
    const [isCreating, setIsCreating] = useState(false);
    const [createError, setCreateError] = useState<string | null>(null);

    const [cards, setCards] = useState<GiftCard[]>([]);
    const [search, setSearch] = useState('');
    const [isLoading, setIsLoading] = useState(true);

    const [selected, setSelected] = useState<GiftCard | null>(null);
    // Cartes cochées pour la planche A6 (gardées même si la recherche les masque), et format de l'impression en cours
    const [toPrint, setToPrint] = useState<Map<number, GiftCard>>(new Map());
    const [printMode, setPrintMode] = useState<'a5' | 'a6' | null>(null);
    const selectedRef = useRef<GiftCard | null>(null);
    selectedRef.current = selected;
    // PDF à télécharger : les cartes sont rendues hors écran à la taille du format, puis copiées dans le PDF
    const [pdfJob, setPdfJob] = useState<{ format: GiftCardPdfFormat; cards: GiftCard[]; filename: string } | null>(null);
    const [pdfError, setPdfError] = useState<string | null>(null);
    const pdfRef = useRef<HTMLDivElement>(null);
    const [debit, setDebit] = useState({ amount: '', note: '' });
    const [isDebiting, setIsDebiting] = useState(false);
    const [detailError, setDetailError] = useState<string | null>(null);

    const loadCards = useCallback(async (query: string) => {
        setIsLoading(true);
        const res = await fetch(`/api/gift-cards?search=${encodeURIComponent(query)}`, { headers: { Accept: 'application/json' } });
        setCards(res.ok ? await res.json() : []);
        setIsLoading(false);
    }, []);

    useEffect(() => {
        const timer = setTimeout(() => loadCards(search), 250);
        return () => clearTimeout(timer);
    }, [search, loadCards]);

    const openCard = useCallback(async (id: number) => {
        setDetailError(null);
        setDebit({ amount: '', note: '' });
        const res = await fetch(`/api/gift-cards/${id}`, { headers: { Accept: 'application/json' } });
        if (res.ok) setSelected(await res.json());
    }, []);

    const replaceCard = (card: GiftCard) => {
        setSelected(card);
        setCards(prev => prev.map(c => (c.id === card.id ? { ...c, ...card } : c)));
        setToPrint(prev => {
            if (!prev.has(card.id)) return prev;
            const next = new Map(prev);
            if (card.status === 'annulee') next.delete(card.id);
            else next.set(card.id, card);
            return next;
        });
    };

    const handleCreate = async () => {
        const amount = parseFloat(draft.amount);
        if (!amount || amount <= 0) {
            setCreateError('Choisissez le montant de la carte.');
            return;
        }
        setIsCreating(true);
        setCreateError(null);
        const { ok, data } = await send('/api/gift-cards', {
            ...draft,
            amount,
            buyer_name: draft.buyer_name || null,
            beneficiary_name: draft.beneficiary_name || null,
            expires_at: draft.expires_at || null,
            note: draft.note || null,
        });
        setIsCreating(false);
        if (!ok) {
            setCreateError(firstError(data, 'La carte n\'a pas pu être créée.'));
            return;
        }
        setDraft(emptyDraft());
        setCards(prev => [data, ...prev]);
        setSelected(data);
        setDetailError(null);
    };

    const handleDebit = async () => {
        if (!selected) return;
        const amount = parseFloat(debit.amount);
        if (!amount || amount <= 0) {
            setDetailError('Indiquez le montant à décaisser.');
            return;
        }
        setIsDebiting(true);
        setDetailError(null);
        const { ok, data } = await send(`/api/gift-cards/${selected.id}/debit`, { amount, note: debit.note });
        setIsDebiting(false);
        if (!ok) {
            setDetailError(firstError(data, 'Le décaissement a échoué.'));
            return;
        }
        setDebit({ amount: '', note: '' });
        replaceCard(data);
    };

    const handleCancel = async () => {
        if (!selected || !confirm(`Annuler la carte ${selected.code} ? Elle ne pourra plus servir.`)) return;
        const note = prompt('Motif de l\'annulation (facultatif)') || null;
        const { ok, data } = await send(`/api/gift-cards/${selected.id}/cancel`, { note });
        if (!ok) {
            setDetailError(firstError(data, 'L\'annulation a échoué.'));
            return;
        }
        replaceCard(data);
    };

    // Impression lancée une fois la page rendue dans le bon format (la règle @page ne vaut que pour cette impression) :
    // - A5 paysage : la carte ouverte seule, « Enregistrer au format PDF » donne le fichier à joindre au mail ;
    // - A6 : les cartes cochées, 4 par feuille A4 paysage, à découper en croix au milieu de la feuille.
    // On attend que les images (photo, logo) de la planche soient chargées, sinon elles manquent à l'impression.
    useEffect(() => {
        if (!printMode) return;
        let cancelled = false;
        const format = document.createElement('style');
        format.textContent = printMode === 'a6'
            ? '@page { size: 297mm 210mm; margin: 0; }'
            : '@page { size: 210mm 148mm; margin: 0; }';
        document.head.appendChild(format);
        // Le titre de la page devient le nom proposé pour le PDF (« Enregistrer au format PDF »)
        const previousTitle = document.title;
        const today = new Date().toISOString().slice(0, 10);
        document.title = printMode === 'a6'
            ? `cartes-cadeaux-A6-${today}`
            : `carte-cadeau-${selectedRef.current?.code ?? today}`;
        const done = () => {
            format.remove();
            document.title = previousTitle;
            setPrintMode(null);
        };
        imagesLoaded(document.querySelector('.gift-cards-planche') ?? document).then(() => {
            if (cancelled) return;
            window.addEventListener('afterprint', done, { once: true });
            window.print();
        });
        return () => {
            cancelled = true;
            window.removeEventListener('afterprint', done);
            format.remove();
            document.title = previousTitle;
        };
    }, [printMode]);

    useEffect(() => {
        if (!pdfJob || !pdfRef.current) return;
        setPdfError(null);
        downloadGiftCardsPdf(pdfRef.current, pdfJob.format, pdfJob.filename)
            .catch(() => setPdfError('Le PDF n\'a pas pu être créé. Il se fabrique dans Chrome : réessayez avec Chrome, ou passez par « Imprimer ».'))
            .finally(() => setPdfJob(null));
    }, [pdfJob]);

    const today = () => new Date().toISOString().slice(0, 10);

    const printable = (card: GiftCard) => card.status !== 'annulee';

    const toggleToPrint = (card: GiftCard) =>
        setToPrint(prev => {
            const next = new Map(prev);
            if (next.has(card.id)) next.delete(card.id);
            else next.set(card.id, card);
            return next;
        });

    const visiblePrintable = cards.filter(printable);
    const allVisibleChecked = visiblePrintable.length > 0 && visiblePrintable.every(c => toPrint.has(c.id));

    const toggleAllVisible = () =>
        setToPrint(prev => {
            const next = new Map(prev);
            visiblePrintable.forEach(c => (allVisibleChecked ? next.delete(c.id) : next.set(c.id, c)));
            return next;
        });

    // Planche A6 : les cartes dans l'ordre où elles ont été cochées, par feuilles de 4
    const planche = Array.from(toPrint.values());
    const feuilles: GiftCard[][] = [];
    for (let i = 0; i < planche.length; i += 4) feuilles.push(planche.slice(i, i + 4));

    const owner = (card: GiftCard) =>
        card.beneficiary_name || card.buyer_name || (card.client ? `${card.client.prenom} ${card.client.nom}` : '');

    return (
        <MainLayout>
            <Head title="Cartes cadeaux" />

            <div className="page-header">
                <div className="breadcrumb">
                    <Link href="/atelier">Atelier</Link>
                    <span>&gt;</span>
                    <span>Cartes cadeaux</span>
                </div>
                <h1>Cartes cadeaux</h1>
            </div>

            <div className="gift-cards" data-impression={printMode ?? undefined}>
                <section className="gift-cards__panel gift-cards__create">
                    <h2>Générer une carte cadeau</h2>

                    <div className="gift-cards__amounts">
                        {AMOUNTS.map(a => (
                            <button
                                key={a}
                                type="button"
                                className={`gift-cards__amount ${parseFloat(draft.amount) === a ? 'is-active' : ''}`}
                                onClick={() => setDraft(prev => ({ ...prev, amount: String(a) }))}
                            >
                                {a} €
                            </button>
                        ))}
                        <label className="gift-cards__field gift-cards__field--amount">
                            <span>Autre montant</span>
                            <input
                                type="number"
                                min="1"
                                step="1"
                                value={draft.amount}
                                onChange={e => setDraft(prev => ({ ...prev, amount: e.target.value }))}
                                onWheel={e => e.currentTarget.blur()}
                                placeholder="€"
                            />
                        </label>
                    </div>

                    <div className="gift-cards__grid">
                        <label className="gift-cards__field">
                            <span>Payée par *</span>
                            <select
                                value={draft.payment_method}
                                onChange={e => setDraft(prev => ({ ...prev, payment_method: e.target.value as GiftCardPaymentMethod }))}
                            >
                                {METHODS.map(m => <option key={m.value} value={m.value}>{m.label}</option>)}
                            </select>
                        </label>
                        <label className="gift-cards__field">
                            <span>{draft.payment_method === 'don' ? 'Offerte par' : 'Acheteur'}</span>
                            <input value={draft.buyer_name} onChange={e => setDraft(prev => ({ ...prev, buyer_name: e.target.value }))} placeholder="Qui offre la carte" />
                        </label>
                        <label className="gift-cards__field">
                            <span>Bénéficiaire</span>
                            <input value={draft.beneficiary_name} onChange={e => setDraft(prev => ({ ...prev, beneficiary_name: e.target.value }))} placeholder="À qui elle est offerte" />
                        </label>
                        <label className="gift-cards__field">
                            <span>Valable jusqu'au</span>
                            <input type="date" value={draft.expires_at} onChange={e => setDraft(prev => ({ ...prev, expires_at: e.target.value }))} />
                        </label>
                        <label className="gift-cards__field gift-cards__field--wide">
                            <span>Note</span>
                            <input value={draft.note} onChange={e => setDraft(prev => ({ ...prev, note: e.target.value }))} placeholder="Facultatif" />
                        </label>
                    </div>

                    {createError && <p className="gift-cards__error">{createError}</p>}

                    <button type="button" className="gift-cards__btn gift-cards__btn--primary" onClick={handleCreate} disabled={isCreating}>
                        {isCreating ? 'Création…' : `Générer la carte${parseFloat(draft.amount) > 0 ? ` de ${euros(parseFloat(draft.amount))}` : ''}`}
                    </button>
                </section>

                {selected && (
                    <section className="gift-cards__panel gift-cards__detail">
                        <div className="gift-cards__detail-head">
                            <div>
                                <p className="gift-cards__code">{selected.code}</p>
                                <p className="gift-cards__muted">
                                    {euros(selected.initial_amount)} {selected.payment_method === 'don' ? 'offerts' : ''} le {dateFr(selected.issued_at)}
                                    {owner(selected) && ` · ${owner(selected)}`}
                                    {selected.expires_at && ` · valable jusqu'au ${dateFr(selected.expires_at)}`}
                                </p>
                            </div>
                            <div className="gift-cards__balance">
                                <span>Solde</span>
                                <strong>{euros(selected.balance)}</strong>
                                <em className={`gift-cards__status gift-cards__status--${selected.status}`}>{STATUS_LABELS[selected.status]}</em>
                            </div>
                        </div>

                        {/* Carte aux couleurs du magasin : aperçu, et seule partie imprimée */}
                        <GiftCardVisual card={selected} />

                        {selected.status === 'active' && (
                            <div className="gift-cards__debit">
                                <label className="gift-cards__field">
                                    <span>Montant à décaisser</span>
                                    <input
                                        type="number"
                                        min="0.01"
                                        step="0.01"
                                        max={selected.balance}
                                        value={debit.amount}
                                        onChange={e => setDebit(prev => ({ ...prev, amount: e.target.value }))}
                                        onWheel={e => e.currentTarget.blur()}
                                        placeholder={`max ${selected.balance.toFixed(2)}`}
                                    />
                                </label>
                                <label className="gift-cards__field gift-cards__field--wide">
                                    <span>Achat *</span>
                                    <input value={debit.note} onChange={e => setDebit(prev => ({ ...prev, note: e.target.value }))} placeholder="Ex. antivol, casque, pneu…" />
                                </label>
                                <button type="button" className="gift-cards__btn gift-cards__btn--secondary" onClick={() => setDebit(prev => ({ ...prev, amount: selected.balance.toFixed(2) }))}>
                                    Tout le solde
                                </button>
                                <button type="button" className="gift-cards__btn gift-cards__btn--primary" onClick={handleDebit} disabled={isDebiting}>
                                    Décaisser
                                </button>
                            </div>
                        )}
                        <p className="gift-cards__hint">Pour une réparation, réglez le devis avec le mode « Carte cadeau » dans son suivi des paiements.</p>

                        {detailError && <p className="gift-cards__error">{detailError}</p>}
                        {pdfError && <p className="gift-cards__error">{pdfError}</p>}

                        <table className="gift-cards__table">
                            <thead>
                                <tr><th>Date</th><th>Mouvement</th><th>Détail</th><th className="num">Montant</th><th className="num">Solde</th></tr>
                            </thead>
                            <tbody>
                                {(selected.movements || []).map(m => (
                                    <tr key={m.id}>
                                        <td>{dateFr(m.created_at)}</td>
                                        <td>{MOVEMENT_LABELS[m.type]}</td>
                                        <td>
                                            {m.quote ? <Link href={`/atelier/devis/${m.quote.id}`}>{m.note || m.quote.reference}</Link> : m.note}
                                            {m.user && <span className="gift-cards__muted"> · {m.user}</span>}
                                        </td>
                                        <td className="num">{m.amount > 0 ? '+' : ''}{euros(m.amount)}</td>
                                        <td className="num">{euros(m.balance_after)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>

                        <div className="gift-cards__actions">
                            <button type="button" className="gift-cards__btn gift-cards__btn--secondary" onClick={() => setPrintMode('a5')}>
                                Imprimer
                            </button>
                            <button
                                type="button"
                                className="gift-cards__btn gift-cards__btn--secondary"
                                disabled={pdfJob !== null}
                                onClick={() => setPdfJob({ format: 'a5', cards: [selected], filename: `carte-cadeau-${selected.code}` })}
                            >
                                {pdfJob?.format === 'a5' ? 'Création du PDF…' : 'Télécharger le PDF (mail)'}
                            </button>
                            {printable(selected) && (
                                <button type="button" className="gift-cards__btn gift-cards__btn--secondary" onClick={() => toggleToPrint(selected)}>
                                    {toPrint.has(selected.id) ? 'Retirer de la planche A6' : 'Ajouter à la planche A6'}
                                </button>
                            )}
                            {selected.status === 'active' && selected.balance === selected.initial_amount && (
                                <button type="button" className="gift-cards__btn gift-cards__btn--danger" onClick={handleCancel}>
                                    Annuler la carte
                                </button>
                            )}
                            <button type="button" className="gift-cards__btn gift-cards__btn--link" onClick={() => setSelected(null)}>
                                Fermer
                            </button>
                        </div>

                    </section>
                )}

                <section className="gift-cards__panel">
                    <div className="gift-cards__list-head">
                        <h2>Cartes émises</h2>
                        <input
                            type="search"
                            className="gift-cards__search"
                            placeholder="Code, acheteur, bénéficiaire…"
                            value={search}
                            onChange={e => setSearch(e.target.value)}
                        />
                    </div>
                    {toPrint.size > 0 && (
                        <div className="gift-cards__print-bar">
                            <p>
                                <strong>{toPrint.size} carte{toPrint.size > 1 ? 's' : ''}</strong> à imprimer en A6
                                {' '}· {feuilles.length} feuille{feuilles.length > 1 ? 's' : ''} A4, 4 cartes par feuille, à couper en croix
                            </p>
                            <button
                                type="button"
                                className="gift-cards__btn gift-cards__btn--primary"
                                disabled={pdfJob !== null}
                                onClick={() => setPdfJob({ format: 'a6', cards: planche, filename: `cartes-cadeaux-A6-${today()}` })}
                            >
                                {pdfJob?.format === 'a6' ? 'Création du PDF…' : 'Télécharger le PDF (A6)'}
                            </button>
                            <button type="button" className="gift-cards__btn gift-cards__btn--secondary" onClick={() => setPrintMode('a6')}>
                                Imprimer en A6
                            </button>
                            <button type="button" className="gift-cards__btn gift-cards__btn--link" onClick={() => setToPrint(new Map())}>
                                Tout décocher
                            </button>
                            {pdfError && <p className="gift-cards__error">{pdfError}</p>}
                        </div>
                    )}
                    {isLoading ? (
                        <p className="gift-cards__muted">Chargement…</p>
                    ) : cards.length === 0 ? (
                        <p className="gift-cards__muted">Aucune carte cadeau.</p>
                    ) : (
                        <table className="gift-cards__table gift-cards__table--list">
                            <thead>
                                <tr>
                                    <th className="gift-cards__check">
                                        <input
                                            type="checkbox"
                                            checked={allVisibleChecked}
                                            onChange={toggleAllVisible}
                                            disabled={visiblePrintable.length === 0}
                                            aria-label="Cocher toutes les cartes affichées pour l'impression A6"
                                            title="Imprimer en A6"
                                        />
                                    </th>
                                    <th>Code</th><th>Émise le</th><th>Pour / par</th><th className="num">Montant</th><th className="num">Solde</th><th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                {cards.map(card => (
                                    <tr key={card.id} onClick={() => openCard(card.id)} className={selected?.id === card.id ? 'is-selected' : ''}>
                                        <td className="gift-cards__check" onClick={e => e.stopPropagation()}>
                                            {printable(card) && (
                                                <input
                                                    type="checkbox"
                                                    checked={toPrint.has(card.id)}
                                                    onChange={() => toggleToPrint(card)}
                                                    aria-label={`Imprimer la carte ${card.code} en A6`}
                                                />
                                            )}
                                        </td>
                                        <td className="gift-cards__code-cell">{card.code}</td>
                                        <td>{dateFr(card.issued_at)}</td>
                                        <td>{owner(card)}</td>
                                        <td className="num">{euros(card.initial_amount)}</td>
                                        <td className="num">{euros(card.balance)}</td>
                                        <td><em className={`gift-cards__status gift-cards__status--${card.status}`}>{STATUS_LABELS[card.status]}</em></td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </section>

                {/* Cartes du PDF à télécharger, rendues hors écran le temps de le fabriquer */}
                {pdfJob && (
                    <div ref={pdfRef} className={`gift-cards-pdf gift-cards-pdf--${pdfJob.format}`} aria-hidden="true">
                        {pdfJob.cards.map(card => <GiftCardVisual key={card.id} card={card} />)}
                    </div>
                )}

                {/* Planche A6, rendue seulement le temps de l'impression (cachée à l'écran) */}
                {printMode === 'a6' && (
                    <div className="gift-cards-planche">
                        {feuilles.map((feuille, i) => (
                            <div key={i} className="gift-cards-planche__feuille">
                                {feuille.map(card => <GiftCardVisual key={card.id} card={card} />)}
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </MainLayout>
    );
}

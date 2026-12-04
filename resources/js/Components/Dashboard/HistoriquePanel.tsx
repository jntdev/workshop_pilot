import { useEffect, useMemo, useRef, useState, type PointerEvent, type ReactNode, type RefObject } from 'react';
import {
    MENSUEL, RESULTAT, BILAN, EX, MOIS_EX, REGLAGES_DEPART, type Reglages,
    progression, nature, rentabilite, projection, resume, nomMois,
} from './Pilotage/historique';

/** Onglet « Pilotage » : historique 2024-2026 (ventes, trésorerie, résultat, bilan) et projection de trésorerie jusqu'à décembre 2027. */

const STORAGE_KEY = 'dashboard.historique.reglages';
const nf = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });
const nf1 = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
const eur = (v: number | null | undefined) => (v === null || v === undefined ? '—' : `${nf.format(Math.round(v))} €`);
const eurS = (v: number | null | undefined) => (v === null || v === undefined ? '—' : `${v > 0 ? '+' : ''}${nf.format(Math.round(v))} €`);
const pctS = (v: number | null | undefined) => (v === null || v === undefined ? '—' : `${v > 0 ? '+' : ''}${nf1.format(v)} %`);
const k = (v: number) => (v === 0 ? '0' : `${nf.format(v / 1000)} k€`);
const kLabel = (v: number) => `${nf1.format(v / 1000)} k€`;

function niceStep(raw: number): number {
    const p = 10 ** Math.floor(Math.log10(Math.max(raw, 1)));
    const n = raw / p;
    return (n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10) * p;
}

function useLargeur(): [RefObject<HTMLDivElement | null>, number] {
    const ref = useRef<HTMLDivElement>(null);
    const [w, setW] = useState(720);
    useEffect(() => {
        if (!ref.current) return;
        const o = new ResizeObserver(e => setW(e[0].contentRect.width));
        o.observe(ref.current);
        return () => o.disconnect();
    }, []);
    return [ref, w];
}

function lireReglages(): Reglages {
    try {
        const s = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? 'null');
        if (s && typeof s === 'object') {
            const r = { ...REGLAGES_DEPART };
            (Object.keys(REGLAGES_DEPART) as (keyof Reglages)[]).forEach(c => {
                if (typeof s[c] === typeof REGLAGES_DEPART[c]) (r as Record<string, unknown>)[c] = s[c];
            });
            return r;
        }
    } catch { /* réglages de départ */ }
    return { ...REGLAGES_DEPART };
}

/* ---------- Graphique en barres : les mêmes mois côte à côte (mai → avril), deux exercices ---------- */

interface Barre { ex: string; rang: number; parts: { v: number; cls: string }[]; total: number; note?: string }

function BarresMois({ barres, label, tip }: { barres: Barre[]; label: string; tip: (rang: number) => string[] }) {
    const [ref, width] = useLargeur();
    const [hover, setHover] = useState<number | null>(null);
    const W = Math.max(300, Math.round(width)), narrow = W < 560, H = 260, ml = 48, mr = 6, mt = 10, mb = 26;
    const max = Math.max(1, ...barres.map(b => b.total));
    const step = niceStep(max / 4), hi = Math.ceil((max * 1.05) / step) * step;
    const pw = W - ml - mr, ph = H - mt - mb, slot = pw / 12, bw = (slot * 0.78) / EX.length;
    const yAt = (v: number) => mt + ph * (1 - v / hi);
    const xBar = (rang: number, ex: string) => ml + slot * (rang - 1) + slot * 0.11 + bw * EX.indexOf(ex as (typeof EX)[number]);
    const ticks: number[] = [];
    for (let v = 0; v <= hi + 0.5; v += step) ticks.push(v);
    const onMove = (e: PointerEvent<SVGRectElement>) => {
        const r = e.currentTarget.ownerSVGElement?.getBoundingClientRect();
        if (!r) return;
        const x = ((e.clientX - r.left) * W) / r.width, rang = Math.floor((x - ml) / slot) + 1;
        setHover(rang >= 1 && rang <= 12 ? rang : null);
    };
    const left = hover === null ? 0 : Math.min(Math.max(0, ((ml + slot * (hover - 0.5)) * width) / W + 12), Math.max(0, width - 250));
    return (
        <div className="histo-chart" ref={ref}>
            <svg viewBox={`0 0 ${W} ${H}`} role="img" aria-label={label}>
                {ticks.map(v => (
                    <g key={v}>
                        <line className="histo-chart__grid" x1={ml} x2={W - mr} y1={yAt(v)} y2={yAt(v)} />
                        <text className="histo-chart__axis" x={ml - 6} y={yAt(v) + 4} textAnchor="end">{k(v)}</text>
                    </g>
                ))}
                {MOIS_EX.map((m, i) => (
                    <text key={m} className="histo-chart__axis" x={ml + slot * (i + 0.5)} y={H - 8} textAnchor="middle">{narrow ? m.charAt(0).toUpperCase() : m}</text>
                ))}
                {barres.map(b => {
                    let base = 0;
                    return b.parts.map((p, i) => {
                        const y0 = yAt(base), y1 = yAt(base + Math.max(0, p.v));
                        base += Math.max(0, p.v);
                        return <rect key={`${b.ex}-${b.rang}-${i}`} className={`histo-chart__bar ${p.cls}`} x={xBar(b.rang, b.ex)} width={Math.max(1, bw - 1)} y={y1} height={Math.max(0, y0 - y1)} />;
                    });
                })}
                <rect className="histo-chart__hit" x={ml} y={mt} width={pw} height={ph} onPointerMove={onMove} onPointerLeave={() => setHover(null)} />
            </svg>
            {hover !== null && (
                <div className="histo-chart__tip" style={{ left }}>
                    <strong>{MOIS_EX[hover - 1]}</strong>
                    {tip(hover).map((t, i) => <div key={i}>{t}</div>)}
                </div>
            )}
        </div>
    );
}

/* ---------- Courbe du solde bancaire : réel, puis projeté ---------- */

function CourbeSolde({ reel, projete }: { reel: { mois: string; v: number }[]; projete: { mois: string; v: number }[] }) {
    const [ref, width] = useLargeur();
    const [hover, setHover] = useState<number | null>(null);
    const tous = reel.concat(projete), n = tous.length;
    const W = Math.max(300, Math.round(width)), narrow = W < 560, H = 290, ml = 48, mr = 18, mt = 26, mb = 26;
    let lo = Math.min(0, ...tous.map(p => p.v)), hi = Math.max(...tous.map(p => p.v)) * 1.12;
    const step = niceStep((hi - lo) / 4);
    lo = Math.floor(lo / step) * step; hi = Math.ceil(hi / step) * step;
    const pw = W - ml - mr, ph = H - mt - mb;
    const xAt = (i: number) => ml + 6 + ((pw - 12) * i) / (n - 1);
    const yAt = (v: number) => mt + (ph * (hi - v)) / (hi - lo);
    const ticks: number[] = [];
    for (let v = lo; v <= hi + 0.5; v += step) ticks.push(v);
    const pts = (a: { v: number }[], dec: number) => a.map((p, i) => `${xAt(i + dec).toFixed(1)},${yAt(p.v).toFixed(1)}`).join(' ');
    const iCoupe = reel.length - 1;
    const bas = projete.reduce((a, p, i) => (p.v < projete[a].v ? i : a), 0);
    const pas = narrow ? ['04', '10'] : ['01', '04', '07', '10'];
    const onMove = (e: PointerEvent<SVGRectElement>) => {
        const r = e.currentTarget.ownerSVGElement?.getBoundingClientRect();
        if (!r) return;
        const x = ((e.clientX - r.left) * W) / r.width, i = Math.round(((x - ml - 6) / (pw - 12)) * (n - 1));
        setHover(i >= 0 && i < n ? i : null);
    };
    const left = hover === null ? 0 : Math.min(Math.max(0, (xAt(hover) * width) / W + 12), Math.max(0, width - 200));
    return (
        <div className="histo-chart" ref={ref}>
            <svg viewBox={`0 0 ${W} ${H}`} role="img" aria-label="Solde du compte bancaire : réel d'avril 2025 à novembre 2026, projeté jusqu'à décembre 2027">
                {ticks.map(v => (
                    <g key={v}>
                        <line className="histo-chart__grid" x1={ml} x2={W - mr} y1={yAt(v)} y2={yAt(v)} />
                        <text className="histo-chart__axis" x={ml - 6} y={yAt(v) + 4} textAnchor="end">{k(v)}</text>
                    </g>
                ))}
                {tous.map((p, i) => (pas.includes(p.mois.slice(5)) ? <text key={p.mois} className="histo-chart__axis" x={xAt(i)} y={H - 8} textAnchor="middle">{nomMois(p.mois, true)}</text> : null))}
                {lo < 0 && <line className="histo-chart__zero" x1={ml} x2={W - mr} y1={yAt(0)} y2={yAt(0)} />}
                <line className="histo-chart__guide" x1={xAt(iCoupe)} x2={xAt(iCoupe)} y1={mt - 14} y2={H - mb} />
                <text className="histo-chart__axis" x={xAt(iCoupe) + 5} y={mt - 15}>projection →</text>
                <polyline className="histo-chart__line" points={pts(reel, 0)} />
                <polyline className="histo-chart__line histo-chart__line--proj" points={pts([reel[iCoupe]].concat(projete), iCoupe)} />
                {tous.map((p, i) => <circle key={p.mois} className={`histo-chart__dot ${i > iCoupe ? 'histo-chart__dot--proj' : ''}`} cx={xAt(i)} cy={yAt(p.v)} r={i > iCoupe ? 3.2 : 2.6} />)}
                {projete.length > 0 && (
                    <>
                        <text className="histo-chart__label" x={xAt(iCoupe + 1 + bas)} y={yAt(projete[bas].v) + 18} textAnchor="middle">{kLabel(projete[bas].v)}</text>
                        <text className="histo-chart__label" x={xAt(n - 1) + 2} y={yAt(projete[projete.length - 1].v) - 10} textAnchor="end">{kLabel(projete[projete.length - 1].v)}</text>
                    </>
                )}
                <rect className="histo-chart__hit" x={ml} y={mt} width={pw} height={ph} onPointerMove={onMove} onPointerLeave={() => setHover(null)} />
            </svg>
            {hover !== null && (
                <div className="histo-chart__tip" style={{ left }}>
                    <strong>Fin {nomMois(tous[hover].mois)}</strong>
                    <div>{eur(tous[hover].v)}{hover > iCoupe ? ', projeté' : ''}</div>
                </div>
            )}
        </div>
    );
}

/* ---------- Petits éléments ---------- */

function Etape({ titre, sous, valeur, evol, note }: { titre: string; sous: string; valeur?: string; evol?: string | null; note?: string }) {
    return (
        <div className="histo-card__step">
            <dt>{titre}<span>{sous}</span></dt>
            <dd>
                {valeur && <b>{valeur}</b>}
                {evol && <small className="histo-card__up">{evol}</small>}
                {note && <small>{note}</small>}
            </dd>
        </div>
    );
}

function Section({ titre, children, note }: { titre: string; children: ReactNode; note?: ReactNode }) {
    return (
        <section className="histo__section">
            <h3 className="histo__h3">{titre}</h3>
            {children}
            {note && <p className="histo__note">{note}</p>}
        </section>
    );
}

function Champ({ label, unite, value, onChange, step = 50, min }: { label: string; unite: string; value: number; onChange: (v: number) => void; step?: number; min?: number }) {
    return (
        <label className="histo-reglages__champ">
            <span>{label}</span>
            <span className="histo-reglages__saisie">
                <input type="number" value={value} step={step} min={min} onChange={e => { const v = Number(e.target.value); if (e.target.value !== '' && !Number.isNaN(v)) onChange(v); }} />
                {unite}
            </span>
        </label>
    );
}

/* ---------- Panneau ---------- */

export default function HistoriquePanel() {
    const [R, setR] = useState<Reglages>(lireReglages);
    useEffect(() => { try { localStorage.setItem(STORAGE_KEY, JSON.stringify(R)); } catch { /* sans mémoire */ } }, [R]);
    const set = <C extends keyof Reglages>(c: C) => (v: Reglages[C]) => setR(r => ({ ...r, [c]: v }));

    const prog = useMemo(progression, []);
    const nat = useMemo(nature, []);
    const renta = useMemo(rentabilite, []);
    const proj = useMemo(() => projection(R), [R]);
    const res = useMemo(() => resume(proj), [proj]);
    const P = (nom: string) => prog.find(p => p.indicateur === nom)!;
    const ventes = P('Ventes'), ebe = P('EBE'), net = P('Résultat net'), treso = P('Trésorerie fin novembre');

    const lignesMois = MENSUEL.filter(r => r.ventes !== null && (EX as readonly string[]).includes(r.exercice));
    const barresVentes = lignesMois.map(r => ({ ex: r.exercice, rang: r.rang, total: r.ventes ?? 0, parts: [{ v: r.ventes ?? 0, cls: r.exercice === EX[0] ? 'histo-chart__bar--ex2' : 'histo-chart__bar--ex3' }] }));
    const barresNature = lignesMois.map(r => {
        const clair = r.exercice === EX[0] ? ' histo-chart__bar--clair' : '';
        return { ex: r.exercice, rang: r.rang, total: r.ventes ?? 0, parts: [{ v: r.prestation ?? 0, cls: `histo-chart__bar--presta${clair}` }, { v: r.materiel ?? 0, cls: `histo-chart__bar--mat${clair}` }] };
    });
    const an = (rang: number, i: number) => (rang <= 8 ? 2025 : 2026) + i;
    const tipVentes = (rang: number) => EX.map((ex, i) => { const r = lignesMois.find(x => x.rang === rang && x.exercice === ex); return `${an(rang, i)} : ${r ? eur(r.ventes) : 'pas encore'}`; });
    const tipNature = (rang: number) => EX.map((ex, i) => {
        const r = lignesMois.find(x => x.rang === rang && x.exercice === ex);
        return r ? `${an(rang, i)} : prestations ${eur(r.prestation)}, matériel ${eur(r.materiel)}${r.origine_repartition === 'estimation' ? ' (estimé)' : ''}` : `${an(rang, i)} : pas encore`;
    });
    const reel = MENSUEL.map(r => ({ mois: r.mois, v: r.banque_fin }));
    const projete = proj.map(p => ({ mois: p.mois, v: p.solde }));
    const moisSarl = Array.from({ length: 12 }, (_, i) => `2027-${String(i + 1).padStart(2, '0')}`);

    return (
        <div className="histo">
            <div className="histo__intro">
                <div>
                    <h2 className="histo__title">Historique 2024-2026 et projection 2027</h2>
                    <p className="histo__lead">
                        Le 1er exercice, celui du lancement, a fini à {eur(net.ex1)}. Le 2e dégage {eur(net.ex2)} de bénéfice.
                        De mai à novembre, les ventes de 2026 progressent de {pctS(ventes.evol3MemesMois)} par rapport à 2025 (chiffres 2026 provisoires).
                    </p>
                </div>
            </div>

            <div className="histo__cards">
                <div className="histo-card">
                    <p className="histo-card__label">Ventes (chiffre d'affaires hors taxes)</p>
                    <dl>
                        <Etape titre="1er exercice" sous="15 mois, lancement" valeur={eur(ventes.ex1)} />
                        <Etape titre="2e exercice" sous="12 mois" valeur={eur(ventes.ex2)} evol={pctS(ventes.evol2)} />
                        <Etape titre="3e exercice" sous="7 mois, à fin novembre 2026" valeur={eur(ventes.ex3)} evol={pctS(ventes.evol3)} />
                    </dl>
                    <p className="histo-card__sub">En 7 mois, le 3e exercice dépasse déjà les 12 mois du 2e. Sur les mêmes mois, la hausse est de {pctS(ventes.evol3MemesMois)}.</p>
                </div>
                <div className="histo-card">
                    <p className="histo-card__label">Excédent brut d'exploitation (EBE)</p>
                    <dl>
                        <Etape titre="1er exercice" sous="15 mois, lancement" valeur={eur(ebe.ex1)} />
                        <Etape titre="2e exercice" sous="mai 2025 → avril 2026" valeur={eur(ebe.ex2)} evol={eurS(ebe.evol2)} />
                        <Etape titre="3e exercice" sous="en cours" note="connu à la clôture, le 30/04/2027" />
                    </dl>
                    <p className="histo-card__sub">Ce que l'activité dégage une fois payés les achats, le loyer, les charges et les salaires, avant les amortissements et les intérêts des prêts.</p>
                </div>
                <div className="histo-card">
                    <p className="histo-card__label">Résultat net</p>
                    <dl>
                        <Etape titre="1er exercice" sous="15 mois, lancement" valeur={eur(net.ex1)} />
                        <Etape titre="2e exercice" sous="mai 2025 → avril 2026" valeur={eur(net.ex2)} evol={eurS(net.evol2)} />
                        <Etape titre="3e exercice" sous="à fin novembre 2026, provisoire" valeur={eur(net.ex3)} evol={pctS(net.evol3)} />
                    </dl>
                    <p className="histo-card__sub">Le provisoire ne compte ni les amortissements ni le stock de fin d'exercice. La hausse se compare au 2e exercice à la même date : {eur(net.ex2ADate)} fin novembre 2025, qui a fini à {eur(net.ex2)} après l'hiver et la clôture.</p>
                </div>
                <div className="histo-card">
                    <p className="histo-card__label">Trésorerie fin novembre (compte bancaire)</p>
                    <dl>
                        <Etape titre="1er exercice" sous="fin novembre 2024" valeur={eur(treso.ex1)} note="relevés de 2024 attendus" />
                        <Etape titre="2e exercice" sous="fin novembre 2025" valeur={eur(treso.ex2)} />
                        <Etape titre="3e exercice" sous="fin novembre 2026" valeur={eur(treso.ex3)} evol={pctS(treso.evol3)} />
                    </dl>
                </div>
            </div>

            <Section titre="Ventes hors taxes, mois par mois" note="Location, atelier et vente de vélos et d'accessoires. La saison se joue en juillet et août.">
                <div className="histo__legend">
                    <span><i className="histo__swatch histo__swatch--ex2" />2e exercice, mai 2025 → avril 2026</span>
                    <span><i className="histo__swatch histo__swatch--ex3" />Exercice en cours, depuis mai 2026 (provisoire)</span>
                </div>
                <BarresMois barres={barresVentes} label="Ventes hors taxes par mois, 2025-2026 et 2026-2027 côte à côte" tip={tipVentes} />
            </Section>

            <Section titre="Prestations et matériel, mois par mois" note="Depuis février 2026, la répartition vient des factures du workshop, ligne par ligne. De mai 2025 à janvier 2026, elle est estimée à partir des achats de marchandises (revendus en moyenne 1,5 fois leur prix d'achat) et de la saison observée en 2026.">
                <div className="histo__legend">
                    <span><i className="histo__swatch histo__swatch--presta" />Prestations : location et main-d'œuvre</span>
                    <span><i className="histo__swatch histo__swatch--mat" />Matériel : vélos, pièces, accessoires</span>
                    <span>À gauche 2025-2026, en plus clair ; à droite 2026-2027</span>
                </div>
                <BarresMois barres={barresNature} label="Ventes par mois, prestations et matériel, 2025-2026 et 2026-2027 côte à côte" tip={tipNature} />
                <div className="histo__table-wrap">
                    <table className="histo-table">
                        <thead><tr><th>De mai à novembre</th><th>2025</th><th>2026</th><th>Évolution</th></tr></thead>
                        <tbody>{nat.map(r => <tr key={r.nature} className={r.total ? 'histo-table__total' : ''}><td>{r.nature}</td><td>{eur(r.a2025)}</td><td>{eur(r.a2026)}</td><td>{pctS(r.evol)}</td></tr>)}</tbody>
                    </table>
                </div>
            </Section>

            <div className="histo__two">
                <Section titre="Compte de résultat des exercices clos" note="Au 2e exercice, la répartition prestations / matériel est requalifiée d'après les factures et les achats. Les produits annexes comprennent la sous-location de l'appartement compris dans le bail commercial (500 € par mois).">
                    <div className="histo__table-wrap">
                        <table className="histo-table">
                            <thead><tr><th>En euros</th><th>1er exercice<br />15 mois</th><th>2e exercice<br />12 mois</th></tr></thead>
                            <tbody>{RESULTAT.slice().sort((a, b) => a.ordre - b.ordre).map(r => (
                                <tr key={r.ligne} className={`histo-table__${r.niveau}`}><td>{r.ligne}</td><td className={r.ex_2024_2025 < 0 ? 'histo-table__neg' : ''}>{eur(r.ex_2024_2025)}</td><td className={r.ex_2025_2026 < 0 ? 'histo-table__neg' : ''}>{eur(r.ex_2025_2026)}</td></tr>
                            ))}</tbody>
                        </table>
                        <table className="histo-table">
                            <thead><tr><th>Rapporté aux ventes</th><th>EBE</th><th>Résultat net</th></tr></thead>
                            <tbody>{renta.map(r => <tr key={r.exercice}><td>{r.exercice}</td><td>{nf1.format(r.ebe)} %</td><td>{nf1.format(r.net)} %</td></tr>)}</tbody>
                        </table>
                    </div>
                </Section>
                <Section titre="Bilan et financement" note="Financée au départ par 1 000 € de capital, 41 500 € de prêts bancaires et les apports des associés en compte courant. Les trois prêts coûtent 827 € par mois jusqu'au début de 2029 ; au 30/11/2026, le capital restant dû est estimé d'après l'échéancier.">
                    <div className="histo__table-wrap">
                        <table className="histo-table">
                            <thead><tr><th>En euros</th><th>30/04/2025</th><th>30/04/2026</th><th>30/11/2026<br />provisoire</th></tr></thead>
                            <tbody>{BILAN.map(r => (
                                <tr key={r.ligne}><td>{r.ligne}</td>{[r.au_2025_04_30, r.au_2026_04_30, r.au_2026_11_30].map((v, i) => <td key={i} className={v !== null && v < 0 ? 'histo-table__neg' : ''}>{eur(v)}</td>)}</tr>
                            ))}</tbody>
                        </table>
                    </div>
                </Section>
            </div>

            <section className="histo__section histo__proj">
                <p className="histo__eyebrow">Projection</p>
                <h3 className="histo__h3">Trésorerie de décembre 2026 à décembre 2027</h3>
                <p className="histo__note">Des repères, pas des comptes : chaque mois reprend les entrées et sorties réelles du même mois de l'année précédente, plus les décisions déjà prises et les réglages ci-dessous. Point de départ : le solde réel fin novembre 2026.</p>
                <p className="histo__lead">
                    Point bas : <b>{eur(res.bas.solde)}</b> en {res.bas.nom}. Fin avril 2027 : <b>{eur(res.avril)}</b>.
                    Ton compte courant est soldé en <b>{res.compteCourantSolde}</b>, ton salaire démarre en <b>{res.premierSalaire}</b>.
                    Fin décembre 2027 : <b>{eur(res.fin)}</b>.
                </p>
                <form className="histo-reglages" onSubmit={e => e.preventDefault()}>
                    <Champ label="Tirage sur ton compte courant, par mois de décembre à février" unite="€" value={R.tirageHiver} onChange={set('tirageHiver')} min={0} />
                    <Champ label="Tirage sur ton compte courant, par mois à partir de mai 2027" unite="€" value={R.tirageEte} onChange={set('tirageEte')} min={0} />
                    <Champ label="Ton salaire net, une fois le compte courant soldé" unite="€ / mois" value={R.salaire} onChange={set('salaire')} min={0} />
                    <Champ label="Cotisations sur ton salaire (gérant majoritaire de SARL)" unite="%" value={R.charges} onChange={set('charges')} step={1} min={0} />
                    <Champ label="Prime de fin d’année du salarié, en décembre, coût pour la société" unite="€" value={R.prime} onChange={set('prime')} min={0} />
                    <Champ label="Coût du passage de SAS en SARL (estimation sans devis)" unite="€" value={R.sarl} onChange={set('sarl')} step={100} min={0} />
                    <label className="histo-reglages__champ">
                        <span>Mois du passage en SARL</span>
                        <span className="histo-reglages__saisie">
                            <select value={R.sarlMois} onChange={e => set('sarlMois')(e.target.value)}>
                                {moisSarl.map(m => <option key={m} value={m}>{nomMois(m)}</option>)}
                            </select>
                        </span>
                    </label>
                    <Champ label="Ventes de l'hiver 2026-2027, par rapport à l'hiver précédent" unite="%" value={R.gHiver} onChange={set('gHiver')} step={5} />
                    <Champ label="Ventes de la saison 2027, par rapport à 2026" unite="%" value={R.gSaison} onChange={set('gSaison')} step={5} />
                    <Champ label="Prix de revente d'un T3S après la saison" unite="€ TTC" value={R.prixT3S} onChange={set('prixT3S')} min={0} />
                    <div className="histo-reglages__actions"><button type="button" className="histo-reglages__reset" onClick={() => setR({ ...REGLAGES_DEPART })}>Revenir aux hypothèses de départ</button></div>
                </form>
                <div className="histo__legend">
                    <span><i className="histo__swatch histo__swatch--ex3" />Solde réel, d'après la comptabilité</span>
                    <span><i className="histo__swatch histo__swatch--dash" />Solde projeté</span>
                </div>
                <CourbeSolde reel={reel} projete={projete} />
                <div className="histo__table-wrap">
                    <table className="histo-table histo-table--proj">
                        <thead><tr><th>Mois</th><th>Activité courante</th><th>25 T3S</th><th>Vélos Adris, antivols, éclairages</th><th>Movezia, LVN, prime, SARL</th><th>TVA sur ces achats et ventes</th><th>Ton compte courant, puis ton salaire</th><th>Solde fin de mois</th></tr></thead>
                        <tbody>{proj.map(p => (
                            <tr key={p.mois}><td>{p.nom}</td><td>{eur(p.activite)}</td><td>{eur(p.t3s)}</td><td>{eur(p.achatsVentes)}</td><td>{eur(p.charges)}</td><td>{eur(p.tva)}</td><td>{eur(p.toi)}</td><td className={p.solde < 0 ? 'histo-table__neg' : ''}>{eur(p.solde)}</td></tr>
                        ))}</tbody>
                    </table>
                </div>
                <details className="histo__details">
                    <summary>Les hypothèses de la projection</summary>
                    <ul>
                        <li>Activité courante : pour chaque mois, l'écart de solde du même mois de l'année précédente (décembre 2025 à novembre 2026) : ventes, achats courants, loyer, salaire de Nicolas, impôts, échéances des prêts. Sont retirés ce qui ne se répétera pas : les tirages d'octobre-novembre 2026, l'achat de vélos Adris immobilisés d'octobre 2026, environ 2 900 € de travaux (électricité, plomberie, artisan, de juin à novembre 2026) et Movezia en novembre. Si les ventes progressent, la moitié des ventes en plus reste sur le compte.</li>
                        <li>25 T3S : 22 200 € TTC payés par tiers en décembre 2026, juillet et août 2027 ; TVA de 3 700 € récupérée en mai ; revente des 25 vélos en septembre et octobre, TVA reversée le mois suivant. Ils remplacent la flotte de location de 2026.</li>
                        <li>Vélos Adris : Vitesse payé le 3 décembre par Factofrance (3 583,02 € TTC), sans revente prévue ; commande n°3696 (1 610,65 € TTC) revendue au prix public en avril (2 498 € TTC).</li>
                        <li>20 antivols ABUS 402 (21,22 € HT) et 20 éclairages AXA Niteline (15,78 € HT), achetés d'avril à août 2027.</li>
                        <li>Movezia : 238,80 € TTC par mois jusqu'en octobre 2027. Facture LVN propreté : 288 € en décembre.</li>
                        <li>Compte courant de Jonathan : 11 457 € au 30/11/2026 (les 800 € tirés le 3 décembre font partie du tirage de décembre). Son salaire démarre le mois qui suit celui où le compte courant est soldé.</li>
                        <li>Passage de SAS en SARL en mai 2027, après la clôture, Julien restant associé : Jonathan, gérant majoritaire, cotise comme travailleur non salarié (environ 45 % de son salaire net, contre 75 à 80 % pour un président de SAS).</li>
                        <li>TVA : récupérée deux mois après le paiement sur les achats, reversée le mois suivant sur les ventes.</li>
                    </ul>
                </details>
            </section>
        </div>
    );
}

/**
 * Historique 2024-2026 et projection de trésorerie de décembre 2026 à décembre 2027 (travail du 03/12/2026).
 * Les chiffres viennent de historique.json, produit par gerant/scripts/historique_construire.py à partir des FEC Indy,
 * des comptes annuels Cerfrance du 1er exercice et des factures du workshop (répartition prestations / matériel).
 * La projection rejoue les flux réels du même mois de l'année précédente, plus les décisions connues : ce sont des repères.
 */
import donnees from './historique.json';

export interface Mois {
    mois: string; mois_nom: string; exercice: string; rang: number;
    ventes: number | null; materiel: number | null; prestation: number | null; origine_repartition: string | null;
    banque_fin: number; resultat_cumule: number | null;
}
export interface LigneResultat { ordre: number; ligne: string; niveau: string; ex_2024_2025: number; ex_2025_2026: number }
export interface LigneBilan { ordre: number; ligne: string; au_2025_04_30: number | null; au_2026_04_30: number | null; au_2026_11_30: number | null }

export const MENSUEL = donnees.mensuel as Mois[];
export const RESULTAT = donnees.resultat as LigneResultat[];
export const BILAN = donnees.bilan as LigneBilan[];
export const EX = ['2025-2026', '2026-2027'] as const;
export const MOIS_EX = ['mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.', 'janv.', 'févr.', 'mars', 'avr.'];
const MOIS_COURTS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

export const nomMois = (m: string, court = false): string => `${MOIS_COURTS[+m.slice(5) - 1]} ${court ? m.slice(2, 4) : m.slice(0, 4)}`;
const decale = (m: string, n: number): string => new Date(Date.UTC(+m.slice(0, 4), +m.slice(5) - 1 + n, 1)).toISOString().slice(0, 7);
const ligne = (nom: string): LigneResultat => RESULTAT.find(r => r.ligne === nom) as LigneResultat;
const parMois = (m: string): Mois | undefined => MENSUEL.find(r => r.mois === m);
const pct = (a: number | null | undefined, b: number | null | undefined): number | null =>
    a && b !== null && b !== undefined ? Math.round((b / a - 1) * 1000) / 10 : null;

/** Ventes des mois de mai à novembre (rang 1 à 7) d'un exercice, pour une rubrique. */
function maiNov(ex: string, champ: 'ventes' | 'materiel' | 'prestation'): number {
    return MENSUEL.filter(r => r.exercice === ex && r.rang >= 1 && r.rang <= 7).reduce((s, r) => s + (r[champ] ?? 0), 0);
}

export interface Progression { indicateur: string; ex1: number | null; ex2: number | null; ex3: number | null; evol2: number | null; evol3: number | null; ex2ADate?: number | null; evol3MemesMois?: number | null }

/** Les quatre indicateurs du haut : ventes, EBE, résultat net, trésorerie fin novembre. */
export function progression(): Progression[] {
    const v1 = ligne('Ventes').ex_2024_2025, v2 = ligne('Ventes').ex_2025_2026, v3 = Math.round(maiNov('2026-2027', 'ventes'));
    const e1 = ligne("Excédent brut d'exploitation").ex_2024_2025, e2 = ligne("Excédent brut d'exploitation").ex_2025_2026;
    const r1 = ligne('Résultat net').ex_2024_2025, r2 = ligne('Résultat net').ex_2025_2026;
    const cumul = (m: string) => { const r = parMois(m); return r && r.resultat_cumule !== null ? Math.round(r.resultat_cumule) : null; };
    const banque = (m: string) => { const r = parMois(m); return r ? Math.round(r.banque_fin) : null; };
    const r2Nov = cumul('2025-11'), r3Nov = cumul('2026-11'), b2 = banque('2025-11'), b3 = banque('2026-11');
    return [
        { indicateur: 'Ventes', ex1: v1, ex2: v2, ex3: v3, evol2: pct(v1, v2), evol3: pct(v2, v3), evol3MemesMois: pct(maiNov('2025-2026', 'ventes'), v3) },
        { indicateur: 'EBE', ex1: e1, ex2: e2, ex3: null, evol2: e2 - e1, evol3: null },
        { indicateur: 'Résultat net', ex1: r1, ex2: r2, ex3: r3Nov, evol2: r2 - r1, evol3: pct(r2Nov, r3Nov), ex2ADate: r2Nov },
        { indicateur: 'Trésorerie fin novembre', ex1: banque('2024-11'), ex2: b2, ex3: b3, evol2: null, evol3: pct(b2, b3) },
    ];
}

/** Prestations et matériel de mai à novembre, 2025 (répartition estimée) et 2026 (factures du workshop). */
export function nature(): { nature: string; a2025: number; a2026: number; evol: number | null; total?: boolean }[] {
    return ([['Prestations (location, atelier)', 'prestation'], ['Matériel (vélos, pièces, accessoires)', 'materiel'], ['Total des ventes', 'ventes']] as const)
        .map(([n, champ]) => {
            const a = Math.round(maiNov('2025-2026', champ)), b = Math.round(maiNov('2026-2027', champ));
            return { nature: n, a2025: a, a2026: b, evol: pct(a, b), total: champ === 'ventes' };
        });
}

/** EBE et résultat net en pourcentage des ventes, exercices clos. */
export function rentabilite(): { exercice: string; ebe: number; net: number }[] {
    const v = ligne('Ventes'), e = ligne("Excédent brut d'exploitation"), n = ligne('Résultat net');
    const p = (a: number, b: number) => Math.round((a / b) * 1000) / 10;
    return [
        { exercice: '1er exercice', ebe: p(e.ex_2024_2025, v.ex_2024_2025), net: p(n.ex_2024_2025, v.ex_2024_2025) },
        { exercice: '2e exercice', ebe: p(e.ex_2025_2026, v.ex_2025_2026), net: p(n.ex_2025_2026, v.ex_2025_2026) },
    ];
}

export interface Reglages {
    tirageHiver: number; tirageEte: number; salaire: number; charges: number; prime: number;
    sarl: number; sarlMois: string; gHiver: number; gSaison: number; prixT3S: number;
}
export const REGLAGES_DEPART: Reglages = {
    tirageHiver: 1300, tirageEte: 1750, salaire: 1750, charges: 45, prime: 1000,
    sarl: 1500, sarlMois: '2027-05', gHiver: 0, gSaison: 0, prixT3S: 900,
};

export interface MoisProjete {
    mois: string; nom: string; activite: number; t3s: number; achatsVentes: number; charges: number; tva: number;
    toi: number; variation: number; solde: number; compteCourant: number;
}

const COMPTE_COURANT_30_11_2026 = 13756.69 - 2300; // compte courant du gérant au 30/11/2026

/** Projection mois par mois, de décembre 2026 à décembre 2027. */
export function projection(R: Reglages): MoisProjete[] {
    const flux = (m: string): number | null => {
        const r = parMois(m), p = parMois(decale(m, -1));
        return r && p ? r.banque_fin - p.banque_fin : null;
    };
    // Éléments ponctuels des mois de référence, qui ne se répètent pas : tirages sur le compte courant (oct.-nov. 2026),
    // achat de vélos Adris immobilisés (oct. 2026), Movezia (finit en oct. 2027), et les travaux confirmés par le gérant
    // le 03/12/2026, à ne pas refaire (TTC) : Brico Dépôt (juin), Paimpol 1C7 électricité (sept., oct., nov.),
    // Valentin Trelat (oct., nov.), Cedeo plomberie (nov.).
    const correction: Record<string, number> = {
        '2026-06': 450.36,
        '2026-09': 386.32,
        '2026-10': 1800 + 4890.17 + 239.24 + 267.75 + 398.75,
        '2026-11': 500 + 238.8 + 446.25 + 632.27 + 55.07,
    };
    const ref = (m: string) => (flux(decale(m, -12)) !== null ? decale(m, -12) : decale(m, -24));
    const mois = Array.from({ length: 13 }, (_, i) => decale('2026-12', i));
    const L: Record<string, Omit<MoisProjete, 'mois' | 'nom' | 'variation' | 'solde' | 'compteCourant'>> = {};
    mois.forEach(m => { L[m] = { activite: 0, t3s: 0, achatsVentes: 0, charges: 0, tva: 0, toi: 0 }; });
    type Cle = 'activite' | 't3s' | 'achatsVentes' | 'charges' | 'tva' | 'toi';
    const met = (m: string, k: Cle, v: number) => { if (L[m]) L[m][k] += v; };
    const achat = (m: string, k: Cle, ttc: number) => { met(m, k, -ttc); met(decale(m, 2), 'tva', ttc / 6); }; // TVA récupérée deux mois après
    const vente = (m: string, k: Cle, ttc: number) => { met(m, k, ttc); met(decale(m, 1), 'tva', -ttc / 6); }; // TVA reversée le mois suivant

    // 25 T3S : 22 200 € TTC par tiers (déc. 2026, juil. et août 2027), TVA de 3 700 € récupérée en mai, revente en sept. et oct.
    ['2026-12', '2027-07', '2027-08'].forEach(m => met(m, 't3s', -7400));
    met('2027-05', 'tva', 3700);
    ['2027-09', '2027-10'].forEach(m => vente(m, 't3s', (25 * R.prixT3S) / 2));
    // Vélos Adris : Vitesse payé le 03/12 (3 583,02 € TTC), commande n°3696 (1 610,65 € TTC) revendue au prix public en avril
    achat('2026-12', 'achatsVentes', 3583.02);
    achat('2026-12', 'achatsVentes', 1610.65);
    vente('2027-04', 'achatsVentes', 1499 + 999);
    // 20 antivols ABUS 402 (21,22 € HT) et 20 éclairages AXA Niteline (15,78 € HT), d'avril à août 2027
    ['2027-04', '2027-05', '2027-06', '2027-07', '2027-08'].forEach(m => achat(m, 'achatsVentes', (20 * (21.22 + 15.78) * 1.2) / 5));
    // Movezia jusqu'en octobre 2027, facture LVN propreté, prime de Nicolas, passage de SAS en SARL
    mois.filter(m => m <= '2027-10').forEach(m => achat(m, 'charges', 238.8));
    met('2026-12', 'charges', -288);
    met('2026-12', 'charges', -R.prime);
    met(R.sarlMois, 'charges', -R.sarl);
    // Activité courante : flux réel du même mois de l'année précédente, et la moitié des ventes en plus si elles progressent
    mois.forEach(m => {
        const r = ref(m), hiver = [12, 1, 2, 3, 4].includes(+m.slice(5));
        const g = (hiver ? R.gHiver : R.gSaison) / 100;
        L[m].activite = (flux(r) ?? 0) + (correction[r] ?? 0) + g * (parMois(r)?.ventes ?? 0) * 0.5;
    });
    // Compte courant du gérant : tirages de décembre à février, rien en mars-avril, puis à partir de mai ; salaire le mois suivant
    let reste = COMPTE_COURANT_30_11_2026, salaire = false, solde = parMois('2026-11')?.banque_fin ?? 0;
    return mois.map(m => {
        const l = L[m];
        if (salaire) l.toi -= R.salaire * (1 + R.charges / 100);
        else {
            const tirage = m <= '2027-02' ? R.tirageHiver : m >= '2027-05' ? R.tirageEte : 0;
            const t = Math.min(tirage, reste);
            reste -= t; l.toi -= t;
            if (reste <= 0.005 && t > 0) salaire = true;
        }
        const variation = l.activite + l.t3s + l.achatsVentes + l.charges + l.tva + l.toi;
        solde += variation;
        return { mois: m, nom: nomMois(m), ...l, variation, solde, compteCourant: reste };
    });
}

export function resume(p: MoisProjete[]) {
    const bas = p.reduce((a, r) => (r.solde < a.solde ? r : a), p[0]);
    const zero = p.find(r => r.compteCourant <= 0.005);
    const salaire = p.find((r, i) => i > 0 && p[i - 1].compteCourant <= 0.005);
    return {
        bas, avril: p.find(r => r.mois === '2027-04')?.solde ?? 0, fin: p[p.length - 1].solde,
        compteCourantSolde: zero ? zero.nom : 'après décembre 2027', premierSalaire: salaire ? salaire.nom : 'après décembre 2027',
    };
}

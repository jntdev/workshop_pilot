import { useMemo, useState } from 'react';
import { apiPut } from '@/utils/api';
import { formatDateParis, formatEuros, messageErreur } from './format';
import type { CommandeDetail } from './types';

interface Props {
    commande: CommandeDetail;
    onChange: () => void;
}

type Brouillon = Record<number, { prixAchat: string; livraison: string }>;

function versSaisie(valeur: number | null): string {
    return valeur === null ? '' : String(valeur).replace('.', ',');
}

function versNombre(saisie: string): number | null {
    const nettoye = saisie.trim().replace(/\s/g, '').replace(',', '.');
    if (nettoye === '') {
        return null;
    }
    const nombre = Number.parseFloat(nettoye);
    return Number.isNaN(nombre) ? null : nombre;
}

function brouillonInitial(commande: CommandeDetail): Brouillon {
    return Object.fromEntries(commande.rentabilite.lignes.map(ligne => [
        ligne.commande_article_id,
        { prixAchat: versSaisie(ligne.prix_achat_ht), livraison: versSaisie(ligne.frais_livraison_ht) },
    ]));
}

/**
 * Prix d'achat et frais de livraison de chaque ligne (coûts internes, jamais montrés au client ni sur la facture),
 * et marge HT de la commande. Masqué en mode Comptoir.
 */
export default function RentabilitePanel({ commande, onChange }: Props) {
    const { rentabilite } = commande;
    const [brouillon, setBrouillon] = useState<Brouillon>(() => brouillonInitial(commande));
    const [isSaving, setIsSaving] = useState(false);
    const [erreur, setErreur] = useState<string | null>(null);

    const lignes = useMemo(() => commande.articles.map(article => {
        const saisie = brouillon[article.id] ?? { prixAchat: '', livraison: '' };
        const venteHt = rentabilite.lignes.find(ligne => ligne.commande_article_id === article.id)?.vente_ht ?? 0;
        const achatHt = (versNombre(saisie.prixAchat) ?? 0) * article.quantite;
        const livraisonHt = versNombre(saisie.livraison) ?? 0;
        return { article, saisie, venteHt, achatHt, livraisonHt, margeHt: venteHt - achatHt - livraisonHt };
    }), [commande.articles, brouillon, rentabilite.lignes]);

    const achatsHt = lignes.reduce((somme, ligne) => somme + ligne.achatHt, 0);
    const livraisonHt = lignes.reduce((somme, ligne) => somme + ligne.livraisonHt, 0);
    const margeHt = rentabilite.ca_ht - achatsHt - livraisonHt;
    const tauxMarge = rentabilite.ca_ht > 0 ? (margeHt / rentabilite.ca_ht) * 100 : null;
    const prixManquants = lignes.filter(ligne => versNombre(ligne.saisie.prixAchat) === null).length;
    const estModifie = lignes.some(({ article, saisie }) => {
        const enregistre = rentabilite.lignes.find(ligne => ligne.commande_article_id === article.id);
        return versNombre(saisie.prixAchat) !== (enregistre?.prix_achat_ht ?? null)
            || versNombre(saisie.livraison) !== (enregistre?.frais_livraison_ht ?? null);
    });

    const modifier = (articleId: number, champ: 'prixAchat' | 'livraison', valeur: string) => {
        setBrouillon(precedent => ({ ...precedent, [articleId]: { ...(precedent[articleId] ?? { prixAchat: '', livraison: '' }), [champ]: valeur } }));
    };

    const enregistrer = async () => {
        setIsSaving(true);
        setErreur(null);
        try {
            await apiPut(`/api/commandes/${commande.id}/couts`, {
                articles: lignes.map(({ article, saisie }) => ({
                    id: article.id,
                    prix_achat_ht: versNombre(saisie.prixAchat),
                    frais_livraison_ht: versNombre(saisie.livraison),
                })),
            });
            onChange();
        } catch (error) {
            setErreur(messageErreur(error, 'Impossible d\'enregistrer les coûts.'));
        } finally {
            setIsSaving(false);
        }
    };

    return (
        <section className="commandes-card commandes-rentabilite sensitive-column">
            <h2 className="commandes-card__title">Rentabilité <span className="commandes-card__meta">(interne, jamais montré au client)</span></h2>

            <table className="commandes-rentabilite__table">
                <thead>
                    <tr>
                        <th>Article</th>
                        <th className="commandes-rentabilite__nombre">Vente HT</th>
                        <th className="commandes-rentabilite__nombre">Prix d'achat HT (unité)</th>
                        <th className="commandes-rentabilite__nombre">Livraison HT (ligne)</th>
                        <th className="commandes-rentabilite__nombre">Marge HT</th>
                    </tr>
                </thead>
                <tbody>
                    {lignes.map(({ article, saisie, venteHt, margeHt: margeLigne }) => (
                        <tr key={article.id}>
                            <td>{article.quantite > 1 && `${article.quantite} × `}{article.velo}</td>
                            <td className="commandes-rentabilite__nombre">{formatEuros(venteHt)}</td>
                            <td className="commandes-rentabilite__nombre">
                                <input
                                    type="text"
                                    inputMode="decimal"
                                    className="commandes-form__input commandes-rentabilite__input"
                                    value={saisie.prixAchat}
                                    onChange={e => modifier(article.id, 'prixAchat', e.target.value)}
                                    placeholder="À saisir"
                                    aria-label={`Prix d'achat HT de ${article.velo}`}
                                />
                            </td>
                            <td className="commandes-rentabilite__nombre">
                                <input
                                    type="text"
                                    inputMode="decimal"
                                    className="commandes-form__input commandes-rentabilite__input"
                                    value={saisie.livraison}
                                    onChange={e => modifier(article.id, 'livraison', e.target.value)}
                                    placeholder="0"
                                    aria-label={`Frais de livraison HT de ${article.velo}`}
                                />
                            </td>
                            <td className={`commandes-rentabilite__nombre ${margeLigne < 0 ? 'commandes-rentabilite__negatif' : ''}`}>{formatEuros(Math.round(margeLigne * 100) / 100)}</td>
                        </tr>
                    ))}
                </tbody>
            </table>

            <dl className="commandes-rentabilite__resume">
                <dt>CA HT</dt>
                <dd>{formatEuros(rentabilite.ca_ht)} <span className="commandes-card__meta">({formatEuros(rentabilite.ca_ttc)} TTC, TVA {rentabilite.taux_tva} %)</span></dd>
                {Math.abs(rentabilite.ajustement_ht) >= 0.01 && (
                    <>
                        <dt>dont écart prix confirmé</dt>
                        <dd>{formatEuros(rentabilite.ajustement_ht)}</dd>
                    </>
                )}
                <dt>Achats HT</dt>
                <dd>{formatEuros(Math.round(achatsHt * 100) / 100)}</dd>
                <dt>Livraison HT</dt>
                <dd>{formatEuros(Math.round(livraisonHt * 100) / 100)}</dd>
                <dt className="commandes-rentabilite__marge">Marge HT</dt>
                <dd className={`commandes-rentabilite__marge ${margeHt < 0 ? 'commandes-rentabilite__negatif' : ''}`}>
                    {formatEuros(Math.round(margeHt * 100) / 100)}
                    {tauxMarge !== null && <span className="commandes-card__meta"> ({tauxMarge.toFixed(1).replace('.', ',')} %)</span>}
                </dd>
            </dl>

            {prixManquants > 0 && (
                <p className="commandes-rentabilite__alerte">
                    Prix d'achat manquant pour {prixManquants} article{prixManquants > 1 ? 's' : ''} : la marge est surestimée.
                </p>
            )}
            <p className="commandes-card__meta">
                {commande.suivi.vendue_le
                    ? `Marge comptée dans le dashboard (colonne Web) au ${formatDateParis(commande.suivi.vendue_le, false)}, date du passage à « Réglée ». Modifier les coûts la recalcule.`
                    : 'La marge sera comptée dans le dashboard (colonne Web) au passage à « Réglée ». Le CA, lui, suit les paiements.'}
            </p>

            {erreur && <p className="commandes-form__error">{erreur}</p>}
            {estModifie && (
                <button type="button" className="commandes-btn commandes-btn--primary" onClick={enregistrer} disabled={isSaving}>
                    {isSaving ? 'Enregistrement…' : 'Enregistrer les coûts'}
                </button>
            )}
        </section>
    );
}

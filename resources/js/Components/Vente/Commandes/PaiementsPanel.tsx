import { useState } from 'react';
import { apiDelete, apiPost } from '@/utils/api';
import { formatDateParis, formatEuros, messageErreur } from './format';
import type { CommandeDetail } from './types';

interface Props {
    commande: CommandeDetail;
    modesPaiement: { value: string; label: string }[];
    onChange: () => void;
    onPasserAReglee: () => void;
}

function brouillonVide(resteADu: number) {
    return {
        amount: resteADu > 0 ? String(resteADu) : '',
        method: 'cb',
        paid_at: new Date().toISOString().slice(0, 16),
        note: '',
    };
}

export default function PaiementsPanel({ commande, modesPaiement, onChange, onPasserAReglee }: Props) {
    const [brouillon, setBrouillon] = useState(() => brouillonVide(commande.reste_a_du));
    const [isSaving, setIsSaving] = useState(false);
    const [erreur, setErreur] = useState<string | null>(null);

    const estSolde = commande.reste_a_du <= 0 && commande.total_regle > 0;
    const peutPasserAReglee = estSolde && ['nouvelle', 'confirmee'].includes(commande.statut);

    const ajouter = async () => {
        const montant = Number.parseFloat(brouillon.amount.replace(',', '.'));
        if (!montant || montant <= 0) {
            setErreur('Le montant doit être supérieur à 0.');
            return;
        }

        setIsSaving(true);
        setErreur(null);
        try {
            await apiPost(`/api/commandes/${commande.id}/paiements`, {
                amount: montant,
                method: brouillon.method,
                paid_at: brouillon.paid_at,
                note: brouillon.note || null,
            });
            setBrouillon(brouillonVide(commande.reste_a_du - montant));
            onChange();
        } catch (error) {
            setErreur(messageErreur(error, 'Impossible d\'enregistrer le paiement.'));
        } finally {
            setIsSaving(false);
        }
    };

    const supprimer = async (paiementId: number) => {
        if (!confirm('Supprimer ce paiement ?')) {
            return;
        }
        try {
            await apiDelete(`/api/commandes/${commande.id}/paiements/${paiementId}`);
            onChange();
        } catch (error) {
            setErreur(messageErreur(error, 'Impossible de supprimer le paiement.'));
        }
    };

    return (
        <section className="commandes-card">
            <h2 className="commandes-card__title">Paiements</h2>

            <div className="commandes-paiements__resume">
                <span>Montant dû : <strong>{formatEuros(commande.montant_du)}</strong></span>
                <span>Réglé : <strong>{formatEuros(commande.total_regle)}</strong></span>
                {commande.reste_a_du > 0 && <span className="commandes-paiements__reste">Reste : {formatEuros(commande.reste_a_du)}</span>}
                {commande.reste_a_du < 0 && <span className="commandes-paiements__trop">Trop perçu : {formatEuros(-commande.reste_a_du)}</span>}
                {estSolde && commande.reste_a_du === 0 && <span className="commandes-paiements__solde">Soldé</span>}
            </div>

            {peutPasserAReglee && (
                <div className="commandes-paiements__suggestion">
                    La commande est entièrement réglée.
                    <button type="button" className="commandes-btn commandes-btn--primary" onClick={onPasserAReglee}>Passer à « Réglée »</button>
                </div>
            )}

            {commande.paiements.length > 0 && (
                <ul className="commandes-paiements__liste">
                    {commande.paiements.map(paiement => (
                        <li key={paiement.id} className="commandes-paiements__item">
                            <span>{formatDateParis(`${paiement.paid_at}:00Z`, false)}</span>
                            <span>{paiement.method_label}</span>
                            <strong>{formatEuros(paiement.amount)}</strong>
                            {paiement.note && <span className="commandes-paiements__note">{paiement.note}</span>}
                            <button type="button" className="commandes-paiements__supprimer" onClick={() => supprimer(paiement.id)} aria-label="Supprimer ce paiement">×</button>
                        </li>
                    ))}
                </ul>
            )}

            <div className="commandes-paiements__form">
                <input
                    type="text"
                    inputMode="decimal"
                    className="commandes-form__input"
                    placeholder="Montant"
                    value={brouillon.amount}
                    onChange={e => setBrouillon({ ...brouillon, amount: e.target.value })}
                    aria-label="Montant du paiement"
                />
                <select className="commandes-form__input" value={brouillon.method} onChange={e => setBrouillon({ ...brouillon, method: e.target.value })} aria-label="Mode de paiement">
                    {modesPaiement.map(mode => <option key={mode.value} value={mode.value}>{mode.label}</option>)}
                </select>
                <input type="datetime-local" className="commandes-form__input" value={brouillon.paid_at} onChange={e => setBrouillon({ ...brouillon, paid_at: e.target.value })} aria-label="Date du paiement" />
                <input type="text" className="commandes-form__input" placeholder="Note (facultatif)" value={brouillon.note} onChange={e => setBrouillon({ ...brouillon, note: e.target.value })} aria-label="Note" />
                <button type="button" className="commandes-btn commandes-btn--primary" onClick={ajouter} disabled={isSaving}>
                    {isSaving ? 'Ajout…' : 'Ajouter'}
                </button>
            </div>
            {erreur && <p className="commandes-form__error">{erreur}</p>}
        </section>
    );
}

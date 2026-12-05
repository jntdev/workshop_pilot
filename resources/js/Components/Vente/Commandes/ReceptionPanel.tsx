import { useState } from 'react';
import { apiPut } from '@/utils/api';
import ReceptionForm, { receptionPourApi } from './ReceptionForm';
import { formatDateParis, messageErreur } from './format';
import type { CommandeDetail } from './types';

interface Props {
    commande: CommandeDetail;
    onChange: (message: string) => void;
}

/**
 * Réception des vélos : nature et numéros de série, à saisir à l'arrivée (exigés pour « Prête à retirer »).
 * Une fois le bon de livraison émis au retrait, les numéros sont figés et le bon est consultable.
 */
export default function ReceptionPanel({ commande, onChange }: Props) {
    const [lignes, setLignes] = useState(commande.reception.lignes);
    const [isSaving, setIsSaving] = useState(false);
    const [erreur, setErreur] = useState<string | null>(null);
    const bon = commande.bon_livraison;

    const enregistrer = async () => {
        setIsSaving(true);
        setErreur(null);
        try {
            await apiPut(`/api/commandes/${commande.id}/reception`, { reception: receptionPourApi(lignes) });
            onChange('Réception enregistrée.');
        } catch (error) {
            setErreur(messageErreur(error, 'Impossible d\'enregistrer la réception.'));
        } finally {
            setIsSaving(false);
        }
    };

    return (
        <section className="commandes-card">
            <h2 className="commandes-card__title">Réception et numéros de série</h2>

            {bon ? (
                <p>
                    Bon de livraison <strong>{bon.numero}</strong> du {formatDateParis(bon.emis_le, false)} · <a href={bon.url_pdf} target="_blank" rel="noreferrer">Voir le PDF</a>
                </p>
            ) : (
                <p className="commandes-card__meta">
                    À saisir à l'arrivée des vélos : exigé pour passer à « Prête à retirer ». Le bon de livraison, avec ces numéros, est émis au retrait.
                </p>
            )}

            <ReceptionForm lignes={lignes} onChange={setLignes} lectureSeule={bon !== null} />

            {!bon && commande.reception.manquants.length > 0 && (
                <p className="commandes-rentabilite__alerte">À compléter : {commande.reception.manquants.join(' ; ')}.</p>
            )}
            {erreur && <p className="commandes-form__error">{erreur}</p>}
            {!bon && (
                <button type="button" className="commandes-btn commandes-btn--primary" onClick={enregistrer} disabled={isSaving}>
                    {isSaving ? 'Enregistrement…' : 'Enregistrer la réception'}
                </button>
            )}
        </section>
    );
}

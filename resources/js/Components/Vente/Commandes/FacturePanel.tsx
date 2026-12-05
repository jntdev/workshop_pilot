import { useState } from 'react';
import { apiPost } from '@/utils/api';
import FactureClientForm, { factureClientInitiale, factureClientPourApi } from './FactureClientForm';
import { formatDateParis, formatEuros, messageErreur } from './format';
import type { CommandeDetail, StatutOption } from './types';

interface Props {
    commande: CommandeDetail;
    statuts: StatutOption[];
    onChange: (message: string) => void;
}

/**
 * Facture de la commande : lien vers le PDF, alerte « avoir à établir ». Pour une commande déjà vendue sans facture
 * (vendue avant la mise en place des factures), émission manuelle.
 */
export default function FacturePanel({ commande, statuts, onChange }: Props) {
    const [emissionOuverte, setEmissionOuverte] = useState(false);
    const [saisie, setSaisie] = useState(() => factureClientInitiale(commande));
    const [isSaving, setIsSaving] = useState(false);
    const [erreur, setErreur] = useState<string | null>(null);
    const { facture } = commande;
    const estVendue = statuts.find(statut => statut.value === commande.statut)?.est_vendue ?? false;

    const deposer = async () => {
        setIsSaving(true);
        setErreur(null);
        try {
            await apiPost(`/api/commandes/${commande.id}/facture/depot`);
            onChange('Facture déposée dans « Mon compte » du client.');
        } catch (error) {
            setErreur(messageErreur(error, 'Impossible de déposer la facture sur le site.'));
        } finally {
            setIsSaving(false);
        }
    };

    const emettre = async () => {
        setIsSaving(true);
        setErreur(null);
        try {
            await apiPost(`/api/commandes/${commande.id}/facture`, { facture: factureClientPourApi(saisie) });
            setEmissionOuverte(false);
            onChange('Facture émise.');
        } catch (error) {
            setErreur(messageErreur(error, 'Impossible d\'émettre la facture.'));
        } finally {
            setIsSaving(false);
        }
    };

    return (
        <section className="commandes-card">
            <h2 className="commandes-card__title">Facture</h2>

            {facture ? (
                <>
                    <p>
                        <strong>N° {facture.numero}</strong> du {formatDateParis(facture.emise_le, false)} · {formatEuros(facture.total_ttc)}
                        {facture.acquittee && <span className="commandes-tag">acquittée</span>}
                    </p>
                    {facture.client_nom && <p className="commandes-card__meta">Au nom de {facture.client_nom}</p>}
                    <p><a href={facture.url_pdf} target="_blank" rel="noreferrer">Voir le PDF</a></p>
                    {facture.deposee_sur_site_le ? (
                        <p className="commandes-card__meta">Visible par le client dans « Mon compte » depuis le {formatDateParis(facture.deposee_sur_site_le, false)}.</p>
                    ) : (
                        <p className="commandes-rentabilite__alerte">
                            Pas encore visible dans « Mon compte » du client.{' '}
                            <button type="button" className="commandes-btn commandes-btn--secondary" onClick={deposer} disabled={isSaving}>
                                {isSaving ? 'Dépôt…' : 'Déposer maintenant'}
                            </button>
                        </p>
                    )}
                    {erreur && <p className="commandes-form__error">{erreur}</p>}
                    {facture.avoir_a_etablir_le && (
                        <p className="commandes-rentabilite__alerte">
                            La commande n'est plus vendue depuis le {formatDateParis(facture.avoir_a_etablir_le, false)} : un avoir est à établir pour annuler cette facture (à la main pour l'instant).
                        </p>
                    )}
                </>
            ) : estVendue ? (
                <>
                    <p className="commandes-card__meta">Cette commande vendue n'a pas encore de facture.</p>
                    {!emissionOuverte && (
                        <button type="button" className="commandes-btn commandes-btn--secondary" onClick={() => setEmissionOuverte(true)}>
                            Émettre la facture
                        </button>
                    )}
                    {emissionOuverte && (
                        <>
                            <FactureClientForm saisie={saisie} onChange={setSaisie} />
                            {erreur && <p className="commandes-form__error">{erreur}</p>}
                            <div className="commandes-modal__actions">
                                <button type="button" className="commandes-btn commandes-btn--secondary" onClick={() => setEmissionOuverte(false)} disabled={isSaving}>Annuler</button>
                                <button type="button" className="commandes-btn commandes-btn--primary" onClick={emettre} disabled={isSaving}>
                                    {isSaving ? 'Émission…' : 'Émettre la facture'}
                                </button>
                            </div>
                        </>
                    )}
                </>
            ) : (
                <p className="commandes-card__meta">La facture sera émise au passage à « Réglée » et jointe à l'e-mail envoyé au client.</p>
            )}
        </section>
    );
}

import { useState } from 'react';
import { apiPut } from '@/utils/api';
import FactureClientForm, { factureClientInitiale, factureClientPourApi } from './FactureClientForm';
import ReceptionForm, { receptionPourApi } from './ReceptionForm';
import { formatDateParis, formatEuros, formatLangue, messageErreur } from './format';
import type { CommandeDetail, StatutOption } from './types';

interface Props {
    commande: CommandeDetail;
    statut: StatutOption;
    /** Statut actuel de la commande, pour savoir si ce changement fait entrer la commande dans les statuts vendus. */
    statutActuel: StatutOption | undefined;
    onClose: () => void;
    onDone: (message: string, estUnAvertissement: boolean) => void;
}

type ChoixClient = 'actuelle' | 'existante' | 'nouvelle';

interface ReponseChangement {
    message: string;
    email_envoye: boolean | null;
}

/**
 * Fenêtre de changement de statut. Pour « Confirmée » : prix confirmé (écrit sur le site, visible dans « Mon compte »),
 * délai annoncé et fiche Client. Au premier passage à un statut vendu : informations de facturation (la facture est
 * émise à la validation). Annonce l'e-mail envoyé au client et sa langue.
 */
export default function StatutDialog({ commande, statut, statutActuel, onClose, onDone }: Props) {
    const estConfirmation = statut.value === 'confirmee';
    const emetLaFacture = statut.est_vendue && !statutActuel?.est_vendue && commande.facture === null;
    const exigeLaReception = (statut.value === 'prete' || statut.value === 'retiree') && commande.bon_livraison === null;
    const emetLeBonDeLivraison = statut.value === 'retiree' && commande.bon_livraison === null;
    const clientActuel = commande.suivi.client;
    const clientTrouve = commande.rapprochement.client_trouve;

    const [prix, setPrix] = useState(String(commande.montant_du));
    const [delai, setDelai] = useState(commande.suivi.delai_semaines === null ? '' : String(commande.suivi.delai_semaines));
    const [choixClient, setChoixClient] = useState<ChoixClient>(clientActuel ? 'actuelle' : clientTrouve ? 'existante' : 'nouvelle');
    const [identite, setIdentite] = useState(commande.rapprochement.identite_proposee);
    const [factureClient, setFactureClient] = useState(() => factureClientInitiale(commande));
    const [reception, setReception] = useState(commande.reception.lignes);
    const [isSaving, setIsSaving] = useState(false);
    const [erreur, setErreur] = useState<string | null>(null);

    const prixSaisi = Number.parseInt(prix, 10);
    const prixModifie = estConfirmation && !Number.isNaN(prixSaisi) && prixSaisi !== commande.total;

    const valider = async () => {
        const donnees: Record<string, unknown> = { statut: statut.value };

        if (estConfirmation) {
            if (Number.isNaN(prixSaisi) || prixSaisi < 0) {
                setErreur('Indiquez le prix confirmé, en euros entiers.');
                return;
            }
            if (choixClient === 'nouvelle' && (!identite.prenom.trim() || !identite.nom.trim())) {
                setErreur('Indiquez le prénom et le nom de la nouvelle fiche client.');
                return;
            }
            donnees.total_confirme = prixSaisi;
            donnees.delai_semaines = delai === '' ? null : Number.parseInt(delai, 10);
            if (choixClient === 'existante' && clientTrouve) {
                donnees.client_id = clientTrouve.id;
            }
            if (choixClient === 'nouvelle') {
                donnees.client = { prenom: identite.prenom.trim(), nom: identite.nom.trim() };
            }
        }

        if (emetLaFacture) {
            if (!factureClient.nom.trim()) {
                setErreur('Indiquez le nom du client à facturer.');
                return;
            }
            if (factureClient.professionnel && !factureClient.raison_sociale.trim()) {
                setErreur('Indiquez la raison sociale du client professionnel.');
                return;
            }
            if (!factureClient.adresse.trim() && (factureClient.professionnel || !factureClient.adresse_masquee)) {
                setErreur('L\'adresse du client est obligatoire sur la facture, sauf si un particulier s\'y oppose.');
                return;
            }
            donnees.facture = factureClientPourApi(factureClient);
        }

        if (exigeLaReception) {
            donnees.reception = receptionPourApi(reception);
        }

        setIsSaving(true);
        setErreur(null);
        try {
            const reponse = await apiPut<ReponseChangement>(`/api/commandes/${commande.id}/statut`, donnees);
            onDone(reponse.message, reponse.email_envoye === false);
        } catch (error) {
            setErreur(messageErreur(error, 'Impossible de changer le statut.'));
            setIsSaving(false);
        }
    };

    return (
        <div className="commandes-modal">
            <div className="commandes-modal__overlay" onClick={isSaving ? undefined : onClose} />
            <div className="commandes-modal__content" role="dialog" aria-modal="true" aria-labelledby="commandes-modal-titre">
                <h3 id="commandes-modal-titre" className="commandes-modal__title">
                    Passer {commande.numero} à « {statut.label} »
                </h3>

                <div className="commandes-modal__body">
                    {estConfirmation && (
                        <>
                            <div className="commandes-form__row">
                                <label className="commandes-form__field">
                                    <span className="commandes-form__label">Prix confirmé (€ TTC)</span>
                                    <input type="number" min={0} step={1} className="commandes-form__input" value={prix} onChange={e => setPrix(e.target.value)} />
                                    <span className="commandes-form__hint">
                                        Demandé : {formatEuros(commande.total)}
                                        {prixModifie && ' · le client verra le nouveau prix dans « Mon compte »'}
                                    </span>
                                </label>
                                <label className="commandes-form__field">
                                    <span className="commandes-form__label">Délai annoncé</span>
                                    <select className="commandes-form__input" value={delai} onChange={e => setDelai(e.target.value)}>
                                        <option value="">Non précisé</option>
                                        <option value="0">Disponible tout de suite</option>
                                        {Array.from({ length: 16 }, (_, i) => i + 1).map(semaines => (
                                            <option key={semaines} value={semaines}>Environ {semaines} semaine{semaines > 1 ? 's' : ''}</option>
                                        ))}
                                    </select>
                                </label>
                            </div>

                            <fieldset className="commandes-form__fieldset">
                                <legend className="commandes-form__label">Fiche client</legend>
                                {clientActuel && (
                                    <label className="commandes-form__choix">
                                        <input type="radio" checked={choixClient === 'actuelle'} onChange={() => setChoixClient('actuelle')} />
                                        Garder la fiche liée : <strong>{clientActuel.prenom} {clientActuel.nom}</strong>
                                    </label>
                                )}
                                {!clientActuel && clientTrouve && (
                                    <label className="commandes-form__choix">
                                        <input type="radio" checked={choixClient === 'existante'} onChange={() => setChoixClient('existante')} />
                                        Lier à <strong>{clientTrouve.prenom} {clientTrouve.nom}</strong>
                                        <span className="commandes-form__hint"> ({[clientTrouve.email, clientTrouve.telephone].filter(Boolean).join(' · ')})</span>
                                    </label>
                                )}
                                <label className="commandes-form__choix">
                                    <input type="radio" checked={choixClient === 'nouvelle'} onChange={() => setChoixClient('nouvelle')} />
                                    Créer une nouvelle fiche
                                </label>
                                {choixClient === 'nouvelle' && (
                                    <div className="commandes-form__row">
                                        <label className="commandes-form__field">
                                            <span className="commandes-form__label">Prénom</span>
                                            <input className="commandes-form__input" value={identite.prenom} onChange={e => setIdentite({ ...identite, prenom: e.target.value })} />
                                        </label>
                                        <label className="commandes-form__field">
                                            <span className="commandes-form__label">Nom</span>
                                            <input className="commandes-form__input" value={identite.nom} onChange={e => setIdentite({ ...identite, nom: e.target.value })} />
                                        </label>
                                    </div>
                                )}
                            </fieldset>
                        </>
                    )}

                    {emetLaFacture && (
                        <>
                            <FactureClientForm saisie={factureClient} onChange={setFactureClient} />
                            <p className="commandes-modal__info">
                                La facture sera émise à la validation, dans la série de l'atelier. Une fois émise, elle ne se modifie plus.
                            </p>
                        </>
                    )}
                    {exigeLaReception && (
                        <fieldset className="commandes-form__fieldset">
                            <legend className="commandes-form__label">Réception : numéros de série</legend>
                            <ReceptionForm lignes={reception} onChange={setReception} />
                            <p className="commandes-form__hint">Vélo : n° de série du cadre ; VAE : aussi celui de la batterie. Le marquage est facultatif.</p>
                        </fieldset>
                    )}
                    {emetLeBonDeLivraison && (
                        <p className="commandes-modal__info">
                            Le bon de livraison BL-{commande.numero} sera émis avec ces numéros : imprime-le et fais-le signer au client.
                        </p>
                    )}
                    {!statut.est_vendue && commande.facture !== null && (
                        <p className="commandes-modal__info">
                            La facture {commande.facture.numero} est émise : sortir des statuts vendus nécessitera un avoir (à établir à la main pour l'instant).
                        </p>
                    )}

                    {statut.est_vendue && commande.suivi.vendue_le === null && (
                        <p className="commandes-modal__info sensitive-column">
                            La marge de cette commande sera comptée ce mois-ci dans le dashboard (colonne Web).
                            {!commande.rentabilite.couts_complets && ' Des prix d\'achat manquent : elle sera surestimée jusqu\'à leur saisie.'}
                        </p>
                    )}
                    {!statut.est_vendue && commande.suivi.vendue_le !== null && (
                        <p className="commandes-modal__info sensitive-column">
                            La marge comptée le {formatDateParis(commande.suivi.vendue_le, false)} sera retirée du dashboard.
                        </p>
                    )}

                    <p className={`commandes-modal__email ${statut.notifie_le_client ? 'commandes-modal__email--envoi' : ''}`}>
                        {statut.notifie_le_client
                            ? <>Un e-mail sera envoyé à <strong>{commande.email}</strong>, en {formatLangue(commande.locale).toLowerCase()}{statut.value === 'reglee' ? ', avec la facture en pièce jointe' : ''}.</>
                            : 'Aucun e-mail n\'est envoyé au client pour ce statut.'}
                    </p>

                    {erreur && <p className="commandes-form__error">{erreur}</p>}
                </div>

                <div className="commandes-modal__actions">
                    <button type="button" className="commandes-btn commandes-btn--secondary" onClick={onClose} disabled={isSaving}>Annuler</button>
                    <button type="button" className="commandes-btn commandes-btn--primary" onClick={valider} disabled={isSaving}>
                        {isSaving ? 'Enregistrement…' : 'Valider'}
                    </button>
                </div>
            </div>
        </div>
    );
}

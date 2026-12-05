import { useEffect, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import MainLayout from '@/Layouts/MainLayout';
import { apiPut } from '@/utils/api';
import EtatChargement from '@/Components/Vente/Commandes/EtatChargement';
import FacturePanel from '@/Components/Vente/Commandes/FacturePanel';
import PaiementsPanel from '@/Components/Vente/Commandes/PaiementsPanel';
import ReceptionPanel from '@/Components/Vente/Commandes/ReceptionPanel';
import RentabilitePanel from '@/Components/Vente/Commandes/RentabilitePanel';
import StatutBadge from '@/Components/Vente/Commandes/StatutBadge';
import StatutDialog from '@/Components/Vente/Commandes/StatutDialog';
import { useChargement } from '@/Components/Vente/Commandes/useChargement';
import { formatDateParis, formatDelai, formatEuros, formatLangue, messageErreur } from '@/Components/Vente/Commandes/format';
import type { Article, CommandeDetail, NonConfigure, StatutOption } from '@/Components/Vente/Commandes/types';

interface Props {
    commandeId: number;
}

interface FicheCommande {
    configured: true;
    commande: CommandeDetail;
    statuts: StatutOption[];
    modes_paiement: { value: string; label: string }[];
}

function ArticleCommande({ article }: { article: Article }) {
    const resume = article.resume.length > 0 ? article.resume : article.details;
    const aDetailComplet = article.details.length > article.resume.length + article.options.length;

    return (
        <li className="commandes-article">
            {article.image_url
                ? <img src={article.image_url} alt="" className="commandes-article__image" loading="lazy" />
                : <div className="commandes-article__image commandes-article__image--vide" />}
            <div className="commandes-article__corps">
                <p className="commandes-article__nom">
                    {article.quantite > 1 && `${article.quantite} × `}{article.velo}
                    {article.est_configurable_adris && (
                        <span className="commandes-tag commandes-tag--alerte" title="Prix calculé par la page du site : à vérifier en ouvrant la configuration">
                            Prix à vérifier
                        </span>
                    )}
                </p>
                <p className="commandes-article__resume">{resume.join(' · ')}</p>
                {article.options.length > 0 && (
                    <>
                        <p className="commandes-article__options-titre">Options choisies</p>
                        <ul className="commandes-article__options">
                            {article.options.map(option => <li key={option}>{option}</li>)}
                        </ul>
                    </>
                )}
                {aDetailComplet && (
                    <details className="commandes-article__details">
                        <summary>Configuration complète ({article.details.length} éléments)</summary>
                        <ul>
                            {article.details.map(ligne => <li key={ligne}>{ligne}</li>)}
                        </ul>
                    </details>
                )}
                <p className="commandes-article__pied">
                    <a href={article.lien} target="_blank" rel="noreferrer">Ouvrir la configuration ({article.immat})</a>
                    <span>{formatEuros(article.prix)} l'unité · <strong>{formatEuros(article.sous_total)}</strong></span>
                </p>
            </div>
        </li>
    );
}

export default function Show({ commandeId }: Props) {
    const { donnees, isLoading, erreur, recharger } = useChargement<FicheCommande | NonConfigure>(`/api/commandes/${commandeId}`);
    const fiche = donnees?.configured ? donnees : null;
    const commande = fiche?.commande ?? null;

    const [statutChoisi, setStatutChoisi] = useState<StatutOption | null>(null);
    const [retour, setRetour] = useState<{ message: string; estUnAvertissement: boolean } | null>(null);
    const [note, setNote] = useState('');
    const [delai, setDelai] = useState('');
    const [suiviEnCours, setSuiviEnCours] = useState(false);

    useEffect(() => {
        if (commande) {
            setNote(commande.suivi.note_interne ?? '');
            setDelai(commande.suivi.delai_semaines === null ? '' : String(commande.suivi.delai_semaines));
        }
    }, [commande]);

    const ouvrirStatut = (valeur: string) => {
        const option = fiche?.statuts.find(statut => statut.value === valeur);
        if (option) {
            setRetour(null);
            setStatutChoisi(option);
        }
    };

    const enregistrerSuivi = async (donneesSuivi: Record<string, unknown>) => {
        if (!commande) return;
        setSuiviEnCours(true);
        try {
            await apiPut(`/api/commandes/${commande.id}/suivi`, donneesSuivi);
            setRetour({ message: 'Suivi enregistré.', estUnAvertissement: false });
            recharger();
        } catch (error) {
            setRetour({ message: messageErreur(error, 'Impossible d\'enregistrer le suivi.'), estUnAvertissement: true });
        } finally {
            setSuiviEnCours(false);
        }
    };

    const noteModifiee = commande !== null && note !== (commande.suivi.note_interne ?? '');
    const delaiModifie = commande !== null && delai !== (commande.suivi.delai_semaines === null ? '' : String(commande.suivi.delai_semaines));

    return (
        <MainLayout>
            <Head title={commande?.numero ?? 'Commande web'} />

            <div className="commandes-page">
                <Link href="/vente/commandes" className="commandes-page__retour">← Commandes web</Link>

                <EtatChargement isLoading={isLoading && !fiche} erreur={erreur} nonConfigure={donnees?.configured === false} onReessayer={recharger} />

                {fiche && commande && (
                    <>
                        <div className="commandes-fiche__header">
                            <h1 className="commandes-page__title">{commande.numero ?? `Commande #${commande.id}`}</h1>
                            <StatutBadge statut={commande.statut} label={commande.statut_label} />
                            <span className="commandes-fiche__date">Reçue le {formatDateParis(commande.created_at)}</span>
                        </div>

                        {commande.email_vente_non_parti && (
                            <div className="commandes-alerte">
                                L'e-mail à la vente n'est pas parti pour cette demande : personne n'a été prévenu à sa réception.
                            </div>
                        )}
                        {retour && (
                            <div className={`commandes-retour ${retour.estUnAvertissement ? 'commandes-retour--avertissement' : ''}`}>{retour.message}</div>
                        )}

                        <div className="commandes-fiche">
                            <div className="commandes-fiche__principal">
                                <section className="commandes-card">
                                    <h2 className="commandes-card__title">Articles demandés</h2>
                                    <ul className="commandes-articles">
                                        {commande.articles.map(article => <ArticleCommande key={article.id} article={article} />)}
                                    </ul>
                                    <p className="commandes-articles__total">
                                        Total demandé : <strong>{formatEuros(commande.total)}</strong>
                                        {commande.total_confirme !== null && (
                                            <> · Prix confirmé : <strong>{formatEuros(commande.total_confirme)}</strong></>
                                        )}
                                    </p>
                                </section>

                                <ReceptionPanel
                                    key={JSON.stringify(commande.reception.lignes) + (commande.bon_livraison?.numero ?? '')}
                                    commande={commande}
                                    onChange={message => {
                                        setRetour({ message, estUnAvertissement: false });
                                        recharger();
                                    }}
                                />

                                <RentabilitePanel
                                    key={JSON.stringify(commande.rentabilite.lignes)}
                                    commande={commande}
                                    onChange={() => {
                                        setRetour({ message: 'Coûts enregistrés.', estUnAvertissement: false });
                                        recharger();
                                    }}
                                />

                                {commande.message && (
                                    <section className="commandes-card">
                                        <h2 className="commandes-card__title">Message du client</h2>
                                        <p className="commandes-fiche__message">{commande.message}</p>
                                    </section>
                                )}

                                <section className="commandes-card">
                                    <h2 className="commandes-card__title">Historique</h2>
                                    {commande.historique.length === 0 ? (
                                        <p className="commandes-card__vide">Aucun changement de statut depuis la réception.</p>
                                    ) : (
                                        <ul className="commandes-historique">
                                            {commande.historique.map(changement => (
                                                <li key={changement.id}>
                                                    <span className="commandes-historique__date">{formatDateParis(changement.created_at)}</span>
                                                    {changement.ancien_statut_label} → <strong>{changement.nouveau_statut_label}</strong>
                                                    {changement.par && <> par {changement.par}</>}
                                                    {changement.email_client_attendu && (
                                                        changement.email_client_envoye_le
                                                            ? <span className="commandes-historique__email">e-mail envoyé</span>
                                                            : <span className="commandes-historique__email commandes-historique__email--echec">e-mail non parti</span>
                                                    )}
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </section>
                            </div>

                            <aside className="commandes-fiche__cote">
                                <section className="commandes-card">
                                    <h2 className="commandes-card__title">Client</h2>
                                    <p className="commandes-fiche__client">{commande.nom}</p>
                                    <p><a href={`mailto:${commande.email}`}>{commande.email}</a></p>
                                    <p><a href={`tel:${commande.telephone}`}>{commande.telephone}</a></p>
                                    <p className="commandes-card__meta">Langue : {formatLangue(commande.locale)}</p>
                                    <p className="commandes-card__meta">
                                        {commande.compte_client
                                            ? `Compte client sur le site${commande.compte_client.confirme ? '' : ' (non confirmé)'}`
                                            : 'Pas de compte sur le site'}
                                    </p>
                                    <p className="commandes-card__meta">
                                        Fiche backoffice : {commande.suivi.client
                                            ? <strong>{commande.suivi.client.prenom} {commande.suivi.client.nom}</strong>
                                            : 'rattachée à la confirmation'}
                                    </p>
                                </section>

                                <section className="commandes-card">
                                    <h2 className="commandes-card__title">Suivi</h2>
                                    <label className="commandes-form__field">
                                        <span className="commandes-form__label">Statut</span>
                                        <select className="commandes-form__input" value={commande.statut} onChange={e => ouvrirStatut(e.target.value)}>
                                            {fiche.statuts.map(option => (
                                                <option key={option.value} value={option.value}>
                                                    {option.label}{option.notifie_le_client ? ' ✉' : ''}
                                                </option>
                                            ))}
                                        </select>
                                        <span className="commandes-form__hint">✉ : un e-mail part au client</span>
                                    </label>

                                    <label className="commandes-form__field">
                                        <span className="commandes-form__label">Délai annoncé</span>
                                        <select className="commandes-form__input" value={delai} onChange={e => setDelai(e.target.value)}>
                                            <option value="">Non précisé</option>
                                            <option value="0">{formatDelai(0)}</option>
                                            {Array.from({ length: 16 }, (_, i) => i + 1).map(semaines => (
                                                <option key={semaines} value={semaines}>{formatDelai(semaines)}</option>
                                            ))}
                                        </select>
                                    </label>
                                    {delaiModifie && (
                                        <button
                                            type="button"
                                            className="commandes-btn commandes-btn--secondary"
                                            disabled={suiviEnCours}
                                            onClick={() => enregistrerSuivi({ delai_semaines: delai === '' ? null : Number.parseInt(delai, 10) })}
                                        >
                                            Enregistrer le délai
                                        </button>
                                    )}

                                    <label className="commandes-form__field">
                                        <span className="commandes-form__label">Note interne</span>
                                        <textarea className="commandes-form__input commandes-form__textarea" rows={4} value={note} onChange={e => setNote(e.target.value)} placeholder="Jamais montrée au client" />
                                    </label>
                                    {noteModifiee && (
                                        <button type="button" className="commandes-btn commandes-btn--secondary" disabled={suiviEnCours} onClick={() => enregistrerSuivi({ note_interne: note || null })}>
                                            Enregistrer la note
                                        </button>
                                    )}
                                </section>

                                <FacturePanel
                                    key={commande.facture?.numero ?? 'sans-facture'}
                                    commande={commande}
                                    statuts={fiche.statuts}
                                    onChange={message => {
                                        setRetour({ message, estUnAvertissement: false });
                                        recharger();
                                    }}
                                />

                                <PaiementsPanel
                                    key={`${commande.id}-${commande.paiements.length}`}
                                    commande={commande}
                                    modesPaiement={fiche.modes_paiement}
                                    onChange={recharger}
                                    onPasserAReglee={() => ouvrirStatut('reglee')}
                                />

                                {commande.autres_commandes.length > 0 && (
                                    <section className="commandes-card">
                                        <h2 className="commandes-card__title">Autres demandes du client</h2>
                                        <ul className="commandes-autres">
                                            {commande.autres_commandes.map(autre => (
                                                <li key={autre.id}>
                                                    <Link href={`/vente/commandes/${autre.id}`}>{autre.numero ?? `#${autre.id}`}</Link>
                                                    <span>{formatDateParis(autre.created_at, false)}</span>
                                                    <span>{autre.statut_label}</span>
                                                    <span>{formatEuros(autre.montant_du)}</span>
                                                </li>
                                            ))}
                                        </ul>
                                    </section>
                                )}
                            </aside>
                        </div>

                        {statutChoisi && (
                            <StatutDialog
                                commande={commande}
                                statut={statutChoisi}
                                statutActuel={fiche.statuts.find(option => option.value === commande.statut)}
                                onClose={() => setStatutChoisi(null)}
                                onDone={(message, estUnAvertissement) => {
                                    setStatutChoisi(null);
                                    setRetour({ message, estUnAvertissement });
                                    recharger();
                                }}
                            />
                        )}
                    </>
                )}
            </div>
        </MainLayout>
    );
}

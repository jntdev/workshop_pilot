import { useEffect, useState } from 'react';
import { Link } from '@inertiajs/react';
import EtatChargement from './EtatChargement';
import StatutBadge from './StatutBadge';
import { useChargement } from './useChargement';
import { formatDateParis, formatEuros } from './format';
import type { CommandeResume, CommandeStatut, NonConfigure, Pagination, StatutOption } from './types';

interface ListeCommandes {
    configured: true;
    commandes: CommandeResume[];
    pagination: Pagination;
    compteurs: Record<CommandeStatut | 'toutes', number>;
    email_vente_non_parti: number;
    statuts: StatutOption[];
}

const DELAI_RECHERCHE_MS = 300;

function resumeArticles(commande: CommandeResume): string {
    const [premier, ...autres] = commande.articles;
    if (!premier) {
        return '—';
    }
    const libelle = `${premier.quantite > 1 ? `${premier.quantite} × ` : ''}${premier.velo}`;
    return autres.length > 0 ? `${libelle} + ${autres.length} autre${autres.length > 1 ? 's' : ''}` : libelle;
}

export default function CommandesList() {
    const [statut, setStatut] = useState<CommandeStatut | null>(null);
    const [saisie, setSaisie] = useState('');
    const [recherche, setRecherche] = useState('');
    const [page, setPage] = useState(1);

    useEffect(() => {
        const timeout = setTimeout(() => {
            setRecherche(saisie.trim());
            setPage(1);
        }, DELAI_RECHERCHE_MS);
        return () => clearTimeout(timeout);
    }, [saisie]);

    const params = new URLSearchParams({ page: String(page) });
    if (statut) params.set('statut', statut);
    if (recherche) params.set('q', recherche);

    const { donnees, isLoading, erreur, recharger } = useChargement<ListeCommandes | NonConfigure>(`/api/commandes?${params}`);
    const liste = donnees?.configured ? donnees : null;

    const choisirStatut = (valeur: CommandeStatut | null) => {
        setStatut(valeur);
        setPage(1);
    };

    return (
        <div className="commandes-list">
            {liste && liste.email_vente_non_parti > 0 && (
                <div className="commandes-alerte">
                    <strong>{liste.email_vente_non_parti} demande{liste.email_vente_non_parti > 1 ? 's' : ''}</strong> sans e-mail à la vente :
                    personne n'a été prévenu. Repérez-les avec le symbole ⚠ ci-dessous.
                </div>
            )}

            <div className="commandes-list__toolbar">
                <div className="commandes-filtres" role="group" aria-label="Filtrer par statut">
                    <button
                        type="button"
                        className={`commandes-filtre ${statut === null ? 'commandes-filtre--active' : ''}`}
                        onClick={() => choisirStatut(null)}
                    >
                        Toutes
                        {liste && <span className="commandes-filtre__count">{liste.compteurs.toutes}</span>}
                    </button>
                    {liste?.statuts.map(option => (
                        <button
                            key={option.value}
                            type="button"
                            className={`commandes-filtre ${statut === option.value ? 'commandes-filtre--active' : ''}`}
                            onClick={() => choisirStatut(option.value)}
                        >
                            {option.label}
                            <span className="commandes-filtre__count">{liste.compteurs[option.value]}</span>
                        </button>
                    ))}
                </div>
                <input
                    type="search"
                    className="commandes-list__recherche"
                    placeholder="N°, nom, e-mail, téléphone…"
                    value={saisie}
                    onChange={e => setSaisie(e.target.value)}
                    aria-label="Rechercher une commande"
                />
            </div>

            <EtatChargement isLoading={isLoading && !liste} erreur={erreur} nonConfigure={donnees?.configured === false} onReessayer={recharger} />

            {liste && liste.commandes.length === 0 && (
                <div className="commandes-etat">Aucune commande{statut || recherche ? ' pour ces critères' : ' pour le moment'}.</div>
            )}

            {liste && liste.commandes.length > 0 && (
                <>
                    <table className={`commandes-table ${isLoading ? 'commandes-table--loading' : ''}`}>
                        <thead>
                            <tr>
                                <th>N°</th>
                                <th>Reçue le</th>
                                <th>Client</th>
                                <th>Articles</th>
                                <th className="commandes-table__montant">Montant</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            {liste.commandes.map(commande => (
                                <tr key={commande.id} className="commandes-table__row">
                                    <td>
                                        <Link href={`/vente/commandes/${commande.id}`} className="commandes-table__numero">
                                            {commande.numero ?? `#${commande.id}`}
                                        </Link>
                                        {commande.email_vente_non_parti && (
                                            <span className="commandes-table__alerte" title="L'e-mail à la vente n'est pas parti">⚠</span>
                                        )}
                                    </td>
                                    <td>{formatDateParis(commande.created_at)}</td>
                                    <td>
                                        <span className="commandes-table__nom">{commande.nom}</span>
                                        <span className="commandes-table__contact">
                                            {commande.email} · {commande.telephone}
                                            {commande.a_un_compte && <span className="commandes-tag">compte</span>}
                                            {commande.locale !== 'fr' && <span className="commandes-tag">{commande.locale.toUpperCase()}</span>}
                                        </span>
                                    </td>
                                    <td>{resumeArticles(commande)}</td>
                                    <td className="commandes-table__montant">
                                        {formatEuros(commande.montant_du)}
                                        {commande.total_confirme !== null && commande.total_confirme !== commande.total && (
                                            <span className="commandes-table__demande">demandé {formatEuros(commande.total)}</span>
                                        )}
                                    </td>
                                    <td><StatutBadge statut={commande.statut} label={commande.statut_label} /></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>

                    {liste.pagination.last_page > 1 && (
                        <div className="commandes-pagination">
                            <button type="button" className="commandes-btn commandes-btn--secondary" disabled={page <= 1} onClick={() => setPage(p => p - 1)}>
                                Précédentes
                            </button>
                            <span>Page {liste.pagination.current_page} / {liste.pagination.last_page}</span>
                            <button type="button" className="commandes-btn commandes-btn--secondary" disabled={page >= liste.pagination.last_page} onClick={() => setPage(p => p + 1)}>
                                Suivantes
                            </button>
                        </div>
                    )}
                </>
            )}
        </div>
    );
}

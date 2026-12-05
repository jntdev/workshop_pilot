import EtatChargement from './EtatChargement';
import { useChargement } from './useChargement';
import { formatDateParis, formatEuros } from './format';
import type { NonConfigure, PanierEnCours } from './types';

interface ListePaniers {
    configured: true;
    paniers: PanierEnCours[];
}

export default function PaniersList() {
    const { donnees, isLoading, erreur, recharger } = useChargement<ListePaniers | NonConfigure>('/api/commandes/paniers');
    const liste = donnees?.configured ? donnees : null;

    return (
        <div className="commandes-paniers">
            <p className="commandes-paniers__aide">
                Paniers remplis sur le site mais pas encore envoyés. Seuls les clients connectés à leur compte sont identifiables.
                Le site efface les paniers anonymes inactifs depuis 45 jours. La dernière activité n'est mise à jour qu'à l'ajout d'un article.
            </p>

            <EtatChargement isLoading={isLoading && !liste} erreur={erreur} nonConfigure={donnees?.configured === false} onReessayer={recharger} />

            {liste && liste.paniers.length === 0 && <div className="commandes-etat">Aucun panier en cours.</div>}

            {liste?.paniers.map(panier => (
                <article key={panier.id} className="commandes-panier">
                    <div className="commandes-panier__entete">
                        {panier.compte_client ? (
                            <span className="commandes-panier__client">
                                {panier.compte_client.name} · <a href={`mailto:${panier.compte_client.email}`}>{panier.compte_client.email}</a>
                                {panier.compte_client.telephone && <> · <a href={`tel:${panier.compte_client.telephone}`}>{panier.compte_client.telephone}</a></>}
                            </span>
                        ) : (
                            <span className="commandes-panier__anonyme">Visiteur anonyme</span>
                        )}
                        <span className="commandes-panier__date">Dernière activité : {formatDateParis(panier.updated_at)}</span>
                        <span className="commandes-panier__total">{formatEuros(panier.total)}</span>
                    </div>
                    <ul className="commandes-panier__articles">
                        {panier.articles.map(article => (
                            <li key={article.id}>
                                <a href={article.lien} target="_blank" rel="noreferrer">
                                    {article.quantite > 1 ? `${article.quantite} × ` : ''}{article.velo}
                                </a>
                                {article.resume.length > 0 && <span className="commandes-panier__resume"> · {article.resume.join(' · ')}</span>}
                                <span className="commandes-panier__prix"> · {formatEuros(article.sous_total)}</span>
                            </li>
                        ))}
                    </ul>
                </article>
            ))}
        </div>
    );
}

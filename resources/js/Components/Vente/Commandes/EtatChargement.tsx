interface Props {
    isLoading: boolean;
    erreur: string | null;
    nonConfigure: boolean;
    onReessayer: () => void;
}

/**
 * États communs des écrans qui lisent la base du site public : chargement, base non configurée, erreur.
 * Ne rend rien quand les données sont là.
 */
export default function EtatChargement({ isLoading, erreur, nonConfigure, onReessayer }: Props) {
    if (erreur) {
        return (
            <div className="commandes-etat commandes-etat--erreur">
                <p>{erreur}</p>
                <button type="button" className="commandes-btn commandes-btn--secondary" onClick={onReessayer}>Réessayer</button>
            </div>
        );
    }

    if (nonConfigure) {
        return (
            <div className="commandes-etat">
                <p>La base du site public n'est pas configurée sur cet environnement.</p>
                <p className="commandes-etat__aide">Renseignez les variables <code>DB_TRACKING_*</code> du fichier <code>.env</code>.</p>
            </div>
        );
    }

    if (isLoading) {
        return <div className="commandes-etat">Chargement…</div>;
    }

    return null;
}

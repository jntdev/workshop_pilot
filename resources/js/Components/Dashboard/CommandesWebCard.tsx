import { Link } from '@inertiajs/react';
import { useCommandesCompteurs } from '@/Components/Vente/Commandes/useCommandesCompteurs';

/**
 * Encart « Commandes web » du dashboard : demandes à traiter, questions des fiches et alerte si un e-mail à la vente
 * n'est pas parti. N'apparaît pas si la base du site public n'est pas configurée.
 */
export default function CommandesWebCard() {
    const compteurs = useCommandesCompteurs();

    if (!compteurs?.configured) {
        return null;
    }

    const alerte = compteurs.email_vente_non_parti > 0;

    return (
        <Link href="/vente/commandes" className={`commandes-web-card ${alerte ? 'commandes-web-card--alerte' : ''}`}>
            <span className="commandes-web-card__title">Commandes web</span>
            <span className="commandes-web-card__item">
                <strong>{compteurs.nouvelles}</strong> nouvelle{compteurs.nouvelles > 1 ? 's' : ''} demande{compteurs.nouvelles > 1 ? 's' : ''}
            </span>
            <span className="commandes-web-card__item">
                <strong>{compteurs.questions_non_traitees}</strong> question{compteurs.questions_non_traitees > 1 ? 's' : ''} à traiter
            </span>
            {alerte && (
                <span className="commandes-web-card__item commandes-web-card__item--alerte">
                    ⚠ <strong>{compteurs.email_vente_non_parti}</strong> sans e-mail à la vente
                </span>
            )}
        </Link>
    );
}

import { Link } from '@inertiajs/react';
import { useCommandesCompteurs } from './useCommandesCompteurs';

export default function CommandesNavLink() {
    const compteurs = useCommandesCompteurs();
    const aTraiter = compteurs?.configured ? compteurs.nouvelles + compteurs.questions_non_traitees : 0;
    const alerte = compteurs?.configured === true && compteurs.email_vente_non_parti > 0;

    return (
        <Link
            href="/vente/commandes"
            className="layout-nav__link layout-nav__link--with-badge"
            aria-label={`Commandes web - ${aTraiter} à traiter`}
        >
            Commandes web
            {(aTraiter > 0 || alerte) && (
                <span className={`layout-nav__badge ${alerte ? '' : 'layout-nav__badge--info'}`}>{aTraiter > 0 ? aTraiter : '!'}</span>
            )}
        </Link>
    );
}

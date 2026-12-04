import { useMemo, type ReactNode } from 'react';
import { MENSUEL, BILAN, REGLAGES_DEPART, progression, projection, resume, nomMois } from './Pilotage/historique';

/**
 * Sous-onglet « Documentation » du Pilotage : la synthèse écrite en décembre 2026 pour la commission paritaire régionale
 * de France Travail, qui découvre la comptabilité de la société. Peu de détails, des phrases simples (consigne du gérant).
 * Les chiffres sont calculés depuis les mêmes données que le sous-onglet « Projection », avec les réglages de départ.
 */

const nf = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });
const nf1 = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
const eur = (v: number | null | undefined) => (v === null || v === undefined ? '—' : `${nf.format(Math.round(v))} €`);
const eurS = (v: number | null | undefined) => (v === null || v === undefined ? '—' : `${v > 0 ? '+' : ''}${nf.format(Math.round(v))} €`);

const DOC_PARTAGEABLE = 'https://claude.ai/artifact/U31ZDVvVeZGk7QtvmQXC8K';

function Section({ titre, children }: { titre: string; children: ReactNode }) {
    return (
        <section className="histo__section histo-doc__section">
            <h3 className="histo__h3">{titre}</h3>
            {children}
        </section>
    );
}

export default function DocumentationPanel() {
    const prog = useMemo(progression, []);
    const res = useMemo(() => resume(projection(REGLAGES_DEPART)), []);
    const P = (nom: string) => prog.find(p => p.indicateur === nom)!;
    const ventes = P('Ventes'), net = P('Résultat net');

    const cumul = (m: string) => MENSUEL.find(r => r.mois === m)?.resultat_cumule ?? null;
    const variation = (avant: string, apres: string) => {
        const a = cumul(avant), b = cumul(apres);
        return a === null || b === null ? null : b - a;
    };
    const nov2025 = variation('2025-10', '2025-11'), nov2026 = variation('2026-10', '2026-11');

    const bilan = (nom: string) => BILAN.find(l => l.ligne.startsWith(nom));
    const capitaux = bilan('Capitaux propres'), emprunts = bilan('Emprunts'), comptesCourants = bilan('Comptes courants');

    return (
        <div className="histo histo-doc">
            <div className="histo__intro">
                <div>
                    <h2 className="histo__title">La comptabilité de la société, en bref</h2>
                    <p className="histo__note">
                        Synthèse écrite en décembre 2026 pour la commission paritaire régionale de France Travail.
                        La version à partager est <a href={DOC_PARTAGEABLE} target="_blank" rel="noreferrer">ce document</a>.
                        Les courbes sont dans le sous-onglet « Projection ».
                    </p>
                </div>
            </div>

            <Section titre="En bref">
                <p className="histo__lead">
                    Les Vélos d'Armor est une SAS créée le 24 janvier 2024 à Paimpol : location de vélos, atelier de réparation et vente.
                    Le premier exercice, celui du lancement, a fini en perte ({eur(net.ex1)}). Le deuxième a dégagé un bénéfice de {eur(net.ex2)}.
                    L'exercice en cours progresse encore : {ventes.evol3MemesMois !== null && ventes.evol3MemesMois !== undefined ? `+${nf1.format(ventes.evol3MemesMois)} %` : '—'} de
                    ventes de mai à novembre 2026 par rapport à 2025.
                </p>
                <p className="histo__lead">
                    Jonathan Marois, président, n'a jamais perçu de rémunération ni de dividende de la société. Depuis octobre 2026, la société a
                    commencé à lui rendre l'argent qu'il lui avait avancé (son compte courant d'associé) : 3 100 € rendus au 3 décembre 2026,
                    il en reste 10 657 €.
                </p>
                <p className="histo__lead">
                    La société emploie un mécanicien depuis son ouverture. Passé à mi-temps après la première saison, il est revenu à temps plein en juin 2025.
                </p>
            </Section>

            <Section titre="La société">
                <ul className="histo-doc__liste">
                    <li>SAS au capital de 1 000 €, créée le 24 janvier 2024 à Paimpol. L'exercice va du 1er mai au 30 avril.</li>
                    <li>Associés : Jonathan Marois, président, avec 80 % des parts, et Julien Mercier.</li>
                    <li>Activité : location de vélos, atelier de réparation, vente de vélos et d'accessoires.</li>
                    <li>Un salarié, mécanicien, depuis l'ouverture.</li>
                </ul>
            </Section>

            <Section titre="Les trois exercices">
                <p className="histo__lead">Le déficit du lancement est devenu un bénéfice dès le deuxième exercice, et l'exercice en cours fait mieux encore.</p>
                <div className="histo__table-wrap">
                    <table className="histo-table">
                        <thead>
                            <tr><th /><th>1er exercice, 15 mois (lancement)</th><th>2e exercice, au 30/04/2026</th><th>Exercice en cours, 7 mois au 30/11/2026</th></tr>
                        </thead>
                        <tbody>
                            <tr><th scope="row">Ventes hors taxes</th><td>{eur(ventes.ex1)}</td><td>{eur(ventes.ex2)}</td><td>{eur(ventes.ex3)}</td></tr>
                            <tr><th scope="row">Résultat net</th><td>{eurS(net.ex1)}</td><td>{eurS(net.ex2)}</td><td>{eurS(net.ex3)} (provisoire)</td></tr>
                        </tbody>
                    </table>
                </div>
                <p className="histo__note">
                    Le résultat de l'exercice en cours est provisoire. Il baisse chaque hiver : au 2e exercice, il était de {eur(net.ex2ADate)} fin novembre
                    et a fini à {eur(net.ex2)}. Cette année, la tendance semble s'inverser : en novembre 2026, le résultat a progressé
                    de {eur(nov2026)}, alors qu'il avait baissé de {eur(nov2025 === null ? null : -nov2025)} en novembre 2025.
                </p>
            </Section>

            <Section titre="Une activité moins dépendante de la saison">
                <p className="histo__lead">
                    La stratégie est de moins dépendre de la saison et du tourisme, et de travailler davantage pour les habitants. Au départ, le magasin
                    vivait presque uniquement de la location aux touristes, en juillet et août. Il repose maintenant sur trois activités de poids comparable :
                    la location, l'atelier de réparation et la vente.
                </p>
                <ul className="histo-doc__liste">
                    <li><b>L'atelier</b> tourne depuis octobre 2025 et progresse sans cesse, porté par la communication auprès des habitants.</li>
                    <li><b>La vente</b> a fait l'objet d'une communication préparée pour novembre 2026 : novembre a dépassé mai, en pleine saison.</li>
                </ul>
                <p className="histo__lead">
                    Le magasin travaille désormais toute l'année, et Jonathan Marois s'attend à ce que le résultat continue de progresser.
                    La projection, elle, ne compte aucune hausse des ventes.
                </p>
            </Section>

            <Section titre="Bilan et financement">
                <p className="histo__lead">
                    Les capitaux propres restent négatifs, car la perte du lancement n'est pas encore compensée. Ils se redressent :
                    {' '}{eur(capitaux?.au_2025_04_30)} au 30/04/2025, {eur(capitaux?.au_2026_04_30)} au 30/04/2026.
                </p>
                <p className="histo__lead">
                    La société a emprunté 41 500 € au départ. Elle rembourse 827 € par mois jusqu'au début de 2029, et il lui reste environ
                    {' '}{eur(emprunts?.au_2026_11_30)} à rembourser. Les associés lui ont aussi avancé de l'argent : {eur(comptesCourants?.au_2026_04_30)} au
                    30/04/2026, dont 13 757 € par Jonathan Marois.
                </p>
            </Section>

            <Section titre="La rémunération du président">
                <p className="histo__lead">Jonathan Marois n'a jamais reçu de salaire ni de dividende de la société.</p>
                <p className="histo__lead">
                    Depuis octobre 2026, la société lui rend l'argent qu'il lui avait avancé (son compte courant d'associé) : 3 100 € rendus au
                    3 décembre 2026, il reste 10 657 €. Ce sont des remboursements, pas une rémunération : ils réduisent la dette de la société envers lui.
                </p>
                <p className="histo__lead">
                    Le projet : finir ce remboursement vers {res.compteCourantSolde}, passer de SAS en SARL en {nomMois(REGLAGES_DEPART.sarlMois)}, puis se verser un salaire à partir
                    de {res.premierSalaire}, de l'ordre de {eur(REGLAGES_DEPART.salaire)} net par mois.
                </p>
            </Section>

            <Section titre="Le salarié">
                <p className="histo__lead">
                    Nicolas Asselborn, mécanicien, a été embauché à temps plein dès l'ouverture. Après une première saison difficile, la société a dû lui
                    proposer de passer à mi-temps, et l'a aidé à trouver un autre emploi pour compléter ses revenus. Il est repassé à temps plein en juin 2025.
                </p>
                <p className="histo__lead">
                    Il est payé 1 823 € brut par mois. Une prime de fin d'année est prévue en décembre 2026
                    {REGLAGES_DEPART.prime > 0 ? ` : la projection compte ${eur(REGLAGES_DEPART.prime)} pour la société` : ', sans montant fixé'}.
                </p>
            </Section>

            <Section titre="Projection de trésorerie, décembre 2026 à décembre 2027">
                <p className="histo__lead">
                    D'après la projection, le compte ne descendrait pas sous {eur(res.bas.solde)} ({res.bas.nom}) et finirait 2027 à {eur(res.fin)}.
                </p>
                <p className="histo__lead">
                    C'est un repère, pas un compte. Chaque mois reprend les entrées et sorties réelles du même mois de l'année précédente, sans hausse
                    des ventes. On en retire les investissements qui ne seront pas à refaire : les vélos Adris achetés en octobre 2026 et environ
                    2 900 € de travaux (électricité, plomberie, artisan). On y ajoute les décisions déjà prises :
                </p>
                <ul className="histo-doc__liste">
                    <li>le renouvellement de la flotte de location : 25 vélos électriques achetés (22 200 €), revendus après la saison 2027 ;</li>
                    <li>quelques achats de vélos et d'accessoires pour la boutique ;</li>
                    <li>le remboursement du compte courant, le passage en SARL et le salaire du président décrits plus haut.</li>
                </ul>
            </Section>

            <Section titre="Sources et pièces disponibles">
                <p className="histo__note">
                    Les chiffres viennent des comptes annuels (Cerfrance pour le 1er exercice, le logiciel Indy ensuite), de la comptabilité provisoire
                    au 30/11/2026 et des relevés du Crédit Mutuel de Bretagne. Ces pièces peuvent être transmises sur demande.
                </p>
            </Section>
        </div>
    );
}

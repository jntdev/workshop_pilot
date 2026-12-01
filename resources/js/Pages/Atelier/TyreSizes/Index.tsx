import { useMemo, useState } from 'react';
import { flushSync } from 'react-dom';
import { Head, Link } from '@inertiajs/react';
import MainLayout from '@/Layouts/MainLayout';
import {
    TYRE_GROUPS,
    VALVES,
    WIDTH_CONVERSIONS,
    filterTyreGroups,
} from '@/Components/Atelier/TyreSizes/tyreSizes';

function SizeLabels({ labels }: { labels: string[] }) {
    if (labels.length === 0) {
        return <span className="tyre-sizes__none">–</span>;
    }

    return (
        <>
            {labels.map((label) => (
                <span key={label} className="tyre-sizes__label">{label}</span>
            ))}
        </>
    );
}

export default function TyreSizesIndex() {
    const [query, setQuery] = useState('');
    const groups = useMemo(() => filterTyreGroups(TYRE_GROUPS, query), [query]);

    // On imprime toujours le tableau complet, même si une recherche est en cours.
    const handlePrint = () => {
        flushSync(() => setQuery(''));
        window.print();
    };

    return (
        <MainLayout>
            <Head title="Tailles de pneus" />

            <div className="page-header">
                <div className="breadcrumb">
                    <Link href="/atelier">Atelier</Link>
                    <span>&gt;</span>
                    <span>Tailles pneus</span>
                </div>
                <h1>Tailles de pneus et chambres à air</h1>
            </div>

            <div className="tyre-sizes">
                <div className="tyre-sizes__toolbar">
                    <input
                        type="search"
                        className="tyre-sizes__search"
                        placeholder="Chercher : 622, 700x35, 28x1.75, 650B, 26x2.10…"
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        aria-label="Chercher une taille"
                        autoFocus
                    />
                    <button type="button" className="tyre-sizes__print" onClick={handlePrint}>
                        Imprimer
                    </button>
                </div>

                <p className="tyre-sizes__intro">
                    <strong>47-622</strong> : 47 mm de large, 622 mm de diamètre au talon (là où le pneu
                    s'accroche dans la jante). Ce nombre ETRTO, écrit sur le flanc, est le seul marquage qui ne
                    trompe pas : le pneu et la chambre doivent avoir le même diamètre.
                </p>

                <h2 className="tyre-sizes__print-title">Tailles de pneus : ETRTO, pouces, notation française</h2>

                {groups.length === 0 ? (
                    <p className="tyre-sizes__empty">Aucune taille ne correspond à « {query} ».</p>
                ) : (
                    <div className="tyre-sizes__groups">
                        {groups.map((group) => (
                            <section key={group.diameter} className="tyre-sizes__group">
                                <header className="tyre-sizes__group-header">
                                    <span className="tyre-sizes__diameter">{group.diameter}</span>
                                    <span className="tyre-sizes__names">{group.names}</span>
                                    <span className="tyre-sizes__usage">{group.usage}</span>
                                </header>
                                <table className="tyre-sizes__table">
                                    <thead>
                                        <tr>
                                            <th>ETRTO</th>
                                            <th>Pouces</th>
                                            <th>Français</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {group.sizes.map((tyre) => (
                                            <tr key={tyre.etrto}>
                                                <td className="tyre-sizes__etrto">{tyre.etrto}</td>
                                                <td><SizeLabels labels={tyre.inches} /></td>
                                                <td><SizeLabels labels={tyre.french} /></td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </section>
                        ))}
                    </div>
                )}

                <div className="tyre-sizes__guides">
                    <section className="tyre-sizes__guide">
                        <h2>Chambre à air</h2>
                        <ul>
                            <li>Même diamètre que le pneu : obligatoire.</li>
                            <li>
                                La largeur du pneu doit être dans la fourchette de la chambre. Exemple : une chambre
                                40/54-622 va sur les pneus 622 de 40 à 54 mm.
                            </li>
                            <li>
                                Trop étroite pour le pneu, la chambre s'étire, s'affine et crève plus vite. Trop large,
                                elle fait des plis.
                            </li>
                            <li>Certaines chambres couvrent deux diamètres proches : c'est écrit sur la chambre ou sur sa boîte.</li>
                            <li>Valve adaptée au perçage de la jante, et assez longue pour une jante haute (40, 48, 60, 80 mm).</li>
                        </ul>
                    </section>

                    <section className="tyre-sizes__guide">
                        <h2>Valves</h2>
                        <ul className="tyre-sizes__valves">
                            {VALVES.map((valve) => (
                                <li key={valve.name}>
                                    <strong>{valve.name}</strong> : {valve.otherNames}. Perçage de jante {valve.rimHole}.{' '}
                                    {valve.inflation}
                                </li>
                            ))}
                        </ul>
                        <p>
                            Une valve Presta passe dans une jante percée pour Schrader avec une bague de réduction.
                            L'inverse est impossible sans repercer la jante.
                        </p>
                    </section>

                    <section className="tyre-sizes__guide">
                        <h2>Pièges</h2>
                        <ul>
                            <li>
                                « 26 pouces » peut être du 559 (VTT), du 571 (650C), du 584 (650B) ou du 590 (650A).
                                « 28 pouces » peut être du 622 (700C) ou du 635 (700B).
                            </li>
                            <li>Le 27 pouces (630) est proche du 622 mais ne le remplace pas.</li>
                            <li>
                                26 x 1.75 (559) et 26 x 1 3/4 (571) ne vont pas sur la même jante, alors que la largeur
                                est la même.
                            </li>
                            <li>16 x 1 3/8 peut être du 349 (Brompton) ou du 340 (400A).</li>
                            <li>Un 700 x 35C est marqué 35-622 ou 37-622 selon la marque.</li>
                            <li>En cas de doute, lire le nombre ETRTO sur le flanc du pneu.</li>
                        </ul>
                    </section>

                    <section className="tyre-sizes__guide">
                        <h2>Largeur : pouces → mm</h2>
                        <table className="tyre-sizes__table tyre-sizes__table--compact">
                            <thead>
                                <tr>
                                    <th>Pouces</th>
                                    <th>ETRTO (mm)</th>
                                </tr>
                            </thead>
                            <tbody>
                                {WIDTH_CONVERSIONS.map((width) => (
                                    <tr key={width.inches}>
                                        <td>{width.inches}</td>
                                        <td className="tyre-sizes__etrto">{width.etrto}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </section>
                </div>
            </div>
        </MainLayout>
    );
}

import { useCallback, useState } from 'react';
import { Head } from '@inertiajs/react';
import MainLayout from '@/Layouts/MainLayout';
import CommandesList from '@/Components/Vente/Commandes/CommandesList';
import QuestionsList from '@/Components/Vente/Commandes/QuestionsList';
import PaniersList from '@/Components/Vente/Commandes/PaniersList';

type Onglet = 'commandes' | 'questions' | 'paniers';

const ONGLET_STORAGE_KEY = 'commandesWeb.onglet';
const ONGLETS: { key: Onglet; label: string }[] = [
    { key: 'commandes', label: 'Commandes' },
    { key: 'questions', label: 'Questions des fiches' },
    { key: 'paniers', label: 'Paniers en cours' },
];

function ongletMemorise(): Onglet {
    const stored = localStorage.getItem(ONGLET_STORAGE_KEY);
    return ONGLETS.some(onglet => onglet.key === stored) ? (stored as Onglet) : 'commandes';
}

export default function Index() {
    const [onglet, setOnglet] = useState<Onglet>(ongletMemorise);

    const choisirOnglet = useCallback((valeur: Onglet) => {
        setOnglet(valeur);
        localStorage.setItem(ONGLET_STORAGE_KEY, valeur);
    }, []);

    return (
        <MainLayout>
            <Head title="Commandes web" />

            <div className="commandes-page">
                <div className="commandes-page__header">
                    <h1 className="commandes-page__title">Commandes web</h1>
                    <p className="commandes-page__subtitle">Demandes envoyées depuis le panier du site public, sans paiement en ligne.</p>
                </div>

                <div className="commandes-page__tabs" role="tablist">
                    {ONGLETS.map(item => (
                        <button
                            key={item.key}
                            type="button"
                            role="tab"
                            aria-selected={onglet === item.key}
                            className={`commandes-page__tab ${onglet === item.key ? 'commandes-page__tab--active' : ''}`}
                            onClick={() => choisirOnglet(item.key)}
                        >
                            {item.label}
                        </button>
                    ))}
                </div>

                {onglet === 'commandes' && <CommandesList />}
                {onglet === 'questions' && <QuestionsList />}
                {onglet === 'paniers' && <PaniersList />}
            </div>
        </MainLayout>
    );
}

import { useState } from 'react';
import HistoriquePanel from '@/Components/Dashboard/HistoriquePanel';
import DocumentationPanel from '@/Components/Dashboard/DocumentationPanel';

/** Onglet « Pilotage » : deux sous-onglets, la projection (historique et trésorerie réglable) et la documentation (synthèse écrite). */

type SousOnglet = 'projection' | 'documentation';

const STORAGE_KEY = 'dashboard.pilotage.sousOnglet';
const SOUS_ONGLETS: { key: SousOnglet; label: string }[] = [
    { key: 'projection', label: 'Projection' },
    { key: 'documentation', label: 'Documentation' },
];

function lireSousOnglet(): SousOnglet {
    try {
        const s = localStorage.getItem(STORAGE_KEY);
        if (SOUS_ONGLETS.some(o => o.key === s)) return s as SousOnglet;
    } catch { /* sans mémoire */ }
    return 'projection';
}

export default function PilotageOnglets() {
    const [actif, setActif] = useState<SousOnglet>(lireSousOnglet);
    const choisir = (o: SousOnglet) => {
        setActif(o);
        try { localStorage.setItem(STORAGE_KEY, o); } catch { /* sans mémoire */ }
    };

    return (
        <div className="pilotage-onglets">
            <div className="pilotage-onglets__barre" role="tablist" aria-label="Pilotage">
                {SOUS_ONGLETS.map(o => (
                    <button
                        key={o.key}
                        type="button"
                        role="tab"
                        aria-selected={actif === o.key}
                        className={`pilotage-onglets__onglet ${actif === o.key ? 'pilotage-onglets__onglet--actif' : ''}`}
                        onClick={() => choisir(o.key)}
                    >
                        {o.label}
                    </button>
                ))}
            </div>
            {actif === 'projection' ? <HistoriquePanel /> : <DocumentationPanel />}
        </div>
    );
}

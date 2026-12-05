import { useEffect, useState } from 'react';
import type { Compteurs, NonConfigure } from './types';

const INTERVALLE_MS = 60000;

/**
 * Compteurs des commandes web (badge de navigation, encart du dashboard), rafraîchis toutes les minutes.
 * Une erreur réseau garde la dernière valeur connue : le badge ne doit jamais casser la page.
 */
export function useCommandesCompteurs(): Compteurs | NonConfigure | null {
    const [compteurs, setCompteurs] = useState<Compteurs | NonConfigure | null>(null);

    useEffect(() => {
        let estDemonte = false;

        const charger = async () => {
            try {
                const res = await fetch('/api/commandes/compteurs', { headers: { Accept: 'application/json' } });
                if (res.ok && !estDemonte) {
                    setCompteurs(await res.json());
                }
            } catch {
                // Réseau indisponible : on garde les derniers compteurs.
            }
        };

        charger();
        const intervalle = setInterval(charger, INTERVALLE_MS);

        return () => {
            estDemonte = true;
            clearInterval(intervalle);
        };
    }, []);

    return compteurs;
}

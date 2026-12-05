import { useCallback, useEffect, useState } from 'react';

const DELAI_MAX_MS = 10000;
const ERREUR_PAR_DEFAUT = 'Impossible de charger les données du site public.';

/**
 * Charge une ressource de l'API des commandes web. Une 503 (base du site injoignable) remonte son message ;
 * `recharger()` relance la requête (bouton « Réessayer », après une modification).
 */
export function useChargement<T>(url: string) {
    const [donnees, setDonnees] = useState<T | null>(null);
    const [isLoading, setIsLoading] = useState(true);
    const [erreur, setErreur] = useState<string | null>(null);
    const [version, setVersion] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), DELAI_MAX_MS);
        let estRemplace = false;

        const charger = async () => {
            setIsLoading(true);
            setErreur(null);

            try {
                const res = await fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal });
                if (!res.ok) {
                    const body = await res.json().catch(() => null);
                    throw new Error(res.status === 404 ? 'Introuvable.' : body?.message ?? ERREUR_PAR_DEFAUT);
                }
                const json: T = await res.json();
                if (!estRemplace) {
                    setDonnees(json);
                }
            } catch (err) {
                if (estRemplace) return;
                const tropLong = err instanceof DOMException && err.name === 'AbortError';
                setErreur(tropLong ? 'Le chargement prend trop de temps.' : err instanceof Error ? err.message : ERREUR_PAR_DEFAUT);
            } finally {
                clearTimeout(timeout);
                if (!estRemplace) {
                    setIsLoading(false);
                }
            }
        };

        charger();

        return () => {
            estRemplace = true;
            controller.abort();
            clearTimeout(timeout);
        };
    }, [url, version]);

    const recharger = useCallback(() => setVersion(v => v + 1), []);

    return { donnees, isLoading, erreur, recharger };
}

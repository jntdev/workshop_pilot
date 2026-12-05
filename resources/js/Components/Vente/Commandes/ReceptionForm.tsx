import type { NatureArticle, ReceptionLigne, UniteReception } from './types';

const NATURES: { value: NatureArticle; label: string }[] = [
    { value: 'vae', label: 'VAE' },
    { value: 'velo', label: 'Vélo' },
    { value: 'accessoire', label: 'Accessoire' },
];

const UNITE_VIDE: UniteReception = { velo: null, batterie: null, marquage: null };

/** Un exemplaire par unité pour un vélo ou un VAE, aucun pour un accessoire. */
function ajusterUnites(ligne: ReceptionLigne, nature: NatureArticle): UniteReception[] {
    if (nature === 'accessoire') {
        return [];
    }
    return Array.from({ length: Math.max(ligne.quantite, 1) }, (_, rang) => ({ ...UNITE_VIDE, ...ligne.unites[rang] }));
}

/** Données envoyées à l'API (clé `reception`). */
export function receptionPourApi(lignes: ReceptionLigne[]): Record<string, unknown>[] {
    return lignes.map(ligne => ({
        id: ligne.commande_article_id,
        nature: ligne.nature,
        unites: ligne.unites.map(unite => ({
            velo: unite.velo?.trim() || null,
            batterie: ligne.nature === 'vae' ? unite.batterie?.trim() || null : null,
            marquage: unite.marquage?.trim() || null,
        })),
    }));
}

interface Props {
    lignes: ReceptionLigne[];
    onChange: (lignes: ReceptionLigne[]) => void;
    lectureSeule?: boolean;
}

/**
 * Réception des articles : nature de chaque ligne (pré-remplie par une estimation à confirmer) et, pour chaque vélo,
 * n° de série du vélo, n° de série de la batterie (VAE) et n° de marquage (facultatif).
 */
export default function ReceptionForm({ lignes, onChange, lectureSeule = false }: Props) {
    const modifierLigne = (index: number, ligne: ReceptionLigne) => onChange(lignes.map((l, i) => (i === index ? ligne : l)));

    const changerNature = (index: number, nature: NatureArticle) => {
        const ligne = lignes[index];
        modifierLigne(index, { ...ligne, nature, nature_estimee: false, unites: ajusterUnites(ligne, nature) });
    };

    const changerUnite = (index: number, rang: number, champ: keyof UniteReception, valeur: string) => {
        const ligne = lignes[index];
        modifierLigne(index, { ...ligne, unites: ligne.unites.map((unite, r) => (r === rang ? { ...unite, [champ]: valeur } : unite)) });
    };

    return (
        <div className="commandes-reception">
            {lignes.map((ligne, index) => (
                <div key={ligne.commande_article_id} className="commandes-reception__ligne">
                    <div className="commandes-reception__entete">
                        <span className="commandes-reception__velo">{ligne.quantite > 1 && `${ligne.quantite} × `}{ligne.velo}</span>
                        <select
                            className="commandes-form__input commandes-reception__nature"
                            value={ligne.nature}
                            onChange={e => changerNature(index, e.target.value as NatureArticle)}
                            disabled={lectureSeule}
                            aria-label={`Nature de ${ligne.velo}`}
                        >
                            {NATURES.map(nature => <option key={nature.value} value={nature.value}>{nature.label}</option>)}
                        </select>
                        {ligne.nature_estimee && !lectureSeule && <span className="commandes-tag commandes-tag--alerte">estimé, à confirmer</span>}
                    </div>

                    {ligne.unites.map((unite, rang) => (
                        <div key={rang} className="commandes-reception__unite">
                            {ligne.unites.length > 1 && <span className="commandes-reception__rang">{rang + 1}.</span>}
                            <input
                                className="commandes-form__input"
                                value={unite.velo ?? ''}
                                onChange={e => changerUnite(index, rang, 'velo', e.target.value)}
                                placeholder="N° de série du vélo"
                                aria-label="N° de série du vélo"
                                readOnly={lectureSeule}
                            />
                            {ligne.nature === 'vae' && (
                                <input
                                    className="commandes-form__input"
                                    value={unite.batterie ?? ''}
                                    onChange={e => changerUnite(index, rang, 'batterie', e.target.value)}
                                    placeholder="N° de série de la batterie"
                                    aria-label="N° de série de la batterie"
                                    readOnly={lectureSeule}
                                />
                            )}
                            <input
                                className="commandes-form__input"
                                value={unite.marquage ?? ''}
                                onChange={e => changerUnite(index, rang, 'marquage', e.target.value)}
                                placeholder="N° de marquage (facultatif)"
                                aria-label="N° de marquage"
                                readOnly={lectureSeule}
                            />
                        </div>
                    ))}
                </div>
            ))}
        </div>
    );
}

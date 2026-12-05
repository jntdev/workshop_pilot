import type { CommandeDetail, FactureClientSaisie } from './types';

export function factureClientInitiale(commande: CommandeDetail): FactureClientSaisie {
    return {
        nom: commande.facture_prefill.nom,
        adresse: commande.facture_prefill.adresse ?? '',
        adresse_masquee: false,
        professionnel: false,
        raison_sociale: '',
        siren: '',
        tva: '',
    };
}

/** Données envoyées à l'API (clé `facture`) : les champs professionnels ne partent que pour un client professionnel. */
export function factureClientPourApi(saisie: FactureClientSaisie): Record<string, unknown> {
    return {
        nom: saisie.nom.trim(),
        adresse: saisie.adresse.trim() || null,
        adresse_masquee: !saisie.professionnel && saisie.adresse_masquee,
        professionnel: saisie.professionnel,
        raison_sociale: saisie.professionnel ? saisie.raison_sociale.trim() || null : null,
        siren: saisie.professionnel ? saisie.siren.trim() || null : null,
        tva: saisie.professionnel ? saisie.tva.trim() || null : null,
    };
}

interface Props {
    saisie: FactureClientSaisie;
    onChange: (saisie: FactureClientSaisie) => void;
}

/**
 * Client à facturer : nom et adresse (obligatoire, sauf si un particulier s'y oppose), et pour un professionnel
 * raison sociale, SIREN et n° de TVA intracommunautaire.
 */
export default function FactureClientForm({ saisie, onChange }: Props) {
    const modifier = (champs: Partial<FactureClientSaisie>) => onChange({ ...saisie, ...champs });

    return (
        <fieldset className="commandes-form__fieldset">
            <legend className="commandes-form__label">Facture</legend>

            <label className="commandes-form__choix">
                <input type="checkbox" checked={saisie.professionnel} onChange={e => modifier({ professionnel: e.target.checked })} />
                Client professionnel (entreprise, association…)
            </label>

            {saisie.professionnel && (
                <div className="commandes-form__row">
                    <label className="commandes-form__field">
                        <span className="commandes-form__label">Raison sociale</span>
                        <input className="commandes-form__input" value={saisie.raison_sociale} onChange={e => modifier({ raison_sociale: e.target.value })} />
                    </label>
                    <label className="commandes-form__field">
                        <span className="commandes-form__label">SIREN</span>
                        <input className="commandes-form__input" value={saisie.siren} onChange={e => modifier({ siren: e.target.value })} placeholder="123 456 789" />
                    </label>
                    <label className="commandes-form__field">
                        <span className="commandes-form__label">N° de TVA intracommunautaire</span>
                        <input className="commandes-form__input" value={saisie.tva} onChange={e => modifier({ tva: e.target.value })} placeholder="FR12 345678901" />
                        <span className="commandes-form__hint">Obligatoire si l'entreprise est assujettie à la TVA et la facture dépasse 150 € HT</span>
                    </label>
                </div>
            )}

            <label className="commandes-form__field">
                <span className="commandes-form__label">{saisie.professionnel ? 'Interlocuteur' : 'Nom du client'}</span>
                <input className="commandes-form__input" value={saisie.nom} onChange={e => modifier({ nom: e.target.value })} />
            </label>

            <label className="commandes-form__field">
                <span className="commandes-form__label">Adresse</span>
                <textarea
                    className="commandes-form__input commandes-form__textarea"
                    rows={3}
                    value={saisie.adresse}
                    onChange={e => modifier({ adresse: e.target.value })}
                    disabled={!saisie.professionnel && saisie.adresse_masquee}
                    placeholder={'N° et rue\nCode postal et ville'}
                />
                <span className="commandes-form__hint">Le site ne la demande pas : à saisir. Elle sera ajoutée à la fiche client si elle n'en a pas.</span>
            </label>

            {!saisie.professionnel && (
                <label className="commandes-form__choix">
                    <input type="checkbox" checked={saisie.adresse_masquee} onChange={e => modifier({ adresse_masquee: e.target.checked })} />
                    Le client s'oppose à ce que son adresse figure sur la facture
                </label>
            )}
        </fieldset>
    );
}

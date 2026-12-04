import type { GiftCard } from '@/types';

/**
 * Carte cadeau aux couleurs du magasin, comme la bannière : photo du littoral au coucher du soleil à gauche,
 * fond crème qui l'entame en arrondi (filet orange), logo rond cerclé de blanc. Format A5 paysage,
 * 210 × 148 mm : toutes les tailles sont en cqw (largeur de la carte), la même carte sert d'aperçu à l'écran
 * et de PDF à envoyer par mail (impression).
 */

const montant = (value: number) =>
    new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'EUR',
        minimumFractionDigits: Number.isInteger(value) ? 0 : 2,
        maximumFractionDigits: 2,
    }).format(value);

const dateLongue = (value: string) =>
    new Date(value).toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' });

export default function GiftCardVisual({ card }: { card: GiftCard }) {
    const offerte = card.payment_method === 'don';

    return (
        <div className="gift-card-visual">
            <div className="gift-card-visual__card">
                <img className="gift-card-visual__photo" src="/images/cartes-cadeaux/photo-paysage.jpg" alt="" />
                <div className="gift-card-visual__creme" aria-hidden="true" />

                <div className="gift-card-visual__contenu">
                    <div className="gift-card-visual__principal">
                        <div className="gift-card-visual__entete">
                            <img className="gift-card-visual__logo" src="/images/cartes-cadeaux/logo-rond.png" alt="Les Vélos d'Armor – Atelier, vente, location" />
                            <div className="gift-card-visual__titre">
                                <p className="gift-card-visual__surtitre">Carte cadeau</p>
                                <p className="gift-card-visual__montant">{montant(card.initial_amount)}</p>
                            </div>
                        </div>

                        {card.beneficiary_name && (
                            <p className="gift-card-visual__pour">
                                Pour <strong>{card.beneficiary_name}</strong>
                            </p>
                        )}
                        {(card.buyer_name || offerte) && (
                            <>
                                <p className="gift-card-visual__de">{offerte ? 'Offerte par' : 'De la part de'}</p>
                                <p className="gift-card-visual__donateur">{card.buyer_name || "Les Vélos d'Armor"}</p>
                            </>
                        )}

                        <p className="gift-card-visual__code">
                            <span>Code</span> {card.code}
                        </p>
                    </div>

                    <div className="gift-card-visual__pied">
                        <p className="gift-card-visual__infos">
                            {card.expires_at ? `Valable jusqu'au ${dateLongue(card.expires_at)}, en une ou plusieurs fois` : 'Utilisable en une ou plusieurs fois'}
                        </p>
                        <p className="gift-card-visual__adresse">23 avenue Châteaubriand, 22500 Paimpol · 06 36 19 61 75</p>
                    </div>
                </div>
            </div>
        </div>
    );
}

/**
 * Commandes web : demandes de commande, questions et paniers du site public (API /api/commandes).
 * Montants des commandes en euros TTC entiers ; paiements en euros (décimaux). Dates ISO 8601 en UTC.
 */

export type CommandeStatut = 'nouvelle' | 'confirmee' | 'reglee' | 'commandee' | 'prete' | 'retiree' | 'annulee';

export interface StatutOption {
    value: CommandeStatut;
    label: string;
    notifie_le_client: boolean;
    /** Réglée, commandée, prête, retirée : la marge est comptée dans le dashboard. */
    est_vendue: boolean;
}

export interface CommandeResume {
    id: number;
    numero: string | null;
    created_at: string | null;
    nom: string;
    email: string;
    telephone: string;
    total: number;
    total_confirme: number | null;
    montant_du: number;
    statut: CommandeStatut;
    statut_label: string;
    locale: string;
    email_vente_non_parti: boolean;
    a_un_compte: boolean;
    articles: { velo: string; quantite: number }[];
}

export interface Article {
    id: number;
    immat: string;
    slug: string;
    velo: string;
    resume: string[];
    options: string[];
    details: string[];
    prix: number;
    quantite: number;
    sous_total: number;
    image_url: string | null;
    lien: string;
    est_configurable_adris: boolean;
}

export interface ClientFiche {
    id: number;
    prenom: string;
    nom: string;
    telephone: string | null;
    email: string | null;
}

export interface Paiement {
    id: number;
    amount: number;
    method: string;
    method_label: string;
    paid_at: string;
    note: string | null;
}

export interface ChangementStatut {
    id: number;
    ancien_statut_label: string;
    nouveau_statut: CommandeStatut;
    nouveau_statut_label: string;
    par: string | null;
    created_at: string | null;
    email_client_envoye_le: string | null;
    email_client_attendu: boolean;
}

/** Coûts internes et marge (HT) : jamais montrés au client, masqués en mode Comptoir. */
export interface LigneRentabilite {
    commande_article_id: number;
    prix_achat_ht: number | null;
    frais_livraison_ht: number | null;
    vente_ht: number;
    marge_ht: number;
}

export interface Rentabilite {
    lignes: LigneRentabilite[];
    ca_ttc: number;
    ca_ht: number;
    ajustement_ht: number;
    achats_ht: number;
    livraison_ht: number;
    marge_ht: number;
    taux_marge: number | null;
    couts_complets: boolean;
    taux_tva: number;
}

export type NatureArticle = 'vae' | 'velo' | 'accessoire';

export interface UniteReception {
    velo: string | null;
    batterie: string | null;
    marquage: string | null;
}

/** Réception d'une ligne : nature confirmée (ou estimée) et numéros de chaque exemplaire. */
export interface ReceptionLigne {
    commande_article_id: number;
    velo: string;
    quantite: number;
    nature: NatureArticle;
    nature_estimee: boolean;
    unites: UniteReception[];
}

export interface Reception {
    lignes: ReceptionLigne[];
    complete: boolean;
    manquants: string[];
}

export interface BonLivraisonResume {
    numero: string;
    emis_le: string;
    url_pdf: string;
}

/** Facture émise au premier passage à un statut vendu (figée, en français). */
export interface FactureResume {
    numero: string;
    emise_le: string;
    total_ttc: number;
    acquittee: boolean;
    client_nom: string | null;
    avoir_a_etablir_le: string | null;
    /** Copie déposée dans « Mon compte » du site (null : pas encore). */
    deposee_sur_site_le: string | null;
    url_pdf: string;
}

/** Informations client saisies à l'émission de la facture. */
export interface FactureClientSaisie {
    nom: string;
    adresse: string;
    adresse_masquee: boolean;
    professionnel: boolean;
    raison_sociale: string;
    siren: string;
    tva: string;
}

export interface CommandeDetail extends Omit<CommandeResume, 'articles'> {
    message: string | null;
    email_envoye_le: string | null;
    updated_at: string | null;
    articles: Article[];
    compte_client: { name: string; email: string; telephone: string | null; confirme: boolean } | null;
    suivi: { delai_semaines: number | null; note_interne: string | null; client: ClientFiche | null; vendue_le: string | null };
    rapprochement: { client_trouve: ClientFiche | null; identite_proposee: { prenom: string; nom: string } };
    paiements: Paiement[];
    total_regle: number;
    reste_a_du: number;
    historique: ChangementStatut[];
    autres_commandes: { id: number; numero: string | null; created_at: string | null; statut_label: string; montant_du: number }[];
    rentabilite: Rentabilite;
    facture: FactureResume | null;
    facture_prefill: { nom: string; adresse: string | null };
    reception: Reception;
    bon_livraison: BonLivraisonResume | null;
}

export interface Pagination {
    current_page: number;
    last_page: number;
    total: number;
}

export interface Question {
    id: number;
    created_at: string | null;
    objet: string | null;
    immat: string;
    velo: string;
    prix: string | null;
    details: string[];
    lien: string;
    email: string | null;
    telephone: string | null;
    message: string | null;
    locale: string;
    email_vente_non_parti: boolean;
    traitement: { traitee_le: string; par: string | null } | null;
}

export interface PanierEnCours {
    id: number;
    created_at: string | null;
    updated_at: string | null;
    compte_client: { name: string; email: string; telephone: string | null } | null;
    articles: Article[];
    total: number;
}

export type NonConfigure = { configured: false };

export interface Compteurs {
    configured: true;
    nouvelles: number;
    email_vente_non_parti: number;
    questions_non_traitees: number;
}

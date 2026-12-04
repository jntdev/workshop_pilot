export interface User {
    id: number;
    name: string;
    email: string;
    work_mode: WorkMode | null;
}

export interface MessagingUser {
    id: number;
    name: string;
}

export interface PageProps {
    auth: {
        user: User | null;
    };
    flash: {
        message: string | null;
        error: string | null;
    };
    messaging_users: MessagingUser[];
}

export interface Client {
    id: number;
    prenom: string;
    nom: string;
    email: string | null;
    telephone: string | null;
    adresse: string | null;
    origine_contact: string | null;
    commentaires: string | null;
    avantage_type: 'aucun' | 'pourcentage' | 'montant';
    avantage_valeur: number;
    avantage_expiration: string | null;
}

export interface ClientFormData {
    prenom: string;
    nom: string;
    telephone: string;
    email: string;
    adresse: string;
    origine_contact: string;
    commentaires: string;
    avantage_type: 'aucun' | 'pourcentage' | 'montant';
    avantage_valeur: number;
    avantage_expiration: string;
}

export interface ClientFormPageProps extends PageProps {
    client?: Client;
}

export interface QuoteLine {
    id?: number;
    client_key?: string;
    article_id?: number | null;
    title: string;
    reference: string | null;
    quantity: string;
    purchase_price_ht: string;
    sale_price_ht: string;
    sale_price_ttc: string;
    margin_amount_ht: string;
    margin_rate: string;
    tva_rate: string;
    line_purchase_ht?: string;
    line_margin_ht?: string;
    line_total_ht?: string;
    line_total_ttc?: string;
    position: number;
    estimated_time_minutes?: number | null;
    needs_order: boolean;
    ordered_at: string | null;
    received_at: string | null;
    /** Marqueur frontend-only pour la résolution inline de conflit — jamais envoyé au serveur. */
    _conflict?: {
        role: 'mine' | 'theirs';
        lineKey: string;
        hasNoContent?: boolean;
    };
}

export interface QuoteTotals {
    total_ht: string;
    total_tva: string;
    total_ttc: string;
    margin_total_ht: string;
    total_estimated_time_minutes?: number | null;
}

export interface QuoteDetail {
    id: number;
    reference: string;
    client_id: number;
    client: Client;
    bike_description: string | null;
    reception_comment: string | null;
    remarks: string | null;
    email_note: string | null;
    valid_until: string;
    discount_type: 'amount' | 'percent' | null;
    discount_value: string | null;
    total_ht: string;
    total_tva: string;
    total_ttc: string;
    margin_total_ht: string;
    total_estimated_time_minutes: number | null;
    actual_time_minutes: number | null;
    invoiced_at: string | null;
    paid_at: string | null;
    client_notified: boolean;
    client_notified_at: string | null;
    work_completed_notified: boolean;
    work_completed_notified_at: string | null;
    created_at: string;
    updated_at: string;
    is_invoice: boolean;
    can_edit: boolean;
    can_delete: boolean;
    is_archived: boolean;
    status: QuoteStatusSlug | null;
    lines: QuoteLine[];
}

export type QuoteCommentRecipient = 'nikal' | 'jal';

export interface QuoteComment {
    id: number;
    quote_id: number;
    recipient_label: QuoteCommentRecipient;
    recipient_display: string;
    content: string;
    created_at: string;
}

export interface QuoteAppointment {
    kind: 'quote';
    id: number;
    quote_id: number;
    quote_reference: string;
    client_name: string;
    client_last_name: string;
    bike_description: string | null;
    status: QuoteStatusSlug | null;
    status_label: string | null;
    starts_at: string;
    ends_at: string;
    notes: string | null;
    completed: boolean;
    is_appointment: boolean;
    is_commitment: boolean;
}

export interface AgendaEvent {
    kind: 'event';
    id: number;
    title: string;
    detail: string | null;
    starts_at: string;
    ends_at: string;
    completed: boolean;
    is_appointment: boolean;
    is_commitment: boolean;
}

export type AgendaItem = QuoteAppointment | AgendaEvent;

export interface QuoteTask {
    id: number;
    title: string;
    quantity: number;
    estimated_time_minutes: number | null;
}

export interface UnscheduledQuote {
    id: number;
    reference: string;
    client_name: string;
    bike_description: string | null;
    status: QuoteStatusSlug | null;
    status_label: string | null;
    total_estimated_time_minutes: number | null;
    default_duration_minutes: number;
}

export interface QuoteFieldConflict {
    path: string;
    base: string | number | null;
    mine: string | number | null;
    theirs: string | number | null;
}

export interface QuoteLineConflict {
    type: 'line_conflict' | 'delete_vs_update' | 'update_vs_delete';
    line_key: string;
    base: QuoteLine | null;
    mine: QuoteLine | null;
    theirs: QuoteLine | null;
}

export interface QuoteConflictResponse {
    conflict: true;
    fields: QuoteFieldConflict[];
    lines: QuoteLineConflict[];
    theirs_snapshot: QuoteDetail;
}

export type QuoteStatusSlug =
    | 'reception'
    | 'to_complete'
    | 'to_quote'
    | 'pending_validation'
    | 'validated'
    | 'quote_to_order'
    | 'quote_ordered'
    | 'quote_received'
    | 'in_progress'
    | 'done'
    | 'invoiced';

export interface Quote {
    id: number;
    reference: string;
    client_id: number;
    client: Client;
    bike_description: string | null;
    total_ht: string;
    total_tva: string;
    total_ttc: string;
    margin_total_ht: string;
    status: QuoteStatusSlug | null;
    invoiced_at: string | null;
    paid_at: string | null;
    client_notified: boolean;
    client_notified_at: string | null;
    work_completed_notified: boolean;
    work_completed_notified_at: string | null;
    total_estimated_time_minutes: number | null;
    created_at: string;
    can_delete: boolean;
    is_invoice: boolean;
    is_archived: boolean;
    open_comment_recipients: QuoteCommentRecipient[];
    is_scheduled: boolean;
}

export interface KpiStats {
    revenue: number;
    margin: number;
    count: number;
    margin_rate: number;
}

export interface AtelierPageProps extends PageProps {
    stats: KpiStats;
    comparisonStats: KpiStats;
    selectedYear: number;
    selectedMonth: number;
    availableYears: number[];
    quotes: Quote[];
    archivedQuotes: Quote[];
    invoices: Quote[];
}

export interface QuoteShowPageProps extends PageProps {
    quote: QuoteDetail;
}

export interface QuoteFormPageProps extends PageProps {
    quote?: QuoteDetail;
}

// Location vélos
export type BikeFrameType = 'b' | 'h'; // b = cadre bas, h = cadre haut
export type BikeModel = '500' | '625' | 'autre'; // Modèle du vélo
export type BikeBatteryType = 'rack' | 'gourde' | 'rail'; // Type de batterie (VAE uniquement)
export type BikeStatus = 'OK' | 'HS';

// Catégorie de vélo (référentiel dynamique)
export interface BikeCategoryRef {
    id: number;
    name: string;
    color: string;
    has_battery: boolean;
    has_size: boolean;
    has_frame_type: boolean;
    sort_order: number;
}

// Taille de vélo (référentiel dynamique)
export interface BikeSizeRef {
    id: number;
    name: string;
    color: string;
    sort_order: number;
}

export interface BikeDefinition {
    id: number;
    column_id: string; // "bike_1", "bike_2", etc.
    bike_category_id: number;
    bike_size_id: number | null;
    category: BikeCategoryRef;
    size: BikeSizeRef | null;
    frame_type: BikeFrameType | null;
    model: BikeModel | null; // Modèle du vélo (500, 625, autre)
    battery_type: BikeBatteryType | null; // Type de batterie (VAE uniquement)
    name: string; // Nom affiché dans le header
    status: BikeStatus;
    notes: string | null; // Commentaires (ex: pourquoi HS)
}

export type AvailabilityStatus = 'available' | 'reserved' | 'pre_reserved' | 'maintenance';

export interface DayInfo {
    date: string; // Format ISO YYYY-MM-DD
    dayOfWeek: number; // 0 = dimanche, 6 = samedi
    dayNumber: number;
    monthShort: string;
    isToday: boolean;
    isWeekend: boolean;
}

// Réservation chargée pour affichage dans la grille et édition
export interface LoadedReservation {
    id: number;
    client_id: number | null;
    client_name: string;
    client: Client | null;
    date_contact: string | null;
    date_reservation: string;
    date_recuperation: string | null;
    date_retour: string;
    livraison_necessaire: boolean;
    adresse_livraison: string | null;
    contact_livraison: string | null;
    creneau_livraison: string | null;
    recuperation_necessaire: boolean;
    adresse_recuperation: string | null;
    contact_recuperation: string | null;
    creneau_recuperation: string | null;
    prix_total_ttc: string;
    acompte_demande: boolean;
    acompte_montant: string | null;
    acompte_paye_le: string | null;
    paiement_final_le: string | null;
    statut: ReservationStatut;
    raison_annulation: string | null;
    commentaires: string | null;
    color: ReservationColorIndex;
    selection: SelectionBike[];
    items: ReservationItem[];
    payments: PaymentLine[];
    total_paid?: string;
    remaining?: string;
}

export interface LocationPageProps extends PageProps {
    bikes: BikeDefinition[];
    bikeCategories: BikeCategoryRef[];
    bikeSizes: BikeSizeRef[];
    year: number;
    reservations: LoadedReservation[];
    openAgenda?: boolean;
    agendaVersion: number;
}

// Types pour l'AgendaStore
export interface AgendaData {
    bikes: BikeDefinition[];
    bikeCategories: BikeCategoryRef[];
    bikeSizes: BikeSizeRef[];
    reservations: LoadedReservation[];
}

export interface AgendaSnapshot {
    version: number;
    data: AgendaData;
    savedAt: string;
}

export type AgendaSource = 'instance' | 'localStorage' | 'network';

export interface AgendaLoadResult {
    data: AgendaData;
    version: number;
    source: AgendaSource;
}

export interface LineCalculationResult {
    sale_price_ht: string;
    sale_price_ttc: string;
    margin_amount_ht: string;
    margin_rate: string;
    line_purchase_ht?: string;
    line_margin_ht?: string;
    line_total_ht?: string;
    line_total_ttc?: string;
}

// Réservations location
export type ReservationStatut = 'reserve' | 'en_attente_acompte' | 'en_cours' | 'paye' | 'annule';

// Paiements
export type PaymentMethod = 'cb' | 'liquide' | 'cheque' | 'virement' | 'autre';

export interface PaymentLine {
    id?: number;
    amount: number;
    method: PaymentMethod;
    paid_at: string;
    note: string;
}

/** Un devis peut aussi être réglé par carte cadeau (pas un encaissement : l'argent est entré à la vente de la carte) */
export type QuotePaymentMethod = PaymentMethod | 'carte_cadeau';

export interface QuotePayment {
    id: number;
    quote_id: number;
    amount: number;
    method: QuotePaymentMethod;
    gift_card_code: string | null;
    paid_at: string;
    note: string | null;
}

/** « don » : carte offerte par le magasin (association…), aucun encaissement */
export type GiftCardPaymentMethod = PaymentMethod | 'don';

export type GiftCardStatus = 'active' | 'epuisee' | 'expiree' | 'annulee';

export interface GiftCardMovement {
    id: number;
    type: 'emission' | 'utilisation' | 'recredit' | 'annulation';
    amount: number;
    balance_after: number;
    note: string | null;
    quote: { id: number; reference: string } | null;
    user: string | null;
    created_at: string;
}

export interface GiftCard {
    id: number;
    code: string;
    initial_amount: number;
    balance: number;
    status: GiftCardStatus;
    client: { id: number; prenom: string; nom: string } | null;
    buyer_name: string | null;
    beneficiary_name: string | null;
    payment_method: GiftCardPaymentMethod;
    issued_at: string;
    expires_at: string | null;
    note: string | null;
    cancelled_at: string | null;
    movements?: GiftCardMovement[];
}

export interface BikeType {
    id: string; // ex: VAE_sb
    category: BikeCategoryRef;
    size: BikeSizeRef;
    frame_type: BikeFrameType;
    label: string;
    stock: number;
}

export interface ReservationItem {
    id?: number;
    bike_type_id: string;
    bike_type?: BikeType;
    quantite: number;
}

export interface Reservation {
    id: number;
    client_id: number;
    client?: Client;
    date_contact: string;
    date_reservation: string;
    date_recuperation: string | null;
    date_retour: string;
    livraison_necessaire: boolean;
    adresse_livraison: string | null;
    contact_livraison: string | null;
    creneau_livraison: string | null;
    recuperation_necessaire: boolean;
    adresse_recuperation: string | null;
    contact_recuperation: string | null;
    creneau_recuperation: string | null;
    prix_total_ttc: string;
    acompte_demande: boolean;
    acompte_montant: string | null;
    acompte_paye_le: string | null;
    paiement_final_le: string | null;
    statut: ReservationStatut;
    raison_annulation: string | null;
    commentaires: string | null;
    items: ReservationItem[];
    created_at: string;
    updated_at: string;
}

export interface ReservationFormData {
    client_id: number | null;
    date_contact: string;
    date_reservation: string;
    date_recuperation: string | null;
    date_retour: string;
    livraison_necessaire: boolean;
    adresse_livraison: string;
    contact_livraison: string;
    creneau_livraison: string;
    recuperation_necessaire: boolean;
    adresse_recuperation: string;
    contact_recuperation: string;
    creneau_recuperation: string;
    prix_total_ttc: string;
    acompte_demande: boolean;
    acompte_montant: string;
    acompte_paye_le: string;
    paiement_final_le: string;
    statut: ReservationStatut;
    raison_annulation: string;
    commentaires: string;
    items: ReservationItem[];
    selection: SelectionBike[];
    payments: PaymentLine[];
}

// Selection calendrier pour réservation
export interface SelectedCell {
    bikeId: string;
    date: string;
    isHS: boolean;
}

export interface SelectionBike {
    bike_id: string;
    label: string;
    start_date: string;
    end_date: string;
    dates: string[];
    is_hs: boolean;
}

// Index de couleur pour les réservations (0-29)
// 0-9: Saturées, 10-19: Claires, 20-29: Très claires
export type ReservationColorIndex = 0 | 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8 | 9 | 10 | 11 | 12 | 13 | 14 | 15 | 16 | 17 | 18 | 19 | 20 | 21 | 22 | 23 | 24 | 25 | 26 | 27 | 28 | 29;

export interface ReservationDraft {
    id: string;
    cells: Map<string, SelectedCell>;
    isActive: boolean;
    color: ReservationColorIndex;
    editingReservationId: number | null; // ID de la réservation en cours d'édition (null = nouvelle)
}

export interface ReservationDraftActions {
    startSelection: () => void;
    cancelSelection: () => void;
    toggleCell: (cell: SelectedCell) => void;
    removeBike: (bikeId: string) => void;
    clearSelection: () => void;
    setColor: (color: ReservationColorIndex) => void;
    loadReservation: (reservation: LoadedReservation) => void;
}

export interface ReservationDraftSelectors {
    selectedBikes: SelectionBike[];
    globalMinDate: string | null;
    globalMaxDate: string | null;
    hasHSBikes: boolean;
    selectedBikeIds: Set<string>;
    items: ReservationItem[];
}

// Messagerie interne
export type WorkMode = 'comptoir' | 'atelier' | 'julien';

export interface MessageCategoryData {
    id: number;
    slug: string;
    label: string;
    color: string;
    position: number;
    is_default: boolean;
}

export interface Photo {
    id: number;
    url: string;
    thumb_url: string;
    name: string;
    size?: number;
}

export interface MessageReply {
    id: number;
    message_id: number;
    author_user_id: number;
    author_label: string;
    recipient_user_id: number | null;
    recipient_label: string | null;
    content: string;
    read_at: string | null;
    created_at: string;
    photos: Photo[];
}

export interface Message {
    id: number;
    author_user_id: number;
    author_label: string;
    recipient_user_id: number | null;
    recipient_label: string | null;
    category_id: number | null;
    category: {
        id: number;
        slug: string;
        label: string;
        color: string;
    } | null;
    contact_name: string | null;
    contact_phone: string | null;
    contact_email: string | null;
    content: string;
    status: 'ouvert' | 'resolu';
    read_at: string | null;
    resolved_at: string | null;
    created_at: string;
    replies: MessageReply[];
    photos: Photo[];
}

export interface UnreadByCategory {
    [categoryId: number]: number;
}

export interface MessagingState {
    currentUserId: number | null;
    users: MessagingUser[];
    messages: Message[];
    unreadCount: number;
    unreadByCategory: UnreadByCategory;
    isLoading: boolean;
    isPanelOpen: boolean;
}

// Catalogue & Stock
export interface Brand {
    id: number;
    name: string;
    sort_order: number;
}

export interface Supplier {
    id: number;
    name: string;
    sort_order: number;
}

export interface ArticleCategory {
    id: number;
    name: string;
    sort_order: number;
    source: 'manual' | 'catalogue';
    subcategories: ArticleSubcategory[];
}

export interface ArticleSubcategory {
    id: number;
    article_category_id: number;
    name: string;
    sort_order: number;
    category?: ArticleCategory;
}

export interface Article {
    id: number;
    article_subcategory_id: number | null;
    brand_id: number | null;
    supplier_id: number | null;
    lot_article_id: number | null;
    lot_quantity: number | null;
    reference: string;
    designation: string;
    purchase_price_ht: number;
    sale_price_ttc: number;
    tva_rate: number;
    unit: string;
    notes: string | null;
    sort_order: number;
    stock_quantity: number;
    barcode: string | null;
    image_url: string | null;
    weight_kg: number | null;
    is_discontinued: boolean;
    is_editable: boolean;
    suggested_unit_price_ttc: number | null;
    brand?: Brand | null;
    supplier?: Supplier | null;
    subcategory?: ArticleSubcategory | null;
    category?: ArticleCategory | null;
    lot?: Article | null;
}

export interface ArticleFilterOptions {
    attributes: Record<string, string[]>;
    brands: Brand[];
}

export type StockMovementType = 'manual_in' | 'manual_out' | 'quote_consumption' | 'maintenance_consumption' | 'sale_consumption' | 'sale_return';

export interface StockMovement {
    id: number;
    quantity: number;
    type: StockMovementType;
    type_label: string;
    is_manual: boolean;
    source_type: string | null;
    source_id: number | null;
    unit_price_ht: number | null;
    note: string | null;
    created_at: string;
}

// Caisse
export type SaleStatus = 'draft' | 'completed' | 'cancelled';

export interface SaleLine {
    id: number;
    article_id: number | null;
    designation: string;
    reference: string | null;
    quantity: number;
    purchase_price_ht: number;
    unit_price_ttc: number;
    tva_rate: number;
    line_total_ttc: number;
    position: number;
}

export interface Sale {
    id: number;
    reference: string | null;
    status: SaleStatus;
    payment_method: PaymentMethod | null;
    total_ht: number;
    total_tva: number;
    total_ttc: number;
    completed_at: string | null;
    cancelled_at: string | null;
    lines: SaleLine[];
}

declare module '@inertiajs/react' {
    export function usePage<T extends PageProps>(): {
        props: T;
        url: string;
        component: string;
    };
}

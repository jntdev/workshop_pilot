import { ApiError } from '@/utils/api';

const LANGUES: Record<string, string> = {
    fr: 'Français',
    en: 'Anglais',
    de: 'Allemand',
    nl: 'Néerlandais',
};

export function formatEuros(montant: number): string {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'EUR',
        minimumFractionDigits: Number.isInteger(montant) ? 0 : 2,
        maximumFractionDigits: 2,
    }).format(montant);
}

/** Les dates de l'API sont en UTC : on les affiche à l'heure du magasin. */
export function formatDateParis(iso: string | null, avecHeure = true): string {
    if (!iso) {
        return '—';
    }

    return new Date(iso).toLocaleString('fr-FR', {
        timeZone: 'Europe/Paris',
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        ...(avecHeure ? { hour: '2-digit', minute: '2-digit' } : {}),
    });
}

export function formatLangue(locale: string): string {
    return LANGUES[locale] ?? locale;
}

export function formatDelai(semaines: number | null): string {
    if (semaines === null) {
        return 'Non renseigné';
    }
    if (semaines === 0) {
        return 'Disponible tout de suite';
    }
    return `Environ ${semaines} semaine${semaines > 1 ? 's' : ''}`;
}

export function messageErreur(error: unknown, defaut: string): string {
    if (error instanceof ApiError) {
        if (error.isValidationError()) {
            return Object.values(error.getValidationErrors()).join(' ');
        }
        return error.message || defaut;
    }
    return defaut;
}

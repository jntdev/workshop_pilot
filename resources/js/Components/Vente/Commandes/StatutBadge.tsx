import type { CommandeStatut } from './types';

export default function StatutBadge({ statut, label }: { statut: CommandeStatut; label: string }) {
    return <span className={`commandes-statut commandes-statut--${statut}`}>{label}</span>;
}

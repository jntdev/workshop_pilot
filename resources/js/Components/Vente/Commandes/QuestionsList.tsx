import { useState } from 'react';
import { apiDelete, apiPost } from '@/utils/api';
import EtatChargement from './EtatChargement';
import { useChargement } from './useChargement';
import { formatDateParis, formatLangue, messageErreur } from './format';
import type { NonConfigure, Pagination, Question } from './types';

interface ListeQuestions {
    configured: true;
    questions: Question[];
    pagination: Pagination;
}

type Filtre = 'non_traitees' | 'toutes';

export default function QuestionsList() {
    const [filtre, setFiltre] = useState<Filtre>('non_traitees');
    const [page, setPage] = useState(1);
    const [erreurAction, setErreurAction] = useState<string | null>(null);
    const [enCours, setEnCours] = useState<number | 'tout' | null>(null);

    const { donnees, isLoading, erreur, recharger } = useChargement<ListeQuestions | NonConfigure>(
        `/api/commandes/questions?filtre=${filtre}&page=${page}`,
    );
    const liste = donnees?.configured ? donnees : null;

    const basculer = async (question: Question) => {
        setEnCours(question.id);
        setErreurAction(null);
        try {
            if (question.traitement) {
                await apiDelete(`/api/commandes/questions/${question.id}/traitement`);
            } else {
                await apiPost(`/api/commandes/questions/${question.id}/traitement`);
            }
            recharger();
        } catch (error) {
            setErreurAction(messageErreur(error, 'Impossible de mettre à jour la question.'));
        } finally {
            setEnCours(null);
        }
    };

    const toutTraiter = async () => {
        if (!confirm('Marquer toutes les questions restantes comme traitées ?')) {
            return;
        }
        setEnCours('tout');
        setErreurAction(null);
        try {
            await apiPost('/api/commandes/questions/traiter-tout');
            recharger();
        } catch (error) {
            setErreurAction(messageErreur(error, 'Impossible de marquer les questions.'));
        } finally {
            setEnCours(null);
        }
    };

    const choisirFiltre = (valeur: Filtre) => {
        setFiltre(valeur);
        setPage(1);
    };

    return (
        <div className="commandes-questions">
            <div className="commandes-list__toolbar">
                <div className="commandes-filtres" role="group" aria-label="Filtrer les questions">
                    <button type="button" className={`commandes-filtre ${filtre === 'non_traitees' ? 'commandes-filtre--active' : ''}`} onClick={() => choisirFiltre('non_traitees')}>
                        À traiter
                    </button>
                    <button type="button" className={`commandes-filtre ${filtre === 'toutes' ? 'commandes-filtre--active' : ''}`} onClick={() => choisirFiltre('toutes')}>
                        Toutes
                    </button>
                </div>
                {filtre === 'non_traitees' && liste && liste.pagination.total > 1 && (
                    <button type="button" className="commandes-btn commandes-btn--secondary" onClick={toutTraiter} disabled={enCours !== null}>
                        Tout marquer comme traité
                    </button>
                )}
            </div>

            {erreurAction && <div className="commandes-alerte">{erreurAction}</div>}

            <EtatChargement isLoading={isLoading && !liste} erreur={erreur} nonConfigure={donnees?.configured === false} onReessayer={recharger} />

            {liste && liste.questions.length === 0 && (
                <div className="commandes-etat">{filtre === 'non_traitees' ? 'Aucune question à traiter.' : 'Aucune question pour le moment.'}</div>
            )}

            {liste?.questions.map(question => (
                <article key={question.id} className={`commandes-question ${question.traitement ? 'commandes-question--traitee' : ''}`}>
                    <div className="commandes-question__entete">
                        <a href={question.lien} target="_blank" rel="noreferrer" className="commandes-question__velo">{question.velo}</a>
                        {question.prix && <span className="commandes-question__prix">{question.prix}</span>}
                        <span className="commandes-tag">{question.objet === 'commander' ? 'commande (ancien bouton)' : 'question'}</span>
                        {question.locale !== 'fr' && <span className="commandes-tag">{formatLangue(question.locale)}</span>}
                        {question.email_vente_non_parti && <span className="commandes-table__alerte" title="L'e-mail à la vente n'est pas parti">⚠</span>}
                        <span className="commandes-question__date">{formatDateParis(question.created_at)}</span>
                    </div>
                    {question.message && <p className="commandes-question__message">{question.message}</p>}
                    <p className="commandes-question__contact">
                        {question.email && <a href={`mailto:${question.email}`}>{question.email}</a>}
                        {question.email && question.telephone && ' · '}
                        {question.telephone && <a href={`tel:${question.telephone}`}>{question.telephone}</a>}
                        <span className="commandes-question__immat"> · {question.immat}</span>
                    </p>
                    <div className="commandes-question__actions">
                        {question.traitement && (
                            <span className="commandes-question__traitee">
                                Traitée le {formatDateParis(question.traitement.traitee_le)}{question.traitement.par ? ` par ${question.traitement.par}` : ''}
                            </span>
                        )}
                        <button type="button" className="commandes-btn commandes-btn--secondary" onClick={() => basculer(question)} disabled={enCours !== null}>
                            {question.traitement ? 'Remettre à traiter' : 'Marquer comme traitée'}
                        </button>
                    </div>
                </article>
            ))}

            {liste && liste.pagination.last_page > 1 && (
                <div className="commandes-pagination">
                    <button type="button" className="commandes-btn commandes-btn--secondary" disabled={page <= 1} onClick={() => setPage(p => p - 1)}>Précédentes</button>
                    <span>Page {liste.pagination.current_page} / {liste.pagination.last_page}</span>
                    <button type="button" className="commandes-btn commandes-btn--secondary" disabled={page >= liste.pagination.last_page} onClick={() => setPage(p => p + 1)}>Suivantes</button>
                </div>
            )}
        </div>
    );
}

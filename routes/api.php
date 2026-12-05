<?php

use App\Http\Controllers\Api\AgendaController;
use App\Http\Controllers\Api\AgendaEventController;
use App\Http\Controllers\Api\AgendaRescheduleController;
use App\Http\Controllers\Api\Ai\AiLogController;
use App\Http\Controllers\Api\Ai\AiQuoteController;
use App\Http\Controllers\Api\Ai\AiReservationController;
use App\Http\Controllers\Api\ArticleCategoryController;
use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\ArticleSubcategoryController;
use App\Http\Controllers\Api\Assistant\AssistantReadController;
use App\Http\Controllers\Api\AssistantActionController;
use App\Http\Controllers\Api\AssistantChatController;
use App\Http\Controllers\Api\AssistantJournalController;
use App\Http\Controllers\Api\AssistantProposeController;
use App\Http\Controllers\Api\AssistantRelayController;
use App\Http\Controllers\Api\AtelierController;
use App\Http\Controllers\Api\BikeCategoryController;
use App\Http\Controllers\Api\BikeController;
use App\Http\Controllers\Api\BikeMaintenanceLogController;
use App\Http\Controllers\Api\BikeSizeController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CatalogueSyncController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\CommandeController;
use App\Http\Controllers\Api\CommandePaiementController;
use App\Http\Controllers\Api\ContractController;
use App\Http\Controllers\Api\DemandeRecontactController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\MessageCategoryController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\OrderLineController;
use App\Http\Controllers\Api\PanierController;
use App\Http\Controllers\Api\PhotoController;
use App\Http\Controllers\Api\QuoteAppointmentController;
use App\Http\Controllers\Api\QuoteCommentController;
use App\Http\Controllers\Api\QuoteController;
use App\Http\Controllers\Api\QuotePaymentController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\StockMovementController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\UploadTokenController;
use App\Http\Controllers\Api\WebsiteClicksController;
use App\Http\Controllers\Api\WebsiteVisitsController;
use Illuminate\Support\Facades\Route;

// Health check endpoint (sans auth) pour warmup serveur mutualisé
Route::get('/health', fn () => response()->json(['status' => 'ok']));

// API AI : accès par jeton (AI_API_TOKEN), sans suppression ni facturation.
Route::prefix('ai')->middleware('ai.token')->group(function () {
    // Clients
    Route::get('/clients', [ClientController::class, 'index']);
    Route::get('/clients/{id}', [ClientController::class, 'show']);
    Route::post('/clients', [ClientController::class, 'store']);
    Route::put('/clients/{id}', [ClientController::class, 'update']);

    // Devis
    Route::get('/quotes', [AiQuoteController::class, 'index']);
    Route::post('/quotes', [AiQuoteController::class, 'storeSimple']);
    Route::get('/quotes/{quote}', [AiQuoteController::class, 'show']);
    Route::get('/quotes/{quote}/tasks', [AiQuoteController::class, 'tasks']);
    Route::patch('/quotes/{quote}/status', [AiQuoteController::class, 'updateStatus']);
    // Lignes d'un devis : ajout et modification (pas de suppression), tarifs et totaux recalculés côté serveur
    Route::post('/quotes/{quote}/lines', [AiQuoteController::class, 'storeLines']);
    Route::patch('/quotes/{quote}/lines/{line}', [AiQuoteController::class, 'updateLine'])->scopeBindings();
    Route::get('/quotes/{quote}/comments', [QuoteCommentController::class, 'index']);
    Route::post('/quotes/{quote}/comments', [QuoteCommentController::class, 'store']);

    // Locations (lecture seule) : réservations par client, période ou statut, et détail d'une réservation
    Route::get('/reservations', [AiReservationController::class, 'index']);
    Route::get('/reservations/{id}', [AiReservationController::class, 'show']);

    // Journaux de l'application (lecture seule) : erreurs, avertissements et appels à l'API AI, du plus récent au plus ancien
    Route::get('/logs', AiLogController::class);

    // Statistiques du site public (lecture seule) : les mêmes chiffres que l'onglet « Visites du site » du tableau de bord
    Route::get('/website/visits', WebsiteVisitsController::class);
    Route::get('/website/clicks', WebsiteClicksController::class);

    // Agenda
    Route::get('/agenda/items', [AgendaController::class, 'items']);
    Route::post('/agenda/reschedule', AgendaRescheduleController::class);
    Route::get('/quote-appointments/unscheduled', [QuoteAppointmentController::class, 'unscheduled']);
    Route::post('/quotes/{quote}/appointments', [QuoteAppointmentController::class, 'store']);
    Route::put('/quote-appointments/{appointment}', [QuoteAppointmentController::class, 'update']);
    Route::patch('/quote-appointments/{appointment}/flags', [QuoteAppointmentController::class, 'updateFlags']);
    Route::post('/agenda-events', [AgendaEventController::class, 'store']);
    Route::put('/agenda-events/{agendaEvent}', [AgendaEventController::class, 'update']);
    Route::patch('/agenda-events/{agendaEvent}/flags', [AgendaEventController::class, 'updateFlags']);

    // Stock : articles (prix en centimes), référentiels et mouvements, sans suppression
    Route::get('/articles', [ArticleController::class, 'index']);
    Route::get('/articles/search', [ArticleController::class, 'search']);
    Route::get('/articles/{id}', [ArticleController::class, 'show']);
    Route::post('/articles', [ArticleController::class, 'store']);
    Route::put('/articles/{id}', [ArticleController::class, 'update']);
    Route::get('/article-categories', [ArticleCategoryController::class, 'index']);
    Route::post('/article-categories', [ArticleCategoryController::class, 'store']);
    Route::post('/article-subcategories', [ArticleSubcategoryController::class, 'store']);
    Route::get('/brands', [BrandController::class, 'index']);
    Route::post('/brands', [BrandController::class, 'store']);
    Route::get('/suppliers', [SupplierController::class, 'index']);
    Route::post('/suppliers', [SupplierController::class, 'store']);
    Route::get('/articles/{article}/stock-movements', [StockMovementController::class, 'index']);
    Route::post('/articles/{article}/stock-movements', [StockMovementController::class, 'store']);
});

// Assistant de l'atelier : lecture seule, jeton dédié (ASSISTANT_READ_TOKEN), uniquement des GET.
Route::prefix('assistant-read')->middleware('assistant.token:read')->group(function () {
    Route::get('/clients', [AssistantReadController::class, 'clients']);
    Route::get('/clients/{id}', [AssistantReadController::class, 'client'])->whereNumber('id');
    Route::get('/quotes', [AssistantReadController::class, 'quotes']);
    Route::get('/quotes/{id}', [AssistantReadController::class, 'quote'])->whereNumber('id');
    Route::get('/agenda', [AssistantReadController::class, 'agenda']);
    Route::get('/articles', [AssistantReadController::class, 'articles']);
    Route::get('/order-lines', [AssistantReadController::class, 'orderLines']);
});

// Assistant de l'atelier : propositions d'actions, jeton dédié (ASSISTANT_PROPOSE_TOKEN).
// Ne modifie aucune donnée du workshop : l'utilisateur confirme dans la fenêtre de chat.
Route::prefix('assistant-propose')->middleware('assistant.token:propose')->group(function () {
    Route::post('/actions', AssistantProposeController::class)->middleware('throttle:60,1');
});

// Assistant de l'atelier : relais du Mac (relève les questions, renvoie les réponses), jeton ASSISTANT_RELAY_TOKEN.
Route::prefix('assistant-relay')->middleware('assistant.token:relay')->group(function () {
    Route::post('/claim', [AssistantRelayController::class, 'claim']);
    Route::post('/messages/{message}/answer', [AssistantRelayController::class, 'answer']);
    Route::post('/messages/{message}/fail', [AssistantRelayController::class, 'fail']);
});

Route::middleware(['web', 'auth'])->group(function () {
    // Assistant de l'atelier (fenêtre de chat)
    Route::get('/assistant/status', [AssistantChatController::class, 'status']);
    Route::get('/assistant/journal', AssistantJournalController::class);
    Route::get('/assistant/messages', [AssistantChatController::class, 'index']);
    Route::post('/assistant/messages', [AssistantChatController::class, 'store'])->middleware('throttle:30,1');
    Route::get('/assistant/messages/{message}', [AssistantChatController::class, 'show']);
    Route::post('/assistant/actions/{assistantAction}/confirm', [AssistantActionController::class, 'confirm'])->middleware('throttle:30,1');
    Route::post('/assistant/actions/{assistantAction}/cancel', [AssistantActionController::class, 'cancel'])->middleware('throttle:30,1');
    Route::post('/assistant/actions/{assistantAction}/undo', [AssistantActionController::class, 'undo'])->middleware('throttle:30,1');

    // Dashboard API routes
    Route::post('/dashboard/kpis/rebuild', [AtelierController::class, 'rebuildAllKpis']);
    Route::get('/dashboard/payments-history', [AtelierController::class, 'paymentsHistory']);
    Route::get('/dashboard/website-visits', WebsiteVisitsController::class);
    Route::get('/dashboard/website-clicks', WebsiteClicksController::class);

    // Commandes web : demandes de commande, questions et paniers du site public (connexion `tracking`)
    Route::get('/commandes', [CommandeController::class, 'index']);
    Route::get('/commandes/compteurs', [CommandeController::class, 'compteurs']);
    Route::get('/commandes/questions', [DemandeRecontactController::class, 'index']);
    Route::post('/commandes/questions/traiter-tout', [DemandeRecontactController::class, 'traiterTout']);
    Route::post('/commandes/questions/{demande}/traitement', [DemandeRecontactController::class, 'traiter'])->whereNumber('demande');
    Route::delete('/commandes/questions/{demande}/traitement', [DemandeRecontactController::class, 'annulerTraitement'])->whereNumber('demande');
    Route::get('/commandes/paniers', [PanierController::class, 'index']);
    Route::get('/commandes/{commande}', [CommandeController::class, 'show'])->whereNumber('commande');
    Route::put('/commandes/{commande}/statut', [CommandeController::class, 'changerStatut'])->whereNumber('commande');
    Route::put('/commandes/{commande}/suivi', [CommandeController::class, 'mettreAJourSuivi'])->whereNumber('commande');
    Route::put('/commandes/{commande}/couts', [CommandeController::class, 'mettreAJourCouts'])->whereNumber('commande');
    Route::post('/commandes/{commande}/facture', [CommandeController::class, 'emettreFacture'])->whereNumber('commande');
    Route::post('/commandes/{commande}/facture/depot', [CommandeController::class, 'deposerFacture'])->whereNumber('commande');
    Route::put('/commandes/{commande}/reception', [CommandeController::class, 'mettreAJourReception'])->whereNumber('commande');
    Route::post('/commandes/{commande}/paiements', [CommandePaiementController::class, 'store'])->whereNumber('commande');
    Route::delete('/commandes/{commande}/paiements/{paiement}', [CommandePaiementController::class, 'destroy'])->whereNumber('commande');

    // Atelier API routes
    Route::get('/atelier/stats', [AtelierController::class, 'stats']);
    Route::post('/atelier/stats/rebuild', [AtelierController::class, 'rebuildStats']);
    Route::get('/atelier/invoices', [AtelierController::class, 'invoices']);
    Route::get('/atelier/clients/search', [AtelierController::class, 'searchClients']);

    // Clients API routes
    Route::get('/clients', [ClientController::class, 'index']);
    Route::get('/clients/{id}', [ClientController::class, 'show']);
    Route::post('/clients', [ClientController::class, 'store']);
    Route::put('/clients/{id}', [ClientController::class, 'update']);
    Route::delete('/clients/{id}', [ClientController::class, 'destroy']);

    // Quotes API routes
    Route::get('/quotes/order-lines', [OrderLineController::class, 'index']);
    Route::patch('/quote-lines/{quoteLine}/order-status', [OrderLineController::class, 'updateOrderStatus']);
    Route::get('/quotes/{quote}', [QuoteController::class, 'show']);
    Route::get('/quotes/{quote}/tasks', [QuoteController::class, 'tasks']);
    Route::get('/quotes/{quote}/planning-summary', [QuoteController::class, 'planningSummary']);
    Route::post('/quotes', [QuoteController::class, 'store']);
    Route::put('/quotes/{quote}', [QuoteController::class, 'update']);
    Route::delete('/quotes/{quote}', [QuoteController::class, 'destroy']);
    Route::patch('/quotes/{quote}/status', [QuoteController::class, 'updateStatus']);
    Route::patch('/quotes/{quote}/archive', [QuoteController::class, 'toggleArchive']);
    Route::post('/quotes/{quote}/convert-to-invoice', [QuoteController::class, 'convertToInvoice']);
    Route::patch('/quotes/{quote}/actual-time', [QuoteController::class, 'updateActualTime']);
    Route::patch('/quotes/{quote}/client-notified', [QuoteController::class, 'updateClientNotified']);
    Route::patch('/quotes/{quote}/work-completed-notified', [QuoteController::class, 'updateWorkCompletedNotified']);
    Route::post('/quotes/{quote}/send-email', [QuoteController::class, 'sendEmail']);
    Route::post('/quotes/calculate-line', [QuoteController::class, 'calculateLine']);
    Route::post('/quotes/calculate-totals', [QuoteController::class, 'calculateTotals']);

    // Quote comments API routes
    Route::get('/quotes/{quote}/comments', [QuoteCommentController::class, 'index']);
    Route::post('/quotes/{quote}/comments', [QuoteCommentController::class, 'store']);
    Route::patch('/quotes/{quote}/comments/resolve', [QuoteCommentController::class, 'resolve']);
    Route::patch('/quotes/{quote}/comments/reopen', [QuoteCommentController::class, 'reopen']);
    Route::delete('/quote-comments/{comment}', [QuoteCommentController::class, 'destroy']);

    // Quote payments API routes
    Route::get('/quotes/{quote}/payments', [QuotePaymentController::class, 'index']);
    Route::post('/quotes/{quote}/payments', [QuotePaymentController::class, 'store']);
    Route::delete('/quote-payments/{payment}', [QuotePaymentController::class, 'destroy']);

    // Quote appointments (agenda atelier) API routes
    Route::get('/quote-appointments', [QuoteAppointmentController::class, 'index']);
    Route::get('/quote-appointments/unscheduled', [QuoteAppointmentController::class, 'unscheduled']);
    Route::post('/quotes/{quote}/appointments', [QuoteAppointmentController::class, 'store']);
    Route::put('/quote-appointments/{appointment}', [QuoteAppointmentController::class, 'update']);
    Route::patch('/quote-appointments/{appointment}/flags', [QuoteAppointmentController::class, 'updateFlags']);
    Route::delete('/quote-appointments/{appointment}', [QuoteAppointmentController::class, 'destroy']);

    // Agenda events (créneaux libres, sans devis) API routes
    Route::post('/agenda-events', [AgendaEventController::class, 'store']);
    Route::put('/agenda-events/{agendaEvent}', [AgendaEventController::class, 'update']);
    Route::patch('/agenda-events/{agendaEvent}/flags', [AgendaEventController::class, 'updateFlags']);
    Route::delete('/agenda-events/{agendaEvent}', [AgendaEventController::class, 'destroy']);

    // Agenda items (vue fusionnée devis + événements libres)
    Route::get('/agenda/items', [AgendaController::class, 'items']);
    Route::post('/agenda/reschedule', AgendaRescheduleController::class);

    // Reservations API routes
    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::get('/reservations/{id}', [ReservationController::class, 'show']);
    Route::post('/reservations', [ReservationController::class, 'store']);
    Route::put('/reservations/{id}', [ReservationController::class, 'update']);
    Route::delete('/reservations/{id}', [ReservationController::class, 'destroy']);
    Route::post('/reservations/{id}/send-acompte-email', [ReservationController::class, 'sendAcompteEmail']);
    Route::post('/reservations/send-acompte-email', [ReservationController::class, 'sendAcompteEmailDirect']);
    Route::post('/reservations/{reservation}/contract', [ContractController::class, 'generate']);
    Route::get('/reservations/{reservation}/contract', [ContractController::class, 'status']);
    Route::get('/reservations/{reservation}/contract/preview', [ContractController::class, 'preview']);

    // Location API routes
    Route::get('/location/version', [LocationController::class, 'version']);
    Route::get('/location/full', [LocationController::class, 'full']);
    Route::get('/location/planning', [LocationController::class, 'planning']);

    // Bikes API routes
    Route::get('/bikes', [BikeController::class, 'index']);
    Route::post('/bikes', [BikeController::class, 'store']);
    Route::get('/bike-models', [BikeController::class, 'indexModels']);
    Route::post('/bike-models', [BikeController::class, 'storeModel']);
    Route::post('/bikes/reorder', [BikeController::class, 'reorder']);
    Route::get('/bikes/maintenance/order-lines', [BikeMaintenanceLogController::class, 'orderLines']);
    Route::patch('/bikes/maintenance/{log}/order-status', [BikeMaintenanceLogController::class, 'updateOrderStatus']);
    Route::put('/bikes/{id}', [BikeController::class, 'update']);
    Route::delete('/bikes/{id}', [BikeController::class, 'destroy']);
    Route::post('/bikes/{bike}/maintenance', [BikeMaintenanceLogController::class, 'store']);
    Route::put('/bikes/{bike}/maintenance/{log}', [BikeMaintenanceLogController::class, 'update']);
    Route::delete('/bikes/{bike}/maintenance/{log}', [BikeMaintenanceLogController::class, 'destroy']);

    // Bike Categories API routes
    Route::get('/bike-categories', [BikeCategoryController::class, 'index']);
    Route::post('/bike-categories', [BikeCategoryController::class, 'store']);
    Route::post('/bike-categories/reorder', [BikeCategoryController::class, 'reorder']);
    Route::put('/bike-categories/{id}', [BikeCategoryController::class, 'update']);
    Route::delete('/bike-categories/{id}', [BikeCategoryController::class, 'destroy']);

    // Bike Sizes API routes
    Route::get('/bike-sizes', [BikeSizeController::class, 'index']);
    Route::post('/bike-sizes', [BikeSizeController::class, 'store']);
    Route::put('/bike-sizes/{id}', [BikeSizeController::class, 'update']);
    Route::delete('/bike-sizes/{id}', [BikeSizeController::class, 'destroy']);

    // Message categories API routes
    Route::get('/message-categories', [MessageCategoryController::class, 'index']);
    Route::post('/message-categories', [MessageCategoryController::class, 'store']);
    Route::put('/message-categories/{messageCategory}', [MessageCategoryController::class, 'update']);
    Route::delete('/message-categories/{messageCategory}', [MessageCategoryController::class, 'destroy']);
    Route::post('/message-categories/reorder', [MessageCategoryController::class, 'reorder']);

    // Messages API routes
    Route::get('/messages', [MessageController::class, 'index']);
    Route::get('/messages/unread-count', [MessageController::class, 'unreadCount']);
    Route::post('/messages', [MessageController::class, 'store']);
    Route::get('/messages/{message}', [MessageController::class, 'show']);
    Route::patch('/messages/{message}/read', [MessageController::class, 'markAsRead']);
    Route::patch('/messages/{message}/resolve', [MessageController::class, 'markAsResolved']);
    Route::patch('/messages/{message}/reopen', [MessageController::class, 'reopen']);
    Route::patch('/messages/{message}/category', [MessageController::class, 'updateCategory']);
    Route::delete('/messages/{message}', [MessageController::class, 'destroy']);
    Route::post('/messages/{message}/replies', [MessageController::class, 'storeReply']);
    Route::patch('/replies/{reply}/read', [MessageController::class, 'markReplyAsRead']);
    Route::put('/replies/{reply}', [MessageController::class, 'updateReply']);
    Route::delete('/replies/{reply}', [MessageController::class, 'destroyReply']);

    // Upload tokens API routes
    Route::post('/upload-tokens', [UploadTokenController::class, 'store']);
    Route::get('/upload-tokens/{token}/photos', [UploadTokenController::class, 'photos']);

    // Photos API routes
    Route::delete('/photos/{id}', [PhotoController::class, 'destroy']);

    // Catalogue — Brands API routes
    Route::get('/brands', [\App\Http\Controllers\Api\BrandController::class, 'index']);
    Route::post('/brands', [\App\Http\Controllers\Api\BrandController::class, 'store']);
    Route::put('/brands/{brand}', [\App\Http\Controllers\Api\BrandController::class, 'update']);
    Route::delete('/brands/{brand}', [\App\Http\Controllers\Api\BrandController::class, 'destroy']);

    // Catalogue — Suppliers API routes
    Route::get('/suppliers', [\App\Http\Controllers\Api\SupplierController::class, 'index']);
    Route::post('/suppliers', [\App\Http\Controllers\Api\SupplierController::class, 'store']);
    Route::put('/suppliers/{supplier}', [\App\Http\Controllers\Api\SupplierController::class, 'update']);
    Route::delete('/suppliers/{supplier}', [\App\Http\Controllers\Api\SupplierController::class, 'destroy']);

    // Catalogue — Article Categories API routes (statics before {id})
    Route::get('/article-categories', [ArticleCategoryController::class, 'index']);
    Route::post('/article-categories', [ArticleCategoryController::class, 'store']);
    Route::post('/article-categories/reorder', [ArticleCategoryController::class, 'reorder']);
    Route::put('/article-categories/{id}', [ArticleCategoryController::class, 'update']);
    Route::delete('/article-categories/{id}', [ArticleCategoryController::class, 'destroy']);

    // Catalogue — Article Subcategories API routes
    Route::post('/article-subcategories', [ArticleSubcategoryController::class, 'store']);
    Route::post('/article-subcategories/reorder', [ArticleSubcategoryController::class, 'reorder']);
    Route::get('/article-subcategories/{id}/filter-options', [ArticleController::class, 'filterOptions']);
    Route::put('/article-subcategories/{id}', [ArticleSubcategoryController::class, 'update']);
    Route::delete('/article-subcategories/{id}', [ArticleSubcategoryController::class, 'destroy']);

    // Catalogue — Articles API routes (search before {id})
    Route::get('/articles/search', [ArticleController::class, 'search']);
    Route::post('/articles/upload-photo', [ArticleController::class, 'uploadPhoto']);
    Route::get('/articles', [ArticleController::class, 'index']);
    Route::post('/articles', [ArticleController::class, 'store']);
    Route::get('/articles/{id}', [ArticleController::class, 'show']);
    Route::put('/articles/{id}', [ArticleController::class, 'update']);
    Route::delete('/articles/{id}', [ArticleController::class, 'destroy']);

    // Stock movements API routes
    Route::get('/articles/{article}/stock-movements', [StockMovementController::class, 'index']);
    Route::post('/articles/{article}/stock-movements', [StockMovementController::class, 'store']);
    Route::delete('/stock-movements/{id}', [StockMovementController::class, 'destroy']);

    // Caisse — Sale API routes (lookup-article et recent avant {sale})
    Route::get('/sales/lookup-article', [SaleController::class, 'lookupArticle']);
    Route::get('/sales/recent', [SaleController::class, 'recent']);
    Route::post('/sales', [SaleController::class, 'store']);
    Route::get('/sales/{sale}', [SaleController::class, 'show']);
    Route::post('/sales/{sale}/lines', [SaleController::class, 'addLine']);
    Route::put('/sales/{sale}/lines/{line}', [SaleController::class, 'updateLine']);
    Route::delete('/sales/{sale}/lines/{line}', [SaleController::class, 'removeLine']);
    Route::post('/sales/{sale}/complete', [SaleController::class, 'complete']);
    Route::post('/sales/{sale}/cancel', [SaleController::class, 'cancel']);

    // Inventaire — scan mobile (feature 27)
    Route::get('/inventory/lookup-barcode', [InventoryController::class, 'lookupBarcode']);
    Route::post('/inventory/articles', [InventoryController::class, 'storeArticle']);

    // Catalogue — Synchronisation CGN via FTP (feature 28)
    Route::post('/catalogue/sync-cgn', [CatalogueSyncController::class, 'syncCgn']);
});

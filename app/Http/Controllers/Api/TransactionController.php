<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\StoreTransactionRequest;
use App\Http\Requests\Transaction\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * TransactionController — CRUD complet des transactions
 *
 * Endpoints :
 *  GET    /api/transactions         → Liste avec filtres + pagination
 *  POST   /api/transactions         → Creer une transaction
 *  GET    /api/transactions/{id}    → Detail d une transaction
 *  PUT    /api/transactions/{id}    → Modifier une transaction
 *  DELETE /api/transactions/{id}    → Supprimer une transaction
 *
 * Filtres disponibles sur GET /api/transactions :
 *  ?type=expense|income             → Filtrer par type
 *  ?category_id=3                   → Filtrer par categorie
 *  ?period=this_week|this_month|last_month|custom
 *  ?from=2025-01-01&to=2025-01-31   → Periode personnalisee (avec period=custom)
 *  ?search=restaurant               → Recherche dans titre/note
 *  ?per_page=20                     → Nombre de resultats par page (defaut 20)
 *
 * Securite :
 *  Toutes les routes passent par auth:sanctum.
 *  Chaque utilisateur ne voit QUE ses propres transactions.
 *  La methode authorize() verifie que la transaction appartient a l user.
 */
class TransactionController extends Controller
{
    // ─────────────────────────────────────────
    // GET /api/transactions
    // ─────────────────────────────────────────

    /**
     * Liste toutes les transactions de l utilisateur connecte.
     * Supporte les filtres et la pagination.
     *
     * Exemple d appel Flutter :
     *  GET /api/transactions?type=expense&period=this_month&per_page=20
     *
     * Reponse paginee :
     * {
     *   "data": [ ...TransactionResource... ],
     *   "meta": { "current_page": 1, "total": 45, "per_page": 20 },
     *   "links": { "next": "...", "prev": null }
     * }
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user  = $request->user();
        $query = Transaction::forUser($user->id)
                             ->with('category') // eager loading : evite N+1 queries
                             ->orderBy('transaction_date', 'desc')
                             ->orderBy('created_at', 'desc');

        // ── Filtre par type (expense | income) ──────────────────
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // ── Filtre par categorie ─────────────────────────────────
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // ── Filtre par periode ───────────────────────────────────
        // Les dates sont calculees cote serveur pour eviter les erreurs de timezone
        $period = $request->input('period', 'this_month');

        switch ($period) {
            case 'today':
                $query->whereDate('transaction_date', today());
                break;

            case 'this_week':
                // Du lundi au dimanche de la semaine courante
                $query->whereBetween('transaction_date', [
                    now()->startOfWeek()->toDateString(),
                    now()->endOfWeek()->toDateString(),
                ]);
                break;

            case 'this_month':
                $query->whereMonth('transaction_date', now()->month)
                      ->whereYear('transaction_date',  now()->year);
                break;

            case 'last_month':
                $lastMonth = now()->subMonth();
                $query->whereMonth('transaction_date', $lastMonth->month)
                      ->whereYear('transaction_date',  $lastMonth->year);
                break;

            case 'last_3_months':
                $query->where('transaction_date', '>=', now()->subMonths(3)->toDateString());
                break;

            case 'this_year':
                $query->whereYear('transaction_date', now()->year);
                break;

            case 'custom':
                // Periode personnalisee : requiert ?from= et ?to=
                if ($request->filled('from') && $request->filled('to')) {
                    $query->whereBetween('transaction_date', [
                        $request->from,
                        $request->to,
                    ]);
                }
                break;

            case 'all':
                // Aucun filtre de periode
                break;
        }

        // ── Recherche textuelle ──────────────────────────────────
        if ($request->filled('search')) {
            $query->search($request->search);
        }

        // ── Pagination ───────────────────────────────────────────
        // Per_page est limite a 100 pour eviter les requetes trop lourdes
        $perPage = min((int) $request->input('per_page', 20), 100);

        return TransactionResource::collection(
            $query->paginate($perPage)
        );
    }

    // ─────────────────────────────────────────
    // POST /api/transactions
    // ─────────────────────────────────────────

    /**
     * Cree une nouvelle transaction.
     *
     * Body JSON attendu :
     * {
     *   "type": "expense",
     *   "amount": 5000,
     *   "title": "Courses supermarche",
     *   "category_id": 1,
     *   "transaction_date": "2025-01-15",
     *   "note": "Courses du weekend",   // optionnel
     *   "currency": "FCFA"              // optionnel, defaut FCFA
     * }
     *
     * Reponse 201 Created.
     */
    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $transaction = Transaction::create([
            ...$request->validated(),
            'user_id'  => $request->user()->id,
            'currency' => $request->input('currency', $request->user()->currency),
        ]);

        // Charger la categorie pour l inclure dans la reponse
        $transaction->load('category');

        return response()->json([
            'message'     => 'Transaction creee avec succes',
            'transaction' => new TransactionResource($transaction),
        ], 201);
    }

    // ─────────────────────────────────────────
    // GET /api/transactions/{id}
    // ─────────────────────────────────────────

    /**
     * Retourne le detail d une transaction.
     * Verifie que la transaction appartient a l utilisateur connecte.
     *
     * Reponse 200 OK ou 403 Forbidden ou 404 Not Found.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $transaction = Transaction::forUser($request->user()->id)
                                   ->with('category')
                                   ->findOrFail($id); // 404 si non trouve

        return response()->json([
            'transaction' => new TransactionResource($transaction),
        ]);
    }

    // ─────────────────────────────────────────
    // PUT /api/transactions/{id}
    // ─────────────────────────────────────────

    /**
     * Modifie une transaction existante.
     * Seuls les champs envoyes sont modifies (PATCH semantics).
     *
     * On verifie que la transaction appartient a l utilisateur
     * avant toute modification.
     */
    public function update(UpdateTransactionRequest $request, int $id): JsonResponse
    {
        $transaction = Transaction::forUser($request->user()->id)
                                   ->findOrFail($id);

        $transaction->update($request->validated());
        $transaction->load('category');

        return response()->json([
            'message'     => 'Transaction mise a jour',
            'transaction' => new TransactionResource($transaction),
        ]);
    }

    // ─────────────────────────────────────────
    // DELETE /api/transactions/{id}
    // ─────────────────────────────────────────

    /**
     * Supprime une transaction.
     * Retourne 204 No Content (standard REST pour les suppressions).
     *
     * Note : pas de soft delete ici, la suppression est definitive.
     * Si besoin de "corbeille", ajouter SoftDeletes au modele.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $transaction = Transaction::forUser($request->user()->id)
                                   ->findOrFail($id);

        $transaction->delete();

        return response()->json([
            'message' => 'Transaction supprimee avec succes',
        ], 200);
    }
}

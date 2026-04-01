<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Budget\StoreBudgetRequest;
use App\Http\Resources\BudgetResource;
use App\Models\Budget;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * BudgetController — Gestion des budgets mensuels
 *
 * Endpoints :
 *  GET    /api/budgets              → Liste des budgets d un mois avec avancement
 *  POST   /api/budgets              → Creer ou mettre a jour un budget
 *  GET    /api/budgets/{id}         → Detail d un budget avec avancement
 *  PUT    /api/budgets/{id}         → Modifier le montant d un budget
 *  DELETE /api/budgets/{id}         → Supprimer un budget
 *
 * Logique d avancement :
 *  Pour chaque budget, on calcule dynamiquement :
 *   - spent    : total des depenses du mois dans la categorie
 *   - remaining: amount - spent
 *   - percent  : (spent / amount) * 100
 *   - status   : 'ok' | 'warning' (>= 80%) | 'exceeded' (>= 100%)
 *
 * Ces donnees sont injectees sur l objet avant de le passer a BudgetResource.
 */
class BudgetController extends Controller
{
    // ─────────────────────────────────────────
    // GET /api/budgets?month=1&year=2025
    // ─────────────────────────────────────────

    /**
     * Liste les budgets du mois avec leur avancement.
     *
     * Parametres :
     *  ?month=1   → mois (defaut : mois courant)
     *  ?year=2025 → annee (defaut : annee courante)
     *
     * Reponse :
     * {
     *   "data": [
     *     {
     *       "id": 1,
     *       "amount": 50000,
     *       "month": 1,
     *       "year": 2025,
     *       "category": { "id": 1, "name": "Alimentation", ... },
     *       "spent": 32000,
     *       "remaining": 18000,
     *       "percent": 64,
     *       "status": "ok"
     *     }
     *   ],
     *   "summary": {
     *     "total_budget": 150000,
     *     "total_spent": 95000,
     *     "total_remaining": 55000,
     *     "global_percent": 63
     *   }
     * }
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $month  = (int) $request->input('month', now()->month);
        $year   = (int) $request->input('year',  now()->year);

        // Recupere les budgets du mois avec leur categorie
        $budgets = Budget::where('user_id', $userId)
                         ->forMonth($month, $year)
                         ->with('category')
                         ->get();

        // Calcule l avancement de chaque budget
        $budgets = $budgets->map(function ($budget) use ($userId, $month, $year) {
            return $this->enrichBudgetWithProgress($budget, $userId, $month, $year);
        });

        // Resume global : utile pour la carte de solde sur le Dashboard
        $totalBudget    = $budgets->sum('amount');
        $totalSpent     = $budgets->sum('spent');
        $totalRemaining = $totalBudget - $totalSpent;
        $globalPercent  = $totalBudget > 0
            ? round(($totalSpent / $totalBudget) * 100, 1)
            : 0;

        return response()->json([
            'data'    => BudgetResource::collection($budgets),
            'summary' => [
                'total_budget'    => $totalBudget,
                'total_spent'     => $totalSpent,
                'total_remaining' => $totalRemaining,
                'global_percent'  => $globalPercent,
                'month'           => $month,
                'year'            => $year,
            ],
        ]);
    }

    // ─────────────────────────────────────────
    // POST /api/budgets
    // ─────────────────────────────────────────

    /**
     * Cree un budget ou le met a jour s il existe deja (upsert).
     *
     * Comportement upsert :
     *  Si un budget existe deja pour [user + category + month + year],
     *  on met a jour le montant au lieu de creer un doublon.
     *  Cela simplifie la logique cote Flutter.
     *
     * Body JSON :
     * {
     *   "amount": 50000,
     *   "month": 1,
     *   "year": 2025,
     *   "category_id": 1     // null ou absent = budget global
     * }
     */
    public function store(StoreBudgetRequest $request): JsonResponse
    {
        $userId = $request->user()->id;

        // updateOrCreate evite les erreurs de doublon
        // Premier tableau : criteres de recherche
        // Deuxieme tableau : valeurs a creer ou mettre a jour
        $budget = Budget::updateOrCreate(
            [
                'user_id'     => $userId,
                'category_id' => $request->input('category_id'),
                'month'       => $request->month,
                'year'        => $request->year,
            ],
            [
                'amount' => $request->amount,
            ]
        );

        $budget->load('category');
        $enriched = $this->enrichBudgetWithProgress(
            $budget, $userId, $request->month, $request->year
        );

        $statusCode = $budget->wasRecentlyCreated ? 201 : 200;
        $message    = $budget->wasRecentlyCreated ? 'Budget cree' : 'Budget mis a jour';

        return response()->json([
            'message' => $message,
            'budget'  => new BudgetResource($enriched),
        ], $statusCode);
    }

    // ─────────────────────────────────────────
    // GET /api/budgets/{id}
    // ─────────────────────────────────────────

    /**
     * Detail d un budget avec son avancement.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $budget = Budget::where('user_id', $request->user()->id)
                        ->with('category')
                        ->findOrFail($id);

        $enriched = $this->enrichBudgetWithProgress(
            $budget,
            $request->user()->id,
            $budget->month,
            $budget->year
        );

        return response()->json([
            'budget' => new BudgetResource($enriched),
        ]);
    }

    // ─────────────────────────────────────────
    // PUT /api/budgets/{id}
    // ─────────────────────────────────────────

    /**
     * Modifie le montant d un budget existant.
     */
    public function update(StoreBudgetRequest $request, int $id): JsonResponse
    {
        $budget = Budget::where('user_id', $request->user()->id)
                        ->findOrFail($id);

        $budget->update(['amount' => $request->amount]);
        $budget->load('category');

        $enriched = $this->enrichBudgetWithProgress(
            $budget,
            $request->user()->id,
            $budget->month,
            $budget->year
        );

        return response()->json([
            'message' => 'Budget mis a jour',
            'budget'  => new BudgetResource($enriched),
        ]);
    }

    // ─────────────────────────────────────────
    // DELETE /api/budgets/{id}
    // ─────────────────────────────────────────

    /**
     * Supprime un budget.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $budget = Budget::where('user_id', $request->user()->id)
                        ->findOrFail($id);

        $budget->delete();

        return response()->json([
            'message' => 'Budget supprime avec succes',
        ]);
    }

    // ─────────────────────────────────────────
    // METHODE PRIVEE : enrichissement
    // ─────────────────────────────────────────

    /**
     * Calcule et injecte les donnees d avancement sur un budget.
     *
     * Pour le budget global (category_id = null) :
     *  → on somme TOUTES les depenses du mois
     *
     * Pour un budget par categorie :
     *  → on somme uniquement les depenses de cette categorie
     *
     * Les proprietes sont injectees directement sur l objet Eloquent
     * pour etre accessibles dans BudgetResource via $this->resource->spent.
     *
     * @param Budget $budget
     * @param int $userId
     * @param int $month
     * @param int $year
     * @return Budget
     */
    private function enrichBudgetWithProgress(
        Budget $budget,
        int $userId,
        int $month,
        int $year
    ): Budget {
        // Construction de la requete de base
        $query = Transaction::forUser($userId)
                             ->expenses()
                             ->forMonth($month, $year);

        // Si budget par categorie, on filtre sur la categorie
        if ($budget->category_id !== null) {
            $query->forCategory($budget->category_id);
        }

        $spent     = (float) $query->sum('amount');
        $remaining = $budget->amount - $spent;
        $percent   = $budget->amount > 0
            ? round(($spent / $budget->amount) * 100, 1)
            : 0;

        // Statut visuel pour Flutter
        if ($percent >= 100) {
            $status = 'exceeded'; // Rouge
        } elseif ($percent >= 80) {
            $status = 'warning';  // Orange
        } else {
            $status = 'ok';       // Vert
        }

        // Injection dynamique sur l objet
        $budget->spent     = $spent;
        $budget->remaining = $remaining;
        $budget->percent   = $percent;
        $budget->status    = $status;
        return $budget;
    }
}

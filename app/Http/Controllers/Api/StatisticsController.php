<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class StatisticsController extends Controller
{
    //
}
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Budget;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * StatisticsController — Donnees analytiques et tableau de bord
 *
 * Endpoints :
 *  GET /api/dashboard               → Resume complet pour l ecran principal
 *  GET /api/statistics/overview     → Solde + totaux du mois
 *  GET /api/statistics/by-category  → Repartition des depenses par categorie
 *  GET /api/statistics/evolution    → Evolution du solde sur N mois
 *  GET /api/statistics/comparison   → Comparaison mois en mois
 *
 * Tous les calculs sont faits en SQL pour de meilleures performances.
 * On utilise DB::raw() et selectRaw() pour les agregations.
 *
 * Parametres communs :
 *  ?month=1    → mois cible (defaut : mois courant)
 *  ?year=2025  → annee cible (defaut : annee courante)
 */
class StatisticsController extends Controller
{
    // ─────────────────────────────────────────
    // GET /api/dashboard
    // ─────────────────────────────────────────

    /**
     * Tableau de bord principal — toutes les donnees en un seul appel.
     *
     * Regroupe : solde, resume, dernieres transactions, budget global.
     * Optimise pour minimiser le nombre d appels API depuis Flutter.
     *
     * Reponse :
     * {
     *   "balance": {
     *     "total_income": 250000,
     *     "total_expense": 142000,
     *     "net": 108000,
     *     "month": 1, "year": 2025
     *   },
     *   "today": { "expense": 5000, "income": 0 },
     *   "this_week": { "expense": 32000, "income": 0 },
     *   "recent_transactions": [ ...5 dernières... ],
     *   "budget_summary": { "total_budget": 150000, "total_spent": 142000, "percent": 94.7 },
     *   "top_categories": [ { "name": "Alimentation", "total": 45000, "percent": 31.7 }, ... ]
     * }
     */
    public function dashboard(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $month  = (int) $request->input('month', now()->month);
        $year   = (int) $request->input('year',  now()->year);

        // ── 1. Solde du mois ────────────────────────────────────
        $monthlyStats = Transaction::forUser($userId)
            ->forMonth($month, $year)
            ->selectRaw('
                SUM(CASE WHEN type = "income"  THEN amount ELSE 0 END) as total_income,
                SUM(CASE WHEN type = "expense" THEN amount ELSE 0 END) as total_expense
            ')
            ->first();

        $totalIncome  = (float) ($monthlyStats->total_income  ?? 0);
        $totalExpense = (float) ($monthlyStats->total_expense ?? 0);

        // ── 2. Depenses d aujourd hui ────────────────────────────
        $todayExpense = (float) Transaction::forUser($userId)
            ->expenses()
            ->whereDate('transaction_date', today())
            ->sum('amount');

        $todayIncome = (float) Transaction::forUser($userId)
            ->incomes()
            ->whereDate('transaction_date', today())
            ->sum('amount');

        // ── 3. Depenses de cette semaine ─────────────────────────
        $weekExpense = (float) Transaction::forUser($userId)
            ->expenses()
            ->whereBetween('transaction_date', [
                now()->startOfWeek()->toDateString(),
                now()->endOfWeek()->toDateString(),
            ])
            ->sum('amount');

        // ── 4. Dernieres transactions (5) ────────────────────────
        $recentTransactions = Transaction::forUser($userId)
            ->with('category')
            ->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // ── 5. Resume budget global du mois ─────────────────────
        $totalBudget = (float) Budget::where('user_id', $userId)
            ->forMonth($month, $year)
            ->sum('amount');

        $budgetPercent = $totalBudget > 0
            ? round(($totalExpense / $totalBudget) * 100, 1)
            : 0;

        // ── 6. Top 5 categories de depenses ─────────────────────
        $topCategories = Transaction::forUser($userId)
            ->expenses()
            ->forMonth($month, $year)
            ->join('categories', 'transactions.category_id', '=', 'categories.id')
            ->selectRaw('
                categories.id,
                categories.name,
                categories.icon,
                categories.color,
                SUM(transactions.amount) as total
            ')
            ->groupBy('categories.id', 'categories.name', 'categories.icon', 'categories.color')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(function ($item) use ($totalExpense) {
                return [
                    'id'      => $item->id,
                    'name'    => $item->name,
                    'icon'    => $item->icon,
                    'color'   => $item->color,
                    'total'   => (float) $item->total,
                    'percent' => $totalExpense > 0
                        ? round(($item->total / $totalExpense) * 100, 1)
                        : 0,
                ];
            });

        return response()->json([
            'balance' => [
                'total_income'  => $totalIncome,
                'total_expense' => $totalExpense,
                'net'           => $totalIncome - $totalExpense,
                'month'         => $month,
                'year'          => $year,
            ],
            'today' => [
                'expense' => $todayExpense,
                'income'  => $todayIncome,
            ],
            'this_week' => [
                'expense' => $weekExpense,
            ],
            'recent_transactions' => TransactionResource::collection($recentTransactions),
            'budget_summary'      => [
                'total_budget'    => $totalBudget,
                'total_spent'     => $totalExpense,
                'total_remaining' => $totalBudget - $totalExpense,
                'percent'         => $budgetPercent,
                'status'          => $budgetPercent >= 100 ? 'exceeded'
                                   : ($budgetPercent >= 80 ? 'warning' : 'ok'),
            ],
            'top_categories' => $topCategories,
        ]);
    }

    // ─────────────────────────────────────────
    // GET /api/statistics/overview
    // ─────────────────────────────────────────

    /**
     * Vue d ensemble : solde, total revenus, total depenses d un mois.
     *
     * Parametres :
     *  ?month=1&year=2025
     */
    public function overview(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $month  = (int) $request->input('month', now()->month);
        $year   = (int) $request->input('year',  now()->year);

        $stats = Transaction::forUser($userId)
            ->forMonth($month, $year)
            ->selectRaw('
                SUM(CASE WHEN type = "income"  THEN amount ELSE 0 END) as total_income,
                SUM(CASE WHEN type = "expense" THEN amount ELSE 0 END) as total_expense,
                COUNT(*) as transaction_count
            ')
            ->first();

        $totalIncome  = (float) ($stats->total_income  ?? 0);
        $totalExpense = (float) ($stats->total_expense ?? 0);

        return response()->json([
            'month'             => $month,
            'year'              => $year,
            'total_income'      => $totalIncome,
            'total_expense'     => $totalExpense,
            'net'               => $totalIncome - $totalExpense,
            'transaction_count' => (int) ($stats->transaction_count ?? 0),
            'savings_rate'      => $totalIncome > 0
                ? round((($totalIncome - $totalExpense) / $totalIncome) * 100, 1)
                : 0,
        ]);
    }

    // ─────────────────────────────────────────
    // GET /api/statistics/by-category
    // ─────────────────────────────────────────

    /**
     * Repartition des depenses par categorie pour un mois.
     * Donnees pour le graphique donut (fl_chart) dans Flutter.
     *
     * Reponse :
     * {
     *   "total": 142000,
     *   "categories": [
     *     { "id":1, "name":"Alimentation", "icon":"restaurant", "color":"#E87722",
     *       "total": 45000, "percent": 31.7, "count": 8 },
     *     ...
     *   ]
     * }
     */
    public function byCategory(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $month  = (int) $request->input('month', now()->month);
        $year   = (int) $request->input('year',  now()->year);
        $type   = $request->input('type', 'expense'); // expense | income

        $results = Transaction::forUser($userId)
            ->where('type', $type)
            ->forMonth($month, $year)
            ->join('categories', 'transactions.category_id', '=', 'categories.id')
            ->selectRaw('
                categories.id,
                categories.name,
                categories.icon,
                categories.color,
                SUM(transactions.amount) as total,
                COUNT(transactions.id) as count
            ')
            ->groupBy('categories.id', 'categories.name', 'categories.icon', 'categories.color')
            ->orderByDesc('total')
            ->get();

        $grandTotal = $results->sum('total');

        $categories = $results->map(function ($item) use ($grandTotal) {
            return [
                'id'      => $item->id,
                'name'    => $item->name,
                'icon'    => $item->icon,
                'color'   => $item->color,
                'total'   => (float) $item->total,
                'percent' => $grandTotal > 0
                    ? round(($item->total / $grandTotal) * 100, 1)
                    : 0,
                'count'   => (int) $item->count,
            ];
        });

        return response()->json([
            'type'       => $type,
            'month'      => $month,
            'year'       => $year,
            'total'      => (float) $grandTotal,
            'categories' => $categories,
        ]);
    }

    // ─────────────────────────────────────────
    // GET /api/statistics/evolution
    // ─────────────────────────────────────────

    /**
     * Evolution du solde sur les N derniers mois.
     * Donnees pour le graphique en courbe dans Flutter.
     *
     * Parametre :
     *  ?months=6  → nombre de mois a afficher (defaut : 6, max : 12)
     *
     * Reponse :
     * {
     *   "data": [
     *     { "month": 8, "year": 2024, "label": "Aou 2024",
     *       "income": 200000, "expense": 130000, "net": 70000 },
     *     { "month": 9, "year": 2024, "label": "Sep 2024", ... },
     *     ...
     *   ]
     * }
     */
    public function evolution(Request $request): JsonResponse
    {
        $userId  = $request->user()->id;
        $nMonths = min((int) $request->input('months', 6), 12);

        // On recupere les agregats par mois directement en SQL
        // C est plus efficace qu une boucle PHP
        $rawData = Transaction::forUser($userId)
            ->selectRaw('
                MONTH(transaction_date) as month,
                YEAR(transaction_date)  as year,
                SUM(CASE WHEN type = "income"  THEN amount ELSE 0 END) as total_income,
                SUM(CASE WHEN type = "expense" THEN amount ELSE 0 END) as total_expense
            ')
            ->where('transaction_date', '>=', now()->subMonths($nMonths - 1)->startOfMonth())
            ->groupByRaw('YEAR(transaction_date), MONTH(transaction_date)')
            ->orderByRaw('YEAR(transaction_date), MONTH(transaction_date)')
            ->get()
            ->keyBy(fn($row) => "{$row->year}-{$row->month}"); // index pour acces rapide

        // On construit le tableau complet meme si certains mois sont sans transactions
        $months = collect();
        for ($i = $nMonths - 1; $i >= 0; $i--) {
            $date  = now()->subMonths($i);
            $m     = (int) $date->month;
            $y     = (int) $date->year;
            $key   = "{$y}-{$m}";
            $row   = $rawData->get($key);

            $income  = (float) ($row->total_income  ?? 0);
            $expense = (float) ($row->total_expense ?? 0);

            $months->push([
                'month'   => $m,
                'year'    => $y,
                'label'   => $date->locale('fr')->isoFormat('MMM YYYY'), // "Jan 2025"
                'income'  => $income,
                'expense' => $expense,
                'net'     => $income - $expense,
            ]);
        }

        return response()->json([
            'months' => $nMonths,
            'data'   => $months,
        ]);
    }

    // ─────────────────────────────────────────
    // GET /api/statistics/comparison
    // ─────────────────────────────────────────

    /**
     * Comparaison du mois courant avec le mois precedent.
     * Utile pour l indicateur "vous avez depense X% de plus ce mois".
     */
    public function comparison(Request $request): JsonResponse
    {
        $userId       = $request->user()->id;
        $currentMonth = (int) $request->input('month', now()->month);
        $currentYear  = (int) $request->input('year',  now()->year);

        // Calcul du mois precedent (gere le passage janvier -> decembre)
        $prevDate  = now()->setMonth($currentMonth)->setYear($currentYear)->subMonth();
        $prevMonth = (int) $prevDate->month;
        $prevYear  = (int) $prevDate->year;

        $getStats = function (int $month, int $year) use ($userId) {
            return Transaction::forUser($userId)
                ->forMonth($month, $year)
                ->selectRaw('
                    SUM(CASE WHEN type = "income"  THEN amount ELSE 0 END) as income,
                    SUM(CASE WHEN type = "expense" THEN amount ELSE 0 END) as expense
                ')
                ->first();
        };

        $current = $getStats($currentMonth, $currentYear);
        $prev    = $getStats($prevMonth, $prevYear);

        $currentExpense = (float) ($current->expense ?? 0);
        $prevExpense    = (float) ($prev->expense    ?? 0);
        $currentIncome  = (float) ($current->income  ?? 0);
        $prevIncome     = (float) ($prev->income     ?? 0);

        // Variation en pourcentage (positive = augmentation, negative = reduction)
        $expenseChange = $prevExpense > 0
            ? round((($currentExpense - $prevExpense) / $prevExpense) * 100, 1)
            : null; // null si aucune donnee le mois precedent

        $incomeChange = $prevIncome > 0
            ? round((($currentIncome - $prevIncome) / $prevIncome) * 100, 1)
            : null;

        return response()->json([
            'current' => [
                'month'   => $currentMonth,
                'year'    => $currentYear,
                'expense' => $currentExpense,
                'income'  => $currentIncome,
                'net'     => $currentIncome - $currentExpense,
            ],
            'previous' => [
                'month'   => $prevMonth,
                'year'    => $prevYear,
                'expense' => $prevExpense,
                'income'  => $prevIncome,
                'net'     => $prevIncome - $prevExpense,
            ],
            'change' => [
                'expense_percent' => $expenseChange, // ex: +12.5 ou -8.3
                'income_percent'  => $incomeChange,
                'expense_trend'   => $expenseChange === null ? 'no_data'
                                   : ($expenseChange > 0 ? 'up' : ($expenseChange < 0 ? 'down' : 'stable')),
                'income_trend'    => $incomeChange  === null ? 'no_data'
                                   : ($incomeChange  > 0 ? 'up' : ($incomeChange  < 0 ? 'down' : 'stable')),
            ],
        ]);
    }
}

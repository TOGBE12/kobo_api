<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\BudgetController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\StatisticsController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

/**
 * Routes API — Kobo
 *
 * Toutes les routes sont prefixees par /api (configure dans bootstrap/app.php)
 *
 * Structure :
 *  - Routes publiques : /api/auth/register, /api/auth/login, /api/auth/forgot-password
 *  - Routes protegees (auth:sanctum) : tout le reste
 *
 * Middleware auth:sanctum :
 *  Verifie que le header Authorization: Bearer {token} est present et valide.
 *  Si le token est absent ou invalide → reponse 401 Unauthorized.
 *
 * Convention REST utilisee :
 *  GET    /resource         → index   (liste)
 *  POST   /resource         → store   (creer)
 *  GET    /resource/{id}    → show    (detail)
 *  PUT    /resource/{id}    → update  (modifier)
 *  DELETE /resource/{id}    → destroy (supprimer)
 */

// ─────────────────────────────────────────
// ROUTES PUBLIQUES (pas d authentification)
// ─────────────────────────────────────────
Route::prefix('auth')->group(function () {

    // POST /api/auth/register
    // Body : { name, email, password, password_confirmation }
    Route::post('/register', [AuthController::class, 'register']);

    // POST /api/auth/login
    // Body : { email, password }
    Route::post('/login', [AuthController::class, 'login']);

    // POST /api/auth/forgot-password
    // Body : { email }
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
});

// ─────────────────────────────────────────
// ROUTES PROTEGEES (token Sanctum requis)
// Header : Authorization: Bearer {token}
// ─────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // ── Authentification ─────────────────────────────────────
    // POST /api/auth/logout
    Route::post('/auth/logout',   [AuthController::class, 'logout']);

    // GET  /api/auth/me
    Route::get('/auth/me',        [AuthController::class, 'me']);

    // PUT  /api/auth/profile
    Route::put('/auth/profile',   [AuthController::class, 'updateProfile']);

    // ── Transactions ─────────────────────────────────────────
    // GET    /api/transactions          → liste avec filtres
    // POST   /api/transactions          → creer
    // GET    /api/transactions/{id}     → detail
    // PUT    /api/transactions/{id}     → modifier
    // DELETE /api/transactions/{id}     → supprimer
    Route::apiResource('transactions', TransactionController::class);

    // ── Categories ───────────────────────────────────────────
    // GET    /api/categories            → liste (systeme + perso)
    // POST   /api/categories            → creer une categorie perso
    // PUT    /api/categories/{id}       → modifier une categorie perso
    // DELETE /api/categories/{id}       → supprimer une categorie perso
    // (show desactive : pas besoin du detail d une categorie seule)
    Route::apiResource('categories', CategoryController::class)->except(['show']);

    // ── Budgets ──────────────────────────────────────────────
    // GET    /api/budgets?month=1&year=2025   → liste avec avancement
    // POST   /api/budgets                     → creer ou upsert
    // GET    /api/budgets/{id}                → detail avec avancement
    // PUT    /api/budgets/{id}                → modifier montant
    // DELETE /api/budgets/{id}                → supprimer
    Route::apiResource('budgets', BudgetController::class);

    // ── Statistiques & Dashboard ─────────────────────────────

    // GET /api/dashboard
    // Toutes les donnees pour l ecran principal en 1 seul appel
    Route::get('/dashboard', [StatisticsController::class, 'dashboard']);

    // GET /api/statistics/overview?month=1&year=2025
    // Solde + totaux du mois
    Route::get('/statistics/overview', [StatisticsController::class, 'overview']);

    // GET /api/statistics/by-category?month=1&year=2025&type=expense
    // Repartition par categorie pour le graphique donut
    Route::get('/statistics/by-category', [StatisticsController::class, 'byCategory']);

    // GET /api/statistics/evolution?months=6
    // Evolution sur les N derniers mois pour le graphique en courbe
    Route::get('/statistics/evolution', [StatisticsController::class, 'evolution']);

    // GET /api/statistics/comparison?month=1&year=2025
    // Comparaison mois courant vs mois precedent
    Route::get('/statistics/comparison', [StatisticsController::class, 'comparison']);
});

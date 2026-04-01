<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * CategoryController — Gestion des categories
 *
 * Endpoints :
 *  GET    /api/categories          → Liste (systeme + perso de l user)
 *  POST   /api/categories          → Creer une categorie personnalisee
 *  PUT    /api/categories/{id}     → Modifier une categorie perso
 *  DELETE /api/categories/{id}     → Supprimer une categorie perso
 *
 * Regles metier importantes :
 *  1. Un utilisateur NE PEUT PAS modifier une categorie systeme (is_default = true)
 *  2. Un utilisateur NE PEUT PAS supprimer une categorie qui a des transactions
 *  3. Un utilisateur NE PEUT PAS supprimer une categorie systeme
 *  4. index() retourne a la fois les categories systeme ET les perso de l user
 */
class CategoryController extends Controller
{
    // ─────────────────────────────────────────
    // GET /api/categories
    // ─────────────────────────────────────────

    /**
     * Retourne toutes les categories visibles par l utilisateur :
     *  - Toutes les categories systeme (is_default = true)
     *  - Les categories personnalisees de l utilisateur
     *
     * Parametre optionnel :
     *  ?type=default  → uniquement les systeme
     *  ?type=custom   → uniquement les personnalisees
     *
     * Reponse :
     * {
     *   "data": [
     *     { "id": 1, "name": "Alimentation", "icon": "restaurant", "color": "#E87722", "is_default": true },
     *     { "id": 9, "name": "Ma categorie", "icon": "star",        "color": "#FF0000", "is_default": false }
     *   ]
     * }
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $userId = $request->user()->id;
        $type   = $request->input('type', 'all');

        $query = Category::query();

        switch ($type) {
            case 'default':
                $query->default();
                break;
            case 'custom':
                $query->custom($userId);
                break;
            default:
                // Toutes : systeme + perso de l user
                $query->forUser($userId);
        }

        return CategoryResource::collection(
            $query->orderBy('is_default', 'desc') // systeme en premier
                  ->orderBy('name')
                  ->get()
        );
    }

    // ─────────────────────────────────────────
    // POST /api/categories
    // ─────────────────────────────────────────

    /**
     * Cree une categorie personnalisee pour l utilisateur.
     *
     * Body JSON :
     * {
     *   "name": "Cadeau",
     *   "icon": "card_giftcard",
     *   "color": "#FF5733"
     * }
     *
     * is_default est toujours false pour les categories perso.
     */
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::create([
            ...$request->validated(),
            'user_id'    => $request->user()->id,
            'is_default' => false,
        ]);

        return response()->json([
            'message'  => 'Categorie creee avec succes',
            'category' => new CategoryResource($category),
        ], 201);
    }

    // ─────────────────────────────────────────
    // PUT /api/categories/{id}
    // ─────────────────────────────────────────

    /**
     * Modifie une categorie personnalisee.
     *
     * Protections :
     *  - 403 si l utilisateur essaie de modifier une categorie systeme
     *  - 403 si la categorie appartient a un autre utilisateur
     *  - 404 si la categorie n existe pas
     */
    public function update(StoreCategoryRequest $request, int $id): JsonResponse
    {
        $category = Category::findOrFail($id);

        // Interdiction de modifier une categorie systeme
        if ($category->is_default) {
            return response()->json([
                'message' => 'Impossible de modifier une categorie systeme.',
            ], 403);
        }

        // Interdiction de modifier la categorie d un autre utilisateur
        if ($category->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Vous n etes pas autorise a modifier cette categorie.',
            ], 403);
        }

        $category->update($request->validated());

        return response()->json([
            'message'  => 'Categorie mise a jour',
            'category' => new CategoryResource($category),
        ]);
    }

    // ─────────────────────────────────────────
    // DELETE /api/categories/{id}
    // ─────────────────────────────────────────

    /**
     * Supprime une categorie personnalisee.
     *
     * Protections :
     *  - 403 si categorie systeme
     *  - 403 si appartient a un autre user
     *  - 422 si la categorie est utilisee dans des transactions
     *        (on ne peut pas supprimer une categorie avec des transactions)
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $category = Category::findOrFail($id);

        // Protection 1 : pas de suppression des categories systeme
        if ($category->is_default) {
            return response()->json([
                'message' => 'Impossible de supprimer une categorie systeme.',
            ], 403);
        }

        // Protection 2 : appartenance
        if ($category->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Vous n etes pas autorise a supprimer cette categorie.',
            ], 403);
        }

        // Protection 3 : categorie encore utilisee dans des transactions
        $transactionCount = $category->transactions()
                                     ->where('user_id', $request->user()->id)
                                     ->count();

        if ($transactionCount > 0) {
            return response()->json([
                'message' => "Impossible de supprimer : {$transactionCount} transaction(s) utilisent cette categorie.",
                'count'   => $transactionCount,
            ], 422);
        }

        $category->delete();

        return response()->json([
            'message' => 'Categorie supprimee avec succes',
        ]);
    }
}

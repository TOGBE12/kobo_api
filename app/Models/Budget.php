<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Modèle Budget — Budget mensuel (global ou par catégorie)
 *
 * Un budget peut être :
 *  - Global    (category_id = null) → budget total du mois toutes catégories
 *  - Catégorie (category_id = X)    → budget alloué à une catégorie précise
 *
 * Calcul du statut du budget (calculé à la volée) :
 *  - spent    : total des dépenses du mois dans la catégorie
 *  - percent  : (spent / amount) * 100
 *  - status   : 'ok' | 'warning' (>= 80%) | 'exceeded' (>= 100%)
 */
class Budget extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'amount',
        'month',
        'year',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'month'  => 'integer',
            'year'   => 'integer',
        ];
    }

    // ─────────────────────────────────────────
    // RELATIONS
    // ─────────────────────────────────────────

    /** Utilisateur propriétaire du budget. */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Catégorie associée (null = budget global).
     * withDefault() protège contre les erreurs si la catégorie est supprimée.
     */
    public function category()
    {
        return $this->belongsTo(Category::class)->withDefault([
            'name'  => 'Budget Global',
            'icon'  => 'account_balance_wallet',
            'color' => '#1A1A2E',
        ]);
    }

    // ─────────────────────────────────────────
    // SCOPES
    // ─────────────────────────────────────────

    /** Budgets d'un utilisateur pour un mois/année donné. */
    public function scopeForMonth($query, int $month, int $year)
    {
        return $query->where('month', $month)->where('year', $year);
    }

    /** Budget global (sans catégorie). */
    public function scopeGlobal($query)
    {
        return $query->whereNull('category_id');
    }
}

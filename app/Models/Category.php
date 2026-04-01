<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Modèle Category — Catégorie de dépense/revenu
 *
 * Deux types de catégories :
 *  1. Système  (is_default = true,  user_id = null) → visibles par tous
 *  2. Perso    (is_default = false, user_id = X)    → visibles par un seul user
 *
 * Scopes disponibles :
 *  - scopeForUser($query, $userId) → catégories système + perso de l'user
 *  - scopeDefault($query)          → catégories système uniquement
 *  - scopeCustom($query, $userId)  → catégories perso de l'user uniquement
 */
class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'icon',
        'color',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    // ─────────────────────────────────────────
    // RELATIONS
    // ─────────────────────────────────────────

    /** Utilisateur propriétaire (null pour les catégories système). */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Toutes les transactions liées à cette catégorie. */
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    /** Budgets liés à cette catégorie. */
    public function budgets()
    {
        return $this->hasMany(Budget::class);
    }

    // ─────────────────────────────────────────
    // SCOPES — filtres réutilisables
    // ─────────────────────────────────────────

    /**
     * Retourne les catégories visibles par un utilisateur :
     * catégories système (user_id null) + ses propres catégories.
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->whereNull('user_id')
              ->orWhere('user_id', $userId);
        });
    }

    /** Catégories système uniquement. */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    /** Catégories personnalisées d'un utilisateur uniquement. */
    public function scopeCustom($query, int $userId)
    {
        return $query->where('user_id', $userId)
                     ->where('is_default', false);
    }
}

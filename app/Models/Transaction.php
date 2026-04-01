<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Modèle Transaction — Dépense ou Revenu
 *
 * Le champ 'type' distingue :
 *  - 'expense' : dépense (argent qui sort)
 *  - 'income'  : revenu  (argent qui entre)
 *
 * Scopes disponibles pour filtrer les transactions :
 *  - scopeExpenses()          → uniquement les dépenses
 *  - scopeIncomes()           → uniquement les revenus
 *  - scopeForMonth()          → transactions d'un mois/année
 *  - scopeForPeriod()         → transactions entre deux dates
 *  - scopeForCategory()       → transactions d'une catégorie
 *  - scopeSearch()            → recherche dans title/note
 *
 * Ces scopes peuvent être chaînés :
 *  Transaction::forUser(1)->expenses()->forMonth(1, 2025)->get()
 */
class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'type',
        'amount',
        'title',
        'note',
        'currency',
        'source',
        'transaction_date',
    ];

    protected function casts(): array
    {
        return [
            'amount'           => 'float',
            'transaction_date' => 'date',  // Convertit en objet Carbon automatiquement
        ];
    }

    // ─────────────────────────────────────────
    // RELATIONS
    // ─────────────────────────────────────────

    /** Utilisateur propriétaire de la transaction. */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Catégorie associée.
     * withDefault() retourne une catégorie vide si la relation est null
     * (protection contre les erreurs si la catégorie est supprimée).
     */
    public function category()
    {
        return $this->belongsTo(Category::class)->withDefault([
            'name'  => 'Sans catégorie',
            'icon'  => 'category',
            'color' => '#95A5A6',
        ]);
    }

    // ─────────────────────────────────────────
    // SCOPES — filtres réutilisables
    // ─────────────────────────────────────────

    /** Filtre par utilisateur. */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /** Uniquement les dépenses. */
    public function scopeExpenses($query)
    {
        return $query->where('type', 'expense');
    }

    /** Uniquement les revenus. */
    public function scopeIncomes($query)
    {
        return $query->where('type', 'income');
    }

    /**
     * Transactions d'un mois et d'une année donnés.
     * Exemple : scopeForMonth($query, 1, 2025) → janvier 2025
     */
    public function scopeForMonth($query, int $month, int $year)
    {
        return $query->whereMonth('transaction_date', $month)
                     ->whereYear('transaction_date', $year);
    }

    /**
     * Transactions entre deux dates (incluses).
     * Exemple : scopeForPeriod($query, '2025-01-01', '2025-01-31')
     */
    public function scopeForPeriod($query, string $from, string $to)
    {
        return $query->whereBetween('transaction_date', [$from, $to]);
    }

    /** Transactions d'une catégorie spécifique. */
    public function scopeForCategory($query, int $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    /**
     * Recherche textuelle dans le titre et la note.
     * Utilise LIKE pour une recherche partielle insensible à la casse.
     */
    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
              ->orWhere('note',  'like', "%{$term}%");
        });
    }

    // ─────────────────────────────────────────
    // ACCESSEURS (lecture formatée)
    // ─────────────────────────────────────────

    /**
     * Retourne le montant formaté avec la devise.
     * Exemple : "15 000 FCFA"
     */
    public function getFormattedAmountAttribute(): string
    {
        return number_format($this->amount, 0, ',', ' ') . ' ' . $this->currency;
    }
}

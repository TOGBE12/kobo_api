<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Modèle User — Utilisateur de l'application Kôbô
 *
 * Relations :
 *  - transactions() : toutes les dépenses et revenus de l'utilisateur
 *  - categories()   : catégories personnalisées créées par l'utilisateur
 *  - budgets()      : budgets définis par l'utilisateur
 *
 * Le trait HasApiTokens (Sanctum) ajoute la méthode createToken()
 * qui génère le token renvoyé à l'application Flutter.
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Champs que l'on peut remplir en masse (mass assignment).
     * Toujours lister explicitement les champs autorisés pour éviter
     * les injections de champs non souhaités.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
        'currency',
        'locale',
        'theme',
    ];

    /**
     * Champs masqués lors de la sérialisation JSON.
     * Le mot de passe et le remember_token ne doivent jamais
     * être exposés dans les réponses API.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Conversions de types automatiques.
     * 'password' est hashé automatiquement à l'écriture.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    // ─────────────────────────────────────────
    // RELATIONS
    // ─────────────────────────────────────────

    /**
     * Toutes les transactions (dépenses + revenus) de l'utilisateur.
     */
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Catégories personnalisées créées par l'utilisateur.
     * Les catégories système (user_id = null) ne sont pas incluses ici.
     */
    public function categories()
    {
        return $this->hasMany(Category::class);
    }

    /**
     * Budgets définis par l'utilisateur.
     */
    public function budgets()
    {
        return $this->hasMany(Budget::class);
    }
}

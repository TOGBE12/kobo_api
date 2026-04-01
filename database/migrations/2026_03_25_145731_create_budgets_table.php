<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration : Table des budgets
 *
 * Un budget est défini pour un mois et une année donnés.
 * Il peut être :
 *  - Global (category_id = null) : budget total du mois
 *  - Par catégorie (category_id = X) : budget alloué à une catégorie précise
 *
 * Contrainte unique : un seul budget par [user + catégorie + mois + année]
 * Cela évite les doublons si l'utilisateur essaie de créer deux budgets
 * pour la même catégorie dans le même mois.
 *
 * Règles d'alerte (calculées dynamiquement dans le controller) :
 *  - 80% atteint  → alerte orange
 *  - 100% dépassé → alerte rouge
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                  ->constrained('users')
                  ->onDelete('cascade');

            // null = budget global mensuel (pas lié à une catégorie)
            $table->foreignId('category_id')
                  ->nullable()
                  ->constrained('categories')
                  ->onDelete('cascade');

            $table->decimal('amount', 12, 2);  // Montant du budget alloué
            $table->tinyInteger('month');       // Mois : 1 à 12
            $table->smallInteger('year');       // Année : ex 2025

            $table->timestamps();

            // Un seul budget par user/catégorie/mois/année
            $table->unique(['user_id', 'category_id', 'month', 'year'], 'unique_budget');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
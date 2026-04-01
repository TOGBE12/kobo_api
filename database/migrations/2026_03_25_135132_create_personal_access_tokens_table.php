<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration : Table des tokens Sanctum
 *
 * Cette table est gérée par Laravel Sanctum.
 * Elle stocke tous les tokens d'authentification générés.
 *
 * Chaque fois qu'un utilisateur se connecte :
 *  - Un token est créé dans cette table
 *  - Le token (hash) est renvoyé à l'app Flutter
 *  - L'app envoie ce token dans le header Authorization pour chaque requête
 *
 * Format du header : Authorization: Bearer {token}
 *
 * Un utilisateur peut avoir plusieurs tokens (plusieurs appareils).
 * La déconnexion supprime uniquement le token courant.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');               // Relation polymorphique (User)
            $table->string('name');                    // Nom du token (ex: kobo-token)
            $table->string('token', 64)->unique();     // Hash du token
            $table->text('abilities')->nullable();     // Permissions (JSON)
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_access_tokens');
    }
};
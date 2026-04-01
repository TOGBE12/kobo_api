<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource UserResource — Formatte la réponse JSON d'un utilisateur
 *
 * Les Resources Laravel permettent de contrôler précisément
 * ce qui est exposé dans l'API, indépendamment du modèle.
 *
 * Avantages :
 *  - On n'expose jamais le mot de passe ou les champs internes
 *  - On peut ajouter des champs calculés (avatar_url)
 *  - Format de réponse cohérent et documenté
 *
 * Usage dans un controller :
 *  return new UserResource($user);           // Un seul user
 *  return UserResource::collection($users);  // Liste de users
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'email'      => $this->email,

            // Si l'avatar est un nom de fichier local, on génère l'URL complète.
            // Sinon on retourne null (pas d'avatar défini).
            'avatar_url' => $this->avatar
                                ? asset('storage/avatars/' . $this->avatar)
                                : null,

            'currency'   => $this->currency,   // Ex: FCFA, EUR, USD
            'locale'     => $this->locale,     // Ex: fr, en
            'theme'      => $this->theme,      // Ex: light, dark

            // Dates formatées en ISO 8601 (standard pour les APIs)
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}

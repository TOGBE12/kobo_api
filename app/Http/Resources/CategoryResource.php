<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource CategoryResource
 *
 * Formate la reponse JSON d une categorie.
 * Expose is_default pour que Flutter sache si l utilisateur
 * peut modifier/supprimer cette categorie ou non.
 */
class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            "id"         => $this->id,
            "name"       => $this->name,
            "icon"       => $this->icon,
            "color"      => $this->color,
            "is_default" => $this->is_default,
            "is_custom"  => !$this->is_default && $this->user_id !== null,
            "created_at" => $this->created_at->toISOString(),
        ];
    }
}

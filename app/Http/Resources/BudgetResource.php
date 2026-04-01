<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource BudgetResource
 *
 * Formate la reponse JSON d un budget.
 * Inclut les donnees calculees (spent, percent, status)
 * qui sont injectees dynamiquement depuis le controller.
 */
class BudgetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'amount'     => $this->amount,             // Budget alloue
            'month'      => $this->month,
            'year'       => $this->year,

            // Categorie embeddee (null si budget global)
            'category'   => $this->category_id
                ? new CategoryResource($this->whenLoaded('category'))
                : null,

            // Ces champs sont injectes dynamiquement depuis le controller
            // via $budget->spent, $budget->percent, $budget->status
            'spent'      => $this->resource->spent   ?? 0,
            'remaining'  => $this->resource->remaining ?? $this->amount,
            'percent'    => $this->resource->percent ?? 0,

            // Statut visuel pour Flutter :
            // 'ok'       => moins de 80% depense  (vert)
            // 'warning'  => entre 80% et 100%     (orange)
            // 'exceeded' => plus de 100% depense  (rouge)
            'status'     => $this->resource->status ?? 'ok',

            'created_at' => $this->created_at->toISOString(),
        ];
    }
}

<?php

namespace App\Http\Controllers\Resources;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class TransactionResource extends Controller
{
    //
}
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource TransactionResource
 *
 * Formate la reponse JSON d une transaction.
 *
 * La categorie est incluse en nested resource (CategoryResource)
 * pour eviter un deuxieme appel API depuis Flutter.
 * Flutter recoit directement : { id, type, amount, category: { id, name, icon, color } }
 */
class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'type'             => $this->type,        // expense | income
            'amount'           => $this->amount,
            'formatted_amount' => $this->formatted_amount, // "15 000 FCFA"
            'title'            => $this->title,
            'note'             => $this->note,
            'currency'         => $this->currency,
            'source'           => $this->source,      // Pour les revenus uniquement
            'transaction_date' => $this->transaction_date->toDateString(), // "2025-01-15"

            // Categorie embeddee : evite un appel API supplementaire
            'category'         => new CategoryResource($this->whenLoaded('category')),

            'created_at'       => $this->created_at->toISOString(),
            'updated_at'       => $this->updated_at->toISOString(),
        ];
    }
}

<?php

namespace App\Http\Requests\Transaction;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * UpdateTransactionRequest — Validation pour modifier une transaction
 *
 * Utilise 'sometimes' pour ne valider que les champs envoyes.
 * Cela permet une mise a jour partielle (PATCH).
 * Si un champ n est pas envoye, il ne sera pas modifie.
 */
class UpdateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type'             => ['sometimes', Rule::in(['expense', 'income'])],
            'amount'           => ['sometimes', 'numeric', 'min:0.01'],
            'title'            => ['sometimes', 'string', 'max:200'],
            'note'             => ['nullable', 'string', 'max:1000'],
            'currency'         => ['nullable', 'string', 'max:10'],
            'transaction_date' => ['sometimes', 'date'],
            'source'           => ['nullable', 'string', 'max:100'],
            'category_id'      => [
                'sometimes',
                'integer',
                Rule::exists('categories', 'id')->where(function ($query) {
                    $query->where(function ($q) {
                        $q->whereNull('user_id')
                          ->orWhere('user_id', $this->user()->id);
                    });
                }),
            ],
        ];
    }
}

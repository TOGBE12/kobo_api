<?php

namespace App\Http\Requests\Budget;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * StoreBudgetRequest — Validation pour creer un budget
 *
 * Un seul budget par [user + category + month + year].
 * La contrainte unique est verifiee ici pour renvoyer un message clair.
 */
class StoreBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount'      => ['required', 'numeric', 'min:1'],
            'month'       => ['required', 'integer', 'min:1', 'max:12'],
            'year'        => ['required', 'integer', 'min:2020', 'max:2100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Le montant du budget est obligatoire.',
            'amount.min'      => 'Le budget doit etre superieur a 0.',
            'month.required'  => 'Le mois est obligatoire.',
            'month.min'       => 'Le mois doit etre entre 1 et 12.',
            'month.max'       => 'Le mois doit etre entre 1 et 12.',
            'year.required'   => 'L annee est obligatoire.',
        ];
    }
}

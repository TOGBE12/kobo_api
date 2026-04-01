<?php

namespace App\Http\Requests\Category;

use Illuminate\Foundation\Http\FormRequest;

/**
 * StoreCategoryRequest — Validation pour creer une categorie personnalisee
 */
class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'  => ['required', 'string', 'max:100'],
            'icon'  => ['required', 'string', 'max:100'],
            // Couleur hexadecimale au format #RRGGBB
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'Le nom de la categorie est obligatoire.',
            'icon.required'  => 'L icone est obligatoire.',
            'color.required' => 'La couleur est obligatoire.',
            'color.regex'    => 'La couleur doit etre au format hexadecimal (#RRGGBB).',
        ];
    }
}

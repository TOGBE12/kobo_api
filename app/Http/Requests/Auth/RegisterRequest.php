<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * RegisterRequest — Validation de l inscription
 *
 * FormRequest centralise la validation et les messages d erreur.
 * Le controller reste propre, sans logique de validation dedans.
 *
 * Regles :
 *  - name     : obligatoire, max 100 caracteres
 *  - email    : obligatoire, format email valide, unique dans la table users
 *  - password : obligatoire, min 8 caracteres, doit etre confirme
 *               (le champ password_confirmation doit etre envoye aussi)
 */
class RegisterRequest extends FormRequest
{
    /** Tous les utilisateurs peuvent s inscrire (pas de auth requise). */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /** Messages d erreur en francais. */
    public function messages(): array
    {
        return [
            'name.required'      => 'Le nom est obligatoire.',
            'name.max'           => 'Le nom ne peut pas depasser 100 caracteres.',
            'email.required'     => 'L email est obligatoire.',
            'email.email'        => 'L email n est pas valide.',
            'email.unique'       => 'Cet email est deja utilise.',
            'password.required'  => 'Le mot de passe est obligatoire.',
            'password.min'       => 'Le mot de passe doit contenir au moins 8 caracteres.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ];
    }
}

<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

/**
 * AuthController — Gestion de l authentification
 *
 * Endpoints :
 *  POST   /api/auth/register        → Inscription
 *  POST   /api/auth/login           → Connexion
 *  POST   /api/auth/logout          → Deconnexion (auth requise)
 *  GET    /api/auth/me              → Profil courant (auth requise)
 *  PUT    /api/auth/profile         → Modifier profil (auth requise)
 *  POST   /api/auth/forgot-password → Envoyer lien de reset
 *
 * Principe Sanctum :
 *  1. L utilisateur envoie email + mdp
 *  2. On verifie et on cree un token : $user->createToken('kobo-token')
 *  3. On renvoie le plainTextToken a Flutter
 *  4. Flutter stocke ce token et l envoie dans chaque requete :
 *     Header : Authorization: Bearer {token}
 */
class AuthController extends Controller
{
    // ─────────────────────────────────────────
    // POST /api/auth/register
    // ─────────────────────────────────────────

    /**
     * Inscription d un nouvel utilisateur.
     *
     * Processus :
     *  1. Validation via RegisterRequest (email unique, mdp confirme...)
     *  2. Creation de l utilisateur (mdp hashé automatiquement via cast)
     *  3. Generation du token Sanctum
     *  4. Retour : user + token + message de succes
     *
     * Reponse 201 Created :
     * {
     *   "message": "Compte cree avec succes",
     *   "user": { ... UserResource ... },
     *   "token": "1|abc123..."
     * }
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => $request->password, // hashé auto via cast 'hashed'
        ]);

        // createToken() insere une ligne dans personal_access_tokens
        // et retourne un NewAccessToken dont on prend le plainTextToken
        $token = $user->createToken('kobo-token')->plainTextToken;

        return response()->json([
            'message' => 'Compte cree avec succes',
            'user'    => new UserResource($user),
            'token'   => $token,
        ], 201);
    }

    // ─────────────────────────────────────────
    // POST /api/auth/login
    // ─────────────────────────────────────────

    /**
     * Connexion d un utilisateur existant.
     *
     * Processus :
     *  1. Validation des champs (email + password)
     *  2. Recherche de l utilisateur par email
     *  3. Verification du mot de passe avec Hash::check()
     *  4. Si valide → creation d un token + retour
     *  5. Si invalide → ValidationException (erreur 422)
     *
     * Reponse 200 OK :
     * {
     *   "message": "Connexion reussie",
     *   "user": { ... UserResource ... },
     *   "token": "2|xyz789..."
     * }
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        // Double verification : l utilisateur existe ET le mdp correspond
        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email ou mot de passe incorrect.'],
            ]);
        }

        // On peut creer plusieurs tokens (multi-appareils)
        // Ici un token nomme 'kobo-token' par device
        $token = $user->createToken('kobo-token')->plainTextToken;

        return response()->json([
            'message' => 'Connexion reussie',
            'user'    => new UserResource($user),
            'token'   => $token,
        ]);
    }

    // ─────────────────────────────────────────
    // POST /api/auth/logout  [auth:sanctum]
    // ─────────────────────────────────────────

    /**
     * Deconnexion : supprime UNIQUEMENT le token courant.
     * Si l utilisateur est connecte sur plusieurs appareils,
     * les autres tokens ne sont pas touches.
     *
     * Pour deconnecter tous les appareils :
     *   $request->user()->tokens()->delete();
     */
    public function logout(Request $request): JsonResponse
    {
        // Supprime seulement le token utilise pour cette requete
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Deconnexion reussie',
        ]);
    }

    // ─────────────────────────────────────────
    // GET /api/auth/me  [auth:sanctum]
    // ─────────────────────────────────────────

    /**
     * Retourne le profil de l utilisateur authentifie.
     * Utile au demarrage de l app Flutter pour charger les infos du compte.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($request->user()),
        ]);
    }

    // ─────────────────────────────────────────
    // PUT /api/auth/profile  [auth:sanctum]
    // ─────────────────────────────────────────

    /**
     * Mise a jour du profil utilisateur.
     * Tous les champs sont optionnels (mise a jour partielle).
     *
     * Champs modifiables :
     *  - name     : nouveau nom
     *  - currency : nouvelle devise (FCFA, EUR, USD...)
     *  - locale   : nouvelle langue (fr, en)
     *  - theme    : nouveau theme (light, dark)
     *  - password : nouveau mot de passe (requiert current_password)
     *
     * Reponse 200 OK :
     * {
     *   "message": "Profil mis a jour",
     *   "user": { ... UserResource ... }
     * }
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name'             => ['sometimes', 'string', 'max:100'],
            'currency'         => ['sometimes', 'string', 'max:10'],
            'locale'           => ['sometimes', 'string', 'in:fr,en'],
            'theme'            => ['sometimes', 'string', 'in:light,dark'],
            'current_password' => ['required_with:password', 'string'],
            'password'         => ['sometimes', 'string', 'min:8', 'confirmed'],
        ]);

        // Si l utilisateur veut changer son mot de passe
        if (isset($validated['password'])) {
            // Verifier que l ancien mot de passe est correct
            if (! Hash::check($validated['current_password'], $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => ['Le mot de passe actuel est incorrect.'],
                ]);
            }
            // Le nouveau mdp sera hash automatiquement via le cast 'hashed'
        }

        // Met a jour uniquement les champs fournis (array_filter retire les nulls)
        $user->update(collect($validated)->except(['current_password'])->toArray());

        return response()->json([
            'message' => 'Profil mis a jour',
            'user'    => new UserResource($user->fresh()),
        ]);
    }

    // ─────────────────────────────────────────
    // POST /api/auth/forgot-password
    // ─────────────────────────────────────────

    /**
     * Envoie un email de reinitialisation de mot de passe.
     *
     * IMPORTANT : Pour des raisons de securite, on renvoie toujours
     * le meme message, que l email existe ou non dans la BDD.
     * Cela evite l enumeration des emails.
     *
     * Prerequis : configurer le driver mail dans .env
     *  MAIL_MAILER=smtp
     *  MAIL_HOST=smtp.mailtrap.io
     *  MAIL_PORT=2525
     *  MAIL_USERNAME=...
     *  MAIL_PASSWORD=...
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        Password::sendResetLink($request->only('email'));

        return response()->json([
            'message' => 'Si cet email existe, un lien de reinitialisation a ete envoye.',
        ]);
    }
}

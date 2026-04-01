<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Handler — Gestionnaire global des exceptions API
 *
 * Centralise la gestion des erreurs pour renvoyer des reponses JSON
 * coherentes et claires a Flutter.
 *
 * Sans ce handler, Laravel renvoie des pages HTML d erreur.
 * Ce handler les intercepte et les convertit en JSON.
 *
 * Format uniforme :
 * {
 *   "message": "Description lisible de l erreur",
 *   "errors": { ... }   // uniquement pour les erreurs de validation
 * }
 *
 * Codes HTTP :
 *  401 → Non authentifie (token absent ou invalide)
 *  404 → Ressource non trouvee
 *  422 → Erreur de validation des donnees
 */
class Handler extends ExceptionHandler
{
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            // Ici on pourrait envoyer les erreurs a Sentry
        });
    }

    public function render($request, Throwable $e)
    {
        if ($request->is('api/*') || $request->expectsJson()) {

            // 404 — Ressource non trouvee (findOrFail, route inexistante)
            if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
                return response()->json([
                    'message' => 'Ressource non trouvee.',
                ], 404);
            }

            // 401 — Token absent ou invalide
            if ($e instanceof AuthenticationException) {
                return response()->json([
                    'message' => 'Non authentifie. Veuillez vous connecter.',
                ], 401);
            }

            // 422 — Erreur de validation
            if ($e instanceof ValidationException) {
                return response()->json([
                    'message' => 'Les donnees fournies sont invalides.',
                    'errors'  => $e->errors(),
                ], 422);
            }
        }

        return parent::render($request, $e);
    }
}

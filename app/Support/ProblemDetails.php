<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Fabrique les réponses d'erreur de l'API (inspirées de la RFC 9457).
 */
class ProblemDetails
{
    private const BASE_URL = 'https://api.tickethub.test/errors/';

    /** @var array<int, array{string, string, string}> */
    private const KNOWN = [
        401 => ['unauthenticated', 'Authentification requise', 'Vous devez vous authentifier pour accéder à cette ressource.'],
        403 => ['forbidden', 'Accès refusé', "Vous n'avez pas le droit d'accéder à cette ressource."],
        404 => ['not-found', 'Ressource introuvable', 'La ressource demandée est introuvable.'],
        405 => ['method-not-allowed', 'Méthode non autorisée', "Cette méthode HTTP n'est pas autorisée sur cette route."],
        422 => ['validation-failed', 'Données invalides', 'Les données envoyées sont invalides.'],
        429 => ['too-many-requests', 'Trop de requêtes', 'Trop de requêtes, réessayez plus tard.'],
        500 => ['server-error', 'Erreur interne du serveur', 'Une erreur interne est survenue.'],
    ];

    public static function from(Throwable $e): JsonResponse
    {
        if ($e instanceof ValidationException) {
            return self::make(422, $e->errors());
        }

        if ($e instanceof HttpExceptionInterface) {
            return self::make($e->getStatusCode(), [], $e->getHeaders());
        }

        return self::make(500);
    }

    /**
     * @param  array<string, array<int, string>>  $errors
     * @param  array<string, string|array<int, string>>  $headers
     */
    private static function make(int $status, array $errors = [], array $headers = []): JsonResponse
    {
        [$slug, $title, $detail] = self::KNOWN[$status]
            ?? ($status >= 500 ? self::KNOWN[500] : ['http-error', 'Erreur HTTP', "La requête n'a pas pu être traitée."]);

        $body = [
            'type' => self::BASE_URL.$slug,
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
        ];

        if ($errors !== []) {
            $body['errors'] = $errors;
        }

        return response()->json(
            $body,
            $status,
            array_merge($headers, ['Content-Type' => 'application/problem+json']),
        );
    }
}

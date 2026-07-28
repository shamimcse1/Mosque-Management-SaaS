<?php

namespace App\Support\Api;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Maps framework exceptions onto the standard API envelope so every error the
 * mobile client sees has the same shape: { success:false, message, errors }.
 */
class ApiExceptionRenderer
{
    public static function render(Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof ValidationException => self::make(
                'The given data was invalid.', $e->errors(), 422
            ),
            $e instanceof AuthenticationException => self::make(
                'Unauthenticated.', null, 401
            ),
            $e instanceof AuthorizationException => self::make(
                $e->getMessage() ?: 'This action is unauthorized.', null, 403
            ),
            $e instanceof ModelNotFoundException,
            $e instanceof NotFoundHttpException => self::make(
                'Resource not found.', null, 404
            ),
            $e instanceof HttpExceptionInterface => self::make(
                $e->getMessage() ?: 'Request failed.', null, $e->getStatusCode()
            ),
            default => self::make(
                config('app.debug') ? $e->getMessage() : 'Server error.',
                null,
                500
            ),
        };
    }

    protected static function make(string $message, mixed $errors, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors'  => $errors,
        ], $status);
    }
}

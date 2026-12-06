<?php

declare(strict_types=1);

namespace Ankitgohil\LaravelApiResponder\Exceptions;

use Ankitgohil\LaravelApiResponder\ApiResponder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ApiExceptionHandler
{
    /**
     * Convert an exception into a standardized JSON API response.
     */
    public static function render(Throwable $e, Request $request): JsonResponse
    {
        $responder = app(ApiResponder::class);

        if ($e instanceof ValidationException) {
            return $responder->validationError(
                errors: $e->errors(),
                message: $e->getMessage() !== '' ? $e->getMessage() : 'Validation failed',
                code: $e->status,
            );
        }

        if ($e instanceof ModelNotFoundException) {
            return $responder->notFound('Resource not found');
        }

        if ($e instanceof AuthenticationException) {
            return $responder->unauthorized(
                message: $e->getMessage() !== '' ? $e->getMessage() : 'Unauthenticated',
            );
        }

        if ($e instanceof AuthorizationException) {
            return $responder->forbidden(
                message: $e->getMessage() !== '' ? $e->getMessage() : 'Forbidden',
            );
        }

        if ($e instanceof HttpExceptionInterface) {
            return self::renderHttpException($responder, $e);
        }

        $message = (bool) config('app.debug', false) && $e->getMessage() !== ''
            ? $e->getMessage()
            : 'Internal server error';

        return $responder->error(
            message: $message,
            code: Response::HTTP_INTERNAL_SERVER_ERROR,
        );
    }

    /**
     * Render Symfony HttpExceptionInterface instances (including prepared Laravel exceptions).
     */
    private static function renderHttpException(ApiResponder $responder, HttpExceptionInterface $e): JsonResponse
    {
        $headers = $e->getHeaders();
        $previous = $e->getPrevious();

        if ($previous instanceof ModelNotFoundException) {
            return $responder->notFound('Resource not found', headers: $headers);
        }

        if ($previous instanceof AuthorizationException) {
            return $responder->forbidden(
                message: $previous->getMessage() !== '' ? $previous->getMessage() : 'Forbidden',
                headers: $headers,
            );
        }

        $statusCode = $e->getStatusCode();

        if ($statusCode < 400 || $statusCode >= 600) {
            $statusCode = Response::HTTP_INTERNAL_SERVER_ERROR;
        }

        $message = $e->getMessage() !== ''
            ? $e->getMessage()
            : self::defaultHttpMessage($statusCode);

        return match ($statusCode) {
            Response::HTTP_UNAUTHORIZED => $responder->unauthorized($message, headers: $headers),
            Response::HTTP_FORBIDDEN => $responder->forbidden($message, headers: $headers),
            Response::HTTP_NOT_FOUND => $responder->notFound($message, headers: $headers),
            default => $responder->error($message, $statusCode, headers: $headers),
        };
    }

    /**
     * Resolve a sensible default message for an HTTP error status code.
     */
    private static function defaultHttpMessage(int $statusCode): string
    {
        return Response::$statusTexts[$statusCode] ?? 'HTTP error';
    }
}

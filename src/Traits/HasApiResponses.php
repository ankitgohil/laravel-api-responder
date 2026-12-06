<?php

declare(strict_types=1);

namespace Ankitgohil\LaravelApiResponder\Traits;

use Ankitgohil\LaravelApiResponder\ApiResponder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Symfony\Component\HttpFoundation\Response;

trait HasApiResponses
{
    /**
     * Resolve the ApiResponder instance from the service container.
     */
    protected function apiResponder(): ApiResponder
    {
        return app(ApiResponder::class);
    }

    /**
     * Return a standardized success JSON response.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, string>  $headers
     */
    protected function success(
        mixed $data = null,
        string $message = 'Success',
        int $code = Response::HTTP_OK,
        array $meta = [],
        array $headers = [],
    ): JsonResponse {
        return $this->apiResponder()->success($data, $message, $code, $meta, $headers);
    }

    /**
     * Return a standardized 201 Created JSON response.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, string>  $headers
     */
    protected function created(
        mixed $data = null,
        string $message = 'Resource created successfully',
        array $meta = [],
        array $headers = [],
    ): JsonResponse {
        return $this->apiResponder()->created($data, $message, $meta, $headers);
    }

    /**
     * Return a standardized 204 No Content response.
     *
     * @param  array<string, string>  $headers
     */
    protected function noContent(array $headers = []): JsonResponse
    {
        return $this->apiResponder()->noContent($headers);
    }

    /**
     * Return a standardized error JSON response.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, string>  $headers
     */
    protected function error(
        string $message = 'An error occurred',
        int $code = Response::HTTP_BAD_REQUEST,
        mixed $errors = null,
        array $meta = [],
        array $headers = [],
    ): JsonResponse {
        return $this->apiResponder()->error($message, $code, $errors, $meta, $headers);
    }

    /**
     * Return a standardized 422 validation error JSON response.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, string>  $headers
     */
    protected function validationError(
        mixed $errors,
        string $message = 'Validation failed',
        int $code = Response::HTTP_UNPROCESSABLE_ENTITY,
        array $meta = [],
        array $headers = [],
    ): JsonResponse {
        return $this->apiResponder()->validationError($errors, $message, $code, $meta, $headers);
    }

    /**
     * Return a standardized 401 Unauthorized JSON response.
     *
     * @param  array<string, string>  $headers
     */
    protected function unauthorized(
        string $message = 'Unauthorized',
        mixed $errors = null,
        array $headers = [],
    ): JsonResponse {
        return $this->apiResponder()->unauthorized($message, $errors, $headers);
    }

    /**
     * Return a standardized 403 Forbidden JSON response.
     *
     * @param  array<string, string>  $headers
     */
    protected function forbidden(
        string $message = 'Forbidden',
        mixed $errors = null,
        array $headers = [],
    ): JsonResponse {
        return $this->apiResponder()->forbidden($message, $errors, $headers);
    }

    /**
     * Return a standardized 404 Not Found JSON response.
     *
     * @param  array<string, string>  $headers
     */
    protected function notFound(
        string $message = 'Resource not found',
        mixed $errors = null,
        array $headers = [],
    ): JsonResponse {
        return $this->apiResponder()->notFound($message, $errors, $headers);
    }

    /**
     * Return a standardized paginated JSON response.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, string>  $headers
     */
    protected function paginated(
        LengthAwarePaginator|ResourceCollection $resource,
        string $message = 'Success',
        int $code = Response::HTTP_OK,
        array $meta = [],
        array $headers = [],
    ): JsonResponse {
        return $this->apiResponder()->paginated($resource, $message, $code, $meta, $headers);
    }
}

<?php

declare(strict_types=1);

namespace Ankitgohil\LaravelApiResponder;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class ApiResponder
{
    /**
     * Return a standardized success JSON response.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, string>  $headers
     */
    public function success(
        mixed $data = null,
        string $message = 'Success',
        int $code = Response::HTTP_OK,
        array $meta = [],
        array $headers = [],
    ): JsonResponse {
        return $this->respond(
            status: 'success',
            message: $message,
            code: $code,
            data: $data,
            meta: $meta,
            headers: $headers,
            isError: false,
        );
    }

    /**
     * Return a standardized 201 Created JSON response.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, string>  $headers
     */
    public function created(
        mixed $data = null,
        string $message = 'Resource created successfully',
        array $meta = [],
        array $headers = [],
    ): JsonResponse {
        return $this->success(
            data: $data,
            message: $message,
            code: Response::HTTP_CREATED,
            meta: $meta,
            headers: $headers,
        );
    }

    /**
     * Return a standardized 204 No Content response.
     *
     * @param  array<string, string>  $headers
     */
    public function noContent(array $headers = []): JsonResponse
    {
        $response = new JsonResponse(null, Response::HTTP_NO_CONTENT, $headers);
        $response->setContent('');

        return $response;
    }

    /**
     * Return a standardized error JSON response.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, string>  $headers
     */
    public function error(
        string $message = 'An error occurred',
        int $code = Response::HTTP_BAD_REQUEST,
        mixed $errors = null,
        array $meta = [],
        array $headers = [],
    ): JsonResponse {
        return $this->respond(
            status: 'error',
            message: $message,
            code: $code,
            errors: $errors,
            meta: $meta,
            headers: $headers,
            isError: true,
        );
    }

    /**
     * Return a standardized 422 validation error JSON response.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, string>  $headers
     */
    public function validationError(
        mixed $errors,
        string $message = 'Validation failed',
        int $code = Response::HTTP_UNPROCESSABLE_ENTITY,
        array $meta = [],
        array $headers = [],
    ): JsonResponse {
        return $this->error(
            message: $message,
            code: $code,
            errors: $errors,
            meta: $meta,
            headers: $headers,
        );
    }

    /**
     * Return a standardized 401 Unauthorized JSON response.
     *
     * @param  array<string, string>  $headers
     */
    public function unauthorized(
        string $message = 'Unauthorized',
        mixed $errors = null,
        array $headers = [],
    ): JsonResponse {
        return $this->error(
            message: $message,
            code: Response::HTTP_UNAUTHORIZED,
            errors: $errors,
            headers: $headers,
        );
    }

    /**
     * Return a standardized 403 Forbidden JSON response.
     *
     * @param  array<string, string>  $headers
     */
    public function forbidden(
        string $message = 'Forbidden',
        mixed $errors = null,
        array $headers = [],
    ): JsonResponse {
        return $this->error(
            message: $message,
            code: Response::HTTP_FORBIDDEN,
            errors: $errors,
            headers: $headers,
        );
    }

    /**
     * Return a standardized 404 Not Found JSON response.
     *
     * @param  array<string, string>  $headers
     */
    public function notFound(
        string $message = 'Resource not found',
        mixed $errors = null,
        array $headers = [],
    ): JsonResponse {
        return $this->error(
            message: $message,
            code: Response::HTTP_NOT_FOUND,
            errors: $errors,
            headers: $headers,
        );
    }

    /**
     * Return a standardized paginated JSON response for a LengthAwarePaginator or ResourceCollection.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, string>  $headers
     */
    public function paginated(
        LengthAwarePaginator|ResourceCollection $resource,
        string $message = 'Success',
        int $code = Response::HTTP_OK,
        array $meta = [],
        array $headers = [],
    ): JsonResponse {
        if ($resource instanceof ResourceCollection) {
            $paginator = $resource->resource;

            if (! $paginator instanceof LengthAwarePaginator) {
                throw new InvalidArgumentException(
                    'ResourceCollection passed to paginated() must wrap a LengthAwarePaginator instance.'
                );
            }

            $items = $resource->resolve(request());
        } else {
            $paginator = $resource;
            $items = array_values($paginator->items());
        }

        $paginationMeta = [
            'pagination' => [
                'total' => $paginator->total(),
                'count' => count($items),
                'per_page' => $paginator->perPage(),
                'current_page' => $paginator->currentPage(),
                'total_pages' => $paginator->lastPage(),
                'has_more_pages' => $paginator->hasMorePages(),
                'links' => [
                    'first' => $paginator->url(1),
                    'last' => $paginator->url($paginator->lastPage()),
                    'prev' => $paginator->previousPageUrl(),
                    'next' => $paginator->nextPageUrl(),
                ],
            ],
        ];

        return $this->success(
            data: $items,
            message: $message,
            code: $code,
            meta: array_merge($paginationMeta, $meta),
            headers: $headers,
        );
    }

    /**
     * Build and return the JSON response payload.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, string>  $headers
     */
    private function respond(
        string $status,
        string $message,
        int $code,
        mixed $data = null,
        mixed $errors = null,
        array $meta = [],
        array $headers = [],
        bool $isError = false,
    ): JsonResponse {
        if ($code < 100 || $code >= 600) {
            throw new InvalidArgumentException("Invalid HTTP status code [{$code}].");
        }

        $config = config('api-responder', []);
        $keys = $this->resolveKeys($config);

        $payload = [
            $keys['status'] => $status,
            $keys['message'] => $message,
        ];

        if ($isError) {
            if ($errors !== null) {
                $payload[$keys['errors']] = $errors;
            }
        } else {
            $payload[$keys['data']] = $this->normalizeData($data);
        }

        if ($meta !== []) {
            $payload[$keys['meta']] = $meta;
        }

        if ((bool) ($config['include_http_code'] ?? false)) {
            $payload['http_code'] = $code;
        }

        if ((bool) ($config['include_timestamp'] ?? false)) {
            $payload['timestamp'] = CarbonImmutable::now()->utc()->toIso8601String();
        }

        return new JsonResponse($payload, $code, $headers);
    }

    /**
     * Resolve configured JSON key names with defaults.
     *
     * @param  array<string, mixed>  $config
     * @return array{status: string, message: string, data: string, errors: string, meta: string}
     */
    private function resolveKeys(array $config): array
    {
        $configured = is_array($config['keys'] ?? null) ? $config['keys'] : [];

        return [
            'status' => (string) ($configured['status'] ?? 'status'),
            'message' => (string) ($configured['message'] ?? 'message'),
            'data' => (string) ($configured['data'] ?? 'data'),
            'errors' => (string) ($configured['errors'] ?? 'errors'),
            'meta' => (string) ($configured['meta'] ?? 'meta'),
        ];
    }

    /**
     * Unwrap JsonResource instances so they serialize cleanly within the envelope.
     */
    private function normalizeData(mixed $data): mixed
    {
        if ($data instanceof JsonResource) {
            return $data->resolve(request());
        }

        return $data;
    }
}

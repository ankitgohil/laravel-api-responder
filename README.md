# Laravel API Responder

[![Latest Version on Packagist](https://img.shields.io/packagist/v/ankitgohil/laravel-api-responder.svg?style=flat-square)](https://packagist.org/packages/ankitgohil/laravel-api-responder)
[![Tests](https://github.com/ankitgohil/laravel-api-responder/actions/workflows/tests.yml/badge.svg)](https://github.com/ankitgohil/laravel-api-responder/actions/workflows/tests.yml)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-11%20%7C%2012%20%7C%2013-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com/)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg?style=flat-square)](LICENSE)

A clean, fluent, and configurable JSON API responder package for **Laravel 11, 12, and 13** (PHP 8.2+). Standardize success, error, validation, pagination, and exception responses across your entire API with zero boilerplate.

## Features

- Standardized JSON envelopes for `success`, `created`, `noContent`, `error`, `validationError`, `unauthorized`, `forbidden`, `notFound`, and `paginated` responses.
- Works seamlessly via the `HasApiResponses` controller trait, `Response` macros (`Response::apiSuccess()` or `response()->success()`), or direct `ApiResponder` injection.
- Native support for `LengthAwarePaginator` and `JsonResource` / `ResourceCollection` instances with structured pagination metadata and links.
- Configurable top-level JSON keys (`status`, `message`, `data`, `errors`, `meta`) plus optional `http_code` and ISO-8601 `timestamp` fields.
- Drop-in `ApiExceptionHandler::render($e, $request)` helper for consistent JSON exception rendering.

## Installation

Install the package via Composer:

```bash
composer require ankitgohil/laravel-api-responder
```

Laravel will automatically discover `Ankitgohil\LaravelApiResponder\ApiResponderServiceProvider`.

## Configuration

Publish the configuration file using the `api-responder-config` tag:

```bash
php artisan vendor:publish --tag="api-responder-config"
```

This creates `config/api-responder.php`:

```php
<?php

declare(strict_types=1);

return [
    'keys' => [
        'status' => 'status',
        'message' => 'message',
        'data' => 'data',
        'errors' => 'errors',
        'meta' => 'meta',
    ],

    'include_http_code' => false,

    'include_timestamp' => false,
];
```

## Usage

### 1. Controller Trait (`HasApiResponses`)

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Ankitgohil\LaravelApiResponder\Traits\HasApiResponses;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    use HasApiResponses;

    public function index(): JsonResponse
    {
        $users = User::query()->paginate(15);

        return $this->paginated(UserResource::collection($users), 'Users retrieved');
    }

    public function store(Request $request): JsonResponse
    {
        $user = User::create($request->validated());

        return $this->created(new UserResource($user), 'User created successfully');
    }

    public function show(User $user): JsonResponse
    {
        return $this->success(new UserResource($user), 'User retrieved');
    }

    public function destroy(User $user): JsonResponse
    {
        $user->delete();

        return $this->noContent();
    }
}
```

### 2. Response Macros

Both `api*`-prefixed macros and concise aliases are registered on Laravel's `ResponseFactory` (note: use `apiNoContent()` for 204 responses so Laravel's native `Response::noContent()` method is never shadowed):

```php
use Illuminate\Support\Facades\Response;

// Using the Response facade
return Response::apiSuccess($user, 'Profile fetched');
return Response::apiCreated($post, 'Post published');
return Response::apiNoContent();
return Response::apiError('Payment failed', 402, ['gateway' => 'Declined']);
return Response::apiValidationError($validator->errors());
return Response::apiUnauthorized();
return Response::apiForbidden();
return Response::apiNotFound('Order not found');
return Response::apiPaginated(UserResource::collection($users));

// Using the global response() helper
return response()->success($user, 'Profile fetched');
return response()->created($post, 'Post published');
return response()->apiNoContent();
return response()->error('Bad request', 400);
return response()->validationError($errors);
return response()->unauthorized();
return response()->forbidden();
return response()->notFound();
return response()->paginated($users);
```

## Sample JSON Payloads

### Success (`200 OK`)

```json
{
    "status": "success",
    "message": "User retrieved",
    "data": {
        "id": 1,
        "name": "Ankit Gohil"
    }
}
```

### Paginated (`200 OK`)

```json
{
    "status": "success",
    "message": "Users retrieved",
    "data": [
        {
            "id": 1,
            "name": "Ankit Gohil"
        }
    ],
    "meta": {
        "pagination": {
            "total": 25,
            "count": 10,
            "per_page": 10,
            "current_page": 1,
            "total_pages": 3,
            "has_more_pages": true,
            "links": {
                "first": "https://api.example.com/users?page=1",
                "last": "https://api.example.com/users?page=3",
                "prev": null,
                "next": "https://api.example.com/users?page=2"
            }
        }
    }
}
```

### Validation Error (`422 Unprocessable Entity`)

```json
{
    "status": "error",
    "message": "The email field is required.",
    "errors": {
        "email": [
            "The email field is required."
        ]
    }
}
```

### With `include_http_code` and `include_timestamp` Enabled

```json
{
    "status": "error",
    "message": "Resource not found",
    "http_code": 404,
    "timestamp": "2026-12-06T12:40:00+00:00"
}
```

## Exception Handling Setup

In Laravel 11, 12, and 13, register `ApiExceptionHandler::render()` inside `bootstrap/app.php` to automatically convert `ValidationException`, `ModelNotFoundException`, `AuthenticationException`, `AuthorizationException`, `HttpException`, and unexpected errors for API requests:

```php
<?php

use Ankitgohil\LaravelApiResponder\Exceptions\ApiExceptionHandler;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;
use Throwable;

return Application::configure(basePath: dirname(__DIR__))
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return ApiExceptionHandler::render($e, $request);
            }

            return null;
        });
    })
    ->create();
```

## Testing

Install dependencies and run the Pest test suite:

```bash
composer install
composer test
```

Or invoke Pest directly:

```bash
./vendor/bin/pest
```

## License

The MIT License (MIT). Please see [LICENSE](LICENSE) for more information.

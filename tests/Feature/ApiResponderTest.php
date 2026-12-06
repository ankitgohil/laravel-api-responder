<?php

declare(strict_types=1);

use Ankitgohil\LaravelApiResponder\ApiResponder;
use Ankitgohil\LaravelApiResponder\ApiResponderServiceProvider;
use Ankitgohil\LaravelApiResponder\Exceptions\ApiExceptionHandler;
use Ankitgohil\LaravelApiResponder\Traits\HasApiResponses;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

function makeUserResource(array $payload): JsonResource
{
    return new class($payload) extends JsonResource
    {
        /**
         * @return array<string, mixed>
         */
        public function toArray(Request $request): array
        {
            return [
                'id' => $this->resource['id'],
                'name' => $this->resource['name'],
            ];
        }
    };
}

function makeLengthAwarePaginator(int $total = 25, int $perPage = 10, int $currentPage = 2): LengthAwarePaginator
{
    $items = [];
    $start = (($currentPage - 1) * $perPage) + 1;
    $end = min($start + $perPage - 1, $total);

    for ($i = $start; $i <= $end; $i++) {
        $items[] = ['id' => $i, 'name' => "User {$i}"];
    }

    return new LengthAwarePaginator(
        items: $items,
        total: $total,
        perPage: $perPage,
        currentPage: $currentPage,
        options: ['path' => 'https://api.example.test/users'],
    );
}

it('builds standardized success, created, and noContent responses via ApiResponder', function (): void {
    $responder = app(ApiResponder::class);

    $success = $responder->success(
        data: ['id' => 1, 'name' => 'Ankit'],
        message: 'Fetched user',
        code: 200,
        meta: ['version' => '1.0'],
        headers: ['X-Api-Version' => '1.0'],
    );

    expect($success)->toBeInstanceOf(JsonResponse::class)
        ->and($success->getStatusCode())->toBe(200)
        ->and($success->headers->get('X-Api-Version'))->toBe('1.0')
        ->and($success->getData(true))->toBe([
            'status' => 'success',
            'message' => 'Fetched user',
            'data' => ['id' => 1, 'name' => 'Ankit'],
            'meta' => ['version' => '1.0'],
        ]);

    $created = $responder->created(['id' => 2], 'User created');
    expect($created->getStatusCode())->toBe(201)
        ->and($created->getData(true))->toBe([
            'status' => 'success',
            'message' => 'User created',
            'data' => ['id' => 2],
        ]);

    $noContent = $responder->noContent(['X-Deleted' => 'true']);
    expect($noContent->getStatusCode())->toBe(204)
        ->and($noContent->getContent())->toBe('')
        ->and($noContent->headers->get('X-Deleted'))->toBe('true');
});

it('unwraps single JsonResource instances cleanly inside success responses', function (): void {
    $responder = app(ApiResponder::class);
    $resource = makeUserResource(['id' => 7, 'name' => 'Ada Lovelace']);

    $response = $responder->success($resource, 'Profile loaded');

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getData(true))->toBe([
            'status' => 'success',
            'message' => 'Profile loaded',
            'data' => [
                'id' => 7,
                'name' => 'Ada Lovelace',
            ],
        ]);
});

it('builds standardized error, validationError, unauthorized, forbidden, and notFound responses', function (): void {
    $responder = app(ApiResponder::class);

    $error = $responder->error('Bad request', 400, ['detail' => 'Malformed input'], ['trace_id' => 'abc']);
    expect($error->getStatusCode())->toBe(400)
        ->and($error->getData(true))->toBe([
            'status' => 'error',
            'message' => 'Bad request',
            'errors' => ['detail' => 'Malformed input'],
            'meta' => ['trace_id' => 'abc'],
        ]);

    $validation = $responder->validationError(['email' => ['The email field is required.']]);
    expect($validation->getStatusCode())->toBe(422)
        ->and($validation->getData(true))->toBe([
            'status' => 'error',
            'message' => 'Validation failed',
            'errors' => ['email' => ['The email field is required.']],
        ]);

    $unauthorized = $responder->unauthorized();
    expect($unauthorized->getStatusCode())->toBe(401)
        ->and($unauthorized->getData(true))->toBe([
            'status' => 'error',
            'message' => 'Unauthorized',
        ]);

    $forbidden = $responder->forbidden('Access denied');
    expect($forbidden->getStatusCode())->toBe(403)
        ->and($forbidden->getData(true))->toBe([
            'status' => 'error',
            'message' => 'Access denied',
        ]);

    $notFound = $responder->notFound('Item missing');
    expect($notFound->getStatusCode())->toBe(404)
        ->and($notFound->getData(true))->toBe([
            'status' => 'error',
            'message' => 'Item missing',
        ]);
});

it('throws an InvalidArgumentException for invalid HTTP status codes', function (): void {
    app(ApiResponder::class)->error('Invalid', 999);
})->throws(InvalidArgumentException::class);

it('formats LengthAwarePaginator and ResourceCollection with complete pagination meta', function (): void {
    $responder = app(ApiResponder::class);
    $paginator = makeLengthAwarePaginator(total: 25, perPage: 10, currentPage: 2);

    $response = $responder->paginated($paginator, 'Users fetched', 200, ['filter' => 'active']);
    $payload = $response->getData(true);

    expect($response->getStatusCode())->toBe(200)
        ->and($payload['status'])->toBe('success')
        ->and($payload['message'])->toBe('Users fetched')
        ->and($payload['data'])->toHaveCount(10)
        ->and($payload['data'][0])->toBe(['id' => 11, 'name' => 'User 11'])
        ->and($payload['meta'])->toBe([
            'pagination' => [
                'total' => 25,
                'count' => 10,
                'per_page' => 10,
                'current_page' => 2,
                'total_pages' => 3,
                'has_more_pages' => true,
                'links' => [
                    'first' => 'https://api.example.test/users?page=1',
                    'last' => 'https://api.example.test/users?page=3',
                    'prev' => 'https://api.example.test/users?page=1',
                    'next' => 'https://api.example.test/users?page=3',
                ],
            ],
            'filter' => 'active',
        ]);

    $resourceClass = new class($paginator) extends JsonResource
    {
        /**
         * @return array<string, mixed>
         */
        public function toArray(Request $request): array
        {
            return [
                'id' => $this->resource['id'],
                'upper_name' => strtoupper($this->resource['name']),
            ];
        }
    };

    $collection = $resourceClass::collection($paginator);
    $collectionResponse = $responder->paginated($collection, 'Collection fetched');
    $collectionPayload = $collectionResponse->getData(true);

    expect($collectionResponse->getStatusCode())->toBe(200)
        ->and($collectionPayload['data'])->toHaveCount(10)
        ->and($collectionPayload['data'][0])->toBe([
            'id' => 11,
            'upper_name' => 'USER 11',
        ])
        ->and($collectionPayload['meta']['pagination']['total'])->toBe(25)
        ->and($collectionPayload['meta']['pagination']['current_page'])->toBe(2);
});

it('throws InvalidArgumentException when paginated receives a non-paginated ResourceCollection', function (): void {
    $collection = JsonResource::collection(collect([['id' => 1]]));

    app(ApiResponder::class)->paginated($collection);
})->throws(InvalidArgumentException::class);

it('registers and executes Response macros on both facade and helper', function (): void {
    $paginator = makeLengthAwarePaginator(total: 5, perPage: 2, currentPage: 1);

    expect(Response::apiSuccess(['ok' => true])->getData(true)['data'])->toBe(['ok' => true])
        ->and(response()->success(['ok' => true])->getData(true)['data'])->toBe(['ok' => true])
        ->and(Response::apiCreated(['id' => 10])->getStatusCode())->toBe(201)
        ->and(response()->created(['id' => 10])->getStatusCode())->toBe(201)
        ->and(Response::apiNoContent()->getStatusCode())->toBe(204)
        ->and(response()->apiNoContent()->getContent())->toBe('')
        ->and(Response::apiError('Oops', 418)->getStatusCode())->toBe(418)
        ->and(response()->error('Oops', 418)->getStatusCode())->toBe(418)
        ->and(Response::apiValidationError(['name' => ['Required']])->getStatusCode())->toBe(422)
        ->and(response()->validationError(['name' => ['Required']])->getStatusCode())->toBe(422)
        ->and(Response::apiUnauthorized()->getStatusCode())->toBe(401)
        ->and(response()->unauthorized()->getStatusCode())->toBe(401)
        ->and(Response::apiForbidden()->getStatusCode())->toBe(403)
        ->and(response()->forbidden()->getStatusCode())->toBe(403)
        ->and(Response::apiNotFound()->getStatusCode())->toBe(404)
        ->and(response()->notFound()->getStatusCode())->toBe(404)
        ->and(Response::apiPaginated($paginator)->getData(true)['meta']['pagination']['total'])->toBe(5)
        ->and(response()->paginated($paginator)->getData(true)['meta']['pagination']['count'])->toBe(2);
});

it('supports controller usage via HasApiResponses trait', function (): void {
    $controller = new class
    {
        use HasApiResponses;

        public function index(): JsonResponse
        {
            return $this->paginated(makeLengthAwarePaginator(3, 2, 1), 'Listed');
        }

        public function store(): JsonResponse
        {
            return $this->created(['id' => 99], 'Stored');
        }

        public function show(): JsonResponse
        {
            return $this->success(['id' => 99], 'Shown');
        }

        public function destroy(): JsonResponse
        {
            return $this->noContent();
        }

        public function fail(): JsonResponse
        {
            return $this->error('Failed', 409, ['conflict' => true]);
        }

        public function invalid(): JsonResponse
        {
            return $this->validationError(['title' => ['Too short']]);
        }

        public function unauth(): JsonResponse
        {
            return $this->unauthorized();
        }

        public function deny(): JsonResponse
        {
            return $this->forbidden();
        }

        public function missing(): JsonResponse
        {
            return $this->notFound();
        }
    };

    Route::get('/items', fn (): JsonResponse => $controller->index());
    Route::post('/items', fn (): JsonResponse => $controller->store());
    Route::get('/items/99', fn (): JsonResponse => $controller->show());
    Route::delete('/items/99', fn (): JsonResponse => $controller->destroy());
    Route::get('/items/fail', fn (): JsonResponse => $controller->fail());
    Route::get('/items/invalid', fn (): JsonResponse => $controller->invalid());
    Route::get('/items/unauth', fn (): JsonResponse => $controller->unauth());
    Route::get('/items/deny', fn (): JsonResponse => $controller->deny());
    Route::get('/items/missing', fn (): JsonResponse => $controller->missing());

    $this->getJson('/items')
        ->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('message', 'Listed')
        ->assertJsonPath('meta.pagination.total', 3);

    $this->postJson('/items')
        ->assertCreated()
        ->assertJsonPath('data.id', 99);

    $this->getJson('/items/99')
        ->assertOk()
        ->assertJsonPath('message', 'Shown');

    $this->deleteJson('/items/99')
        ->assertNoContent();

    $this->getJson('/items/fail')
        ->assertStatus(409)
        ->assertJsonPath('errors.conflict', true);

    $this->getJson('/items/invalid')
        ->assertUnprocessable()
        ->assertJsonPath('errors.title.0', 'Too short');

    $this->getJson('/items/unauth')->assertUnauthorized();
    $this->getJson('/items/deny')->assertForbidden();
    $this->getJson('/items/missing')->assertNotFound();
});

it('respects custom config keys, include_http_code, and include_timestamp overrides', function (): void {
    Config::set('api-responder', [
        'keys' => [
            'status' => 'state',
            'message' => 'msg',
            'data' => 'payload',
            'errors' => 'failures',
            'meta' => 'context',
        ],
        'include_http_code' => true,
        'include_timestamp' => true,
    ]);

    $responder = app(ApiResponder::class);

    $success = $responder->success(['a' => 1], 'Custom ok', 200, ['page' => 1]);
    $successBody = $success->getData(true);

    expect($successBody['state'])->toBe('success')
        ->and($successBody['msg'])->toBe('Custom ok')
        ->and($successBody['payload'])->toBe(['a' => 1])
        ->and($successBody['context'])->toBe(['page' => 1])
        ->and($successBody['http_code'])->toBe(200)
        ->and($successBody['timestamp'])->toBeString()
        ->and($successBody)->not->toHaveKey('status')
        ->and($successBody)->not->toHaveKey('data');

    $error = $responder->validationError(['field' => ['Invalid']], 'Custom error');
    $errorBody = $error->getData(true);

    expect($errorBody['state'])->toBe('error')
        ->and($errorBody['msg'])->toBe('Custom error')
        ->and($errorBody['failures'])->toBe(['field' => ['Invalid']])
        ->and($errorBody['http_code'])->toBe(422)
        ->and($errorBody['timestamp'])->toBeString()
        ->and($errorBody)->not->toHaveKey('errors');
});

it('registers publishable config under the api-responder-config tag', function (): void {
    $paths = ApiResponderServiceProvider::pathsToPublish(
        ApiResponderServiceProvider::class,
        'api-responder-config',
    );

    expect($paths)->not->toBeEmpty()
        ->and(array_values($paths))->toContain(config_path('api-responder.php'));
});

it('renders ValidationException, ModelNotFoundException, AuthenticationException, AuthorizationException, and HttpException consistently', function (): void {
    $request = Request::create('/api/test', 'GET');

    $validator = Validator::make(['email' => 'not-an-email'], ['email' => ['required', 'email']]);
    $validationException = new ValidationException($validator);
    $validationResponse = ApiExceptionHandler::render($validationException, $request);

    expect($validationResponse->getStatusCode())->toBe(422)
        ->and($validationResponse->getData(true)['status'])->toBe('error')
        ->and($validationResponse->getData(true)['errors'])->toHaveKey('email');

    $modelNotFound = (new ModelNotFoundException())->setModel('App\\Models\\User', [1]);
    $modelNotFoundResponse = ApiExceptionHandler::render($modelNotFound, $request);

    expect($modelNotFoundResponse->getStatusCode())->toBe(404)
        ->and($modelNotFoundResponse->getData(true))->toBe([
            'status' => 'error',
            'message' => 'Resource not found',
        ]);

    $authException = new AuthenticationException('Token expired');
    $authResponse = ApiExceptionHandler::render($authException, $request);

    expect($authResponse->getStatusCode())->toBe(401)
        ->and($authResponse->getData(true))->toBe([
            'status' => 'error',
            'message' => 'Token expired',
        ]);

    $authzException = new AuthorizationException('Cannot edit resource');
    $authzResponse = ApiExceptionHandler::render($authzException, $request);

    expect($authzResponse->getStatusCode())->toBe(403)
        ->and($authzResponse->getData(true))->toBe([
            'status' => 'error',
            'message' => 'Cannot edit resource',
        ]);

    $httpException = new HttpException(429, 'Too many requests', headers: ['Retry-After' => '60']);
    $httpResponse = ApiExceptionHandler::render($httpException, $request);

    expect($httpResponse->getStatusCode())->toBe(429)
        ->and($httpResponse->headers->get('Retry-After'))->toBe('60')
        ->and($httpResponse->getData(true))->toBe([
            'status' => 'error',
            'message' => 'Too many requests',
        ]);

    $preparedNotFound = new NotFoundHttpException('', $modelNotFound);
    expect(ApiExceptionHandler::render($preparedNotFound, $request)->getStatusCode())->toBe(404);

    $preparedForbidden = new AccessDeniedHttpException('', $authzException);
    expect(ApiExceptionHandler::render($preparedForbidden, $request)->getStatusCode())->toBe(403);
    expect(ApiExceptionHandler::render($preparedForbidden, $request)->getData(true)['message'])
        ->toBe('Cannot edit resource');
});

it('renders unexpected Throwables safely based on app.debug configuration', function (): void {
    $request = Request::create('/api/crash', 'GET');
    $exception = new RuntimeException('Sensitive database connection string');

    Config::set('app.debug', false);
    $prodResponse = ApiExceptionHandler::render($exception, $request);

    expect($prodResponse->getStatusCode())->toBe(500)
        ->and($prodResponse->getData(true))->toBe([
            'status' => 'error',
            'message' => 'Internal server error',
        ]);

    Config::set('app.debug', true);
    $debugResponse = ApiExceptionHandler::render($exception, $request);

    expect($debugResponse->getStatusCode())->toBe(500)
        ->and($debugResponse->getData(true))->toBe([
            'status' => 'error',
            'message' => 'Sensitive database connection string',
        ]);
});

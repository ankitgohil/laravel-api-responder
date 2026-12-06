<?php

declare(strict_types=1);

namespace Ankitgohil\LaravelApiResponder;

use Illuminate\Routing\ResponseFactory;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\ServiceProvider;

class ApiResponderServiceProvider extends ServiceProvider
{
    /**
     * Register package services and merge configuration.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/api-responder.php',
            'api-responder',
        );

        $this->app->singleton(ApiResponder::class, fn (): ApiResponder => new ApiResponder());
    }

    /**
     * Bootstrap package resources and Response macros.
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/api-responder.php' => config_path('api-responder.php'),
        ], 'api-responder-config');

        $this->registerResponseMacros();
    }

    /**
     * Register standardized API response macros on Laravel's ResponseFactory.
     */
    private function registerResponseMacros(): void
    {
        $macros = [
            'apiSuccess' => 'success',
            'apiCreated' => 'created',
            'apiNoContent' => 'noContent',
            'apiError' => 'error',
            'apiValidationError' => 'validationError',
            'apiUnauthorized' => 'unauthorized',
            'apiForbidden' => 'forbidden',
            'apiNotFound' => 'notFound',
            'apiPaginated' => 'paginated',
            'success' => 'success',
            'created' => 'created',
            'error' => 'error',
            'validationError' => 'validationError',
            'unauthorized' => 'unauthorized',
            'forbidden' => 'forbidden',
            'notFound' => 'notFound',
            'paginated' => 'paginated',
        ];

        foreach ($macros as $macroName => $responderMethod) {
            if (method_exists(ResponseFactory::class, $macroName)) {
                continue;
            }

            Response::macro($macroName, fn (mixed ...$args) => app(ApiResponder::class)->{$responderMethod}(...$args));
        }
    }
}

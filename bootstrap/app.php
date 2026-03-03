<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                // Handle Validation Exceptions
                if ($e instanceof ValidationException) {
                    return response()->json(
                        [
                            'status'  => 'Error',
                            'message' => 'Validation Error',
                            'errors'  => $e->errors(),
                        ],
                        422
                    );
                }

                // Handle Auth Exceptions
                if ($e instanceof AuthenticationException) {
                    return response() ->json(
                        [
                            'status' => 'Error',
                            'message' => 'Unauthenticated',
                            'errors' => [],
                        ],
                        401,
                    );
                }

                //Handle Authorization Exceptions
                if ($e instanceof AuthorizationException) {
                    return response()->json(
                        [
                            'status' => 'Error',
                            'message' => 'Unauthorized',
                            'errors' => [],
                        ],
                        403,
                    );
                }

              //falback to 500
                return response()->json(
                    [
                        'status' => 'Error',
                        'message' => $e->getMessage() ?: 'Internal Server Error',
                        'errors' => [],
                    ],
                    $e->getCode() ?: 500,
                );
            }
        });
    })
    ->create();
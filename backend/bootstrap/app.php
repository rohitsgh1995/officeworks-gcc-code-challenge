<?php

use App\Catalogue\Exceptions\CatalogueUnavailableException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // This app only serves JSON; never fall back to an HTML error page.
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => true);

        $exceptions->render(fn (CatalogueUnavailableException $e): JsonResponse => response()->json([
            'message' => 'The catalogue is temporarily unavailable. Please try again shortly.',
        ], 503));
    })->create();

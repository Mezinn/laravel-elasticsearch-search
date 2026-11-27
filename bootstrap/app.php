<?php

declare(strict_types=1);

use App\Shared\Domain\InvalidValue;
use Elastic\Transport\Exception\NoNodeAvailableException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(static function (Middleware $middleware): void {
        //
    })
    ->withExceptions(static function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(static fn (Request $request): bool => $request->is('api/*') || $request->expectsJson());

        $exceptions->render(static fn (InvalidValue $e): JsonResponse => new JsonResponse(['message' => $e->getMessage()], 422));

        // Search being down is an expected failure mode, not a 500 with a stack trace.
        $exceptions->render(static fn (NoNodeAvailableException $e): JsonResponse => new JsonResponse(
            ['message' => 'Search is temporarily unavailable.'],
            503,
            ['Retry-After' => '5'],
        ));
    })
    ->create()
    ->useAppPath(dirname(__DIR__).'/src');

<?php

use App\Utils\Helper;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The API has no login page: guests get a 401 even without an Accept header.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $wantsJson = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($wantsJson);

        // Returning null lets web pages fall back to Laravel's redirects and error pages.
        $exceptions->render(function (ValidationException $e, Request $request) use ($wantsJson) {
            return $wantsJson($request) ? Helper::ApiResponse($e->getMessage(), $e->errors(), 422, false) : null;
        });

        $exceptions->render(function (ModelNotFoundException $e, Request $request) use ($wantsJson) {
            return $wantsJson($request) ? Helper::ApiResponse('data not found', null, 404, false) : null;
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($wantsJson) {
            return $wantsJson($request) ? Helper::ApiResponse($e->getMessage(), null, 404, false) : null;
        });
    })->create();

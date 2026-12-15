<?php

declare(strict_types=1);

use App\Http\Middleware\Authenticate;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ThrottleRequests;
use App\Support\Exceptions\HttpException;
use App\Support\Exceptions\ValidationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

if (! defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'auth' => Authenticate::class,
            'guest' => RedirectIfAuthenticated::class,
            'role' => EnsureRole::class,
            'throttle' => ThrottleRequests::class,
        ]);

        $middleware->validateCsrfTokens();

        // Baseline security headers on every response (HSTS, nosniff,
        // referrer policy, clickjacking protection, no X-Powered-By).
        $middleware->append(SecurityHeaders::class);

        // Render terminates TLS at its proxy; trust it so Laravel sees HTTPS
        // (secure cookies, correct https:// URL generation).
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // The portal's legacy exceptions predate the native kernel (they were
        // caught by the legacy router). Reproduce that behaviour here so
        // validation failures flash errors + old input and redirect back
        // instead of bubbling up as 500s.
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'The given data was invalid.',
                    'errors' => $e->errors(),
                ], 422);
            }

            session()->flash('errors', $e->errors());
            session()->flashInput($e->old());

            return redirect()->back();
        });

        // Portal HTTP errors (404/403/405/429) render the branded error page
        // with the exception's real status code, as the old Router did.
        $exceptions->render(function (HttpException $e) {
            $response = response()->view('errors/error', [
                'status' => $e->statusCode,
                'message' => $e->getMessage() !== '' ? $e->getMessage() : 'The request could not be completed.',
                'debug' => (bool) config('app.debug', false),
                'exception' => $e,
            ], $e->statusCode);

            foreach ($e->headers as $name => $value) {
                $response->headers->set($name, $value);
            }

            return $response;
        });
    })->create();

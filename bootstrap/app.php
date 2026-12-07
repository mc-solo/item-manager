<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // An expired session used to show Laravel's bare 419 page.
        // Send the user back to log in instead, with a short
        // explanation. API calls still get a 419 JSON answer.
        // The check is on the 419 status, because Laravel converts
        // the CSRF mismatch into a plain HttpException before the
        // render callbacks run.
        $exceptions->render(function (HttpException $e, $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->is('api/*')) {
                return response()->json(['message' => 'Your session expired. Please log in again.'], 419);
            }

            return redirect()->guest(route('login'))->with('status', 'Your session expired. Please log in again.');
        });
    })->create();

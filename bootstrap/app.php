<?php

use App\Exception\AppException;
use App\Exception\ImportException;
use App\Exception\ValidationBagsException;
use App\Http\Middleware\AddPermissionToRequest;
use App\Http\Middleware\HasChangePasswordAndAccountActive;
use App\Http\Middleware\JwtCookieParser;
use App\Http\Middleware\LogAdminActivity;
use App\Utility\Helper;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Encryption\MissingAppKeyException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Nette\Schema\ValidationException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        //apiPrefix: '',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'jwt.cookie' => JwtCookieParser::class,
            'log.admin.activity' => LogAdminActivity::class,
            'has.change.psd.is.active' => HasChangePasswordAndAccountActive::class,
            'add.perm.to.req'=>AddPermissionToRequest::class
        ])->priority([
            JwtCookieParser::class,
            Authenticate::class
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        /*
        |--------------------------------------------------------------------------
        | Render JSON for API requests
        |--------------------------------------------------------------------------
        |
        | Laravel normally decides whether to return JSON based on the
        | request's Accept header. For an API application, it is usually
        | better to explicitly tell Laravel that API routes expect JSON.
        |
        */

        $exceptions->shouldRenderJsonWhen(
            function (Request $request, Throwable $e): bool {
                return true;
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Helper for Consistent API Responses
        |--------------------------------------------------------------------------
        */

        /*
        |--------------------------------------------------------------------------
        | 1. Application Exception
        |--------------------------------------------------------------------------
        */

        $exceptions->render(function (
            AppException $e,
            Request $request
        ) {

            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return Helper::jsonError($e->getMessage(), 400);
        });

        /*
        |--------------------------------------------------------------------------
        | 2. Validation Exception
        |--------------------------------------------------------------------------
        */

        $exceptions->render(function (ValidationException $e, Request $request) {

            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return Helper::jsonError(
                $e->getMessage() ?? 'Validation error',
                422,
                [
                    /** @disregard */
                    'errors' => $e->errors(),
                ]
            );
        });

        /*
        |--------------------------------------------------------------------------
        | 3. JWT / Unauthorized Exception
        |--------------------------------------------------------------------------
        */

        $exceptions->render(function (
            UnauthorizedHttpException $e,
            Request $request
        ) {

            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return Helper::jsonError(
                'Session Expired. Please Login',
                401
            );
        });

        /*
        |--------------------------------------------------------------------------
        | 4. Unauthenticated
        |--------------------------------------------------------------------------
        */

        $exceptions->render(function (
            AuthenticationException $e,
            Request $request
        ) {

            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return Helper::jsonError(
                'Session Expired. Please Login',
                401
            );
        });

        /*
        |--------------------------------------------------------------------------
        | 5. Model Not Found
        |--------------------------------------------------------------------------
        */

        $exceptions->render(function (
            ModelNotFoundException $e,
            Request $request
        ) {

            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return Helper::jsonError(
                'Invalid Id',
                404
            );
        });

        /*
        |--------------------------------------------------------------------------
        | 6. Route / HTTP 404
        |--------------------------------------------------------------------------
        */

        $exceptions->render(function (
            NotFoundHttpException $e,
            Request $request
        ) {

            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return Helper::jsonError(
                'Invalid Id',
                404
            );
        });

        /*
        |--------------------------------------------------------------------------
        | 7. Method Not Allowed
        |--------------------------------------------------------------------------
        */

        $exceptions->render(function (
            MethodNotAllowedHttpException $e,
            Request $request
        ) {

            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return Helper::jsonError(
                'Method not allowed',
                405
            );
        });

        /*
        |--------------------------------------------------------------------------
        | 8. Too Many Requests
        |--------------------------------------------------------------------------
        */

        $exceptions->render(function (
            TooManyRequestsHttpException $e,
            Request $request
        ) {

            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return Helper::jsonError(
                'Too many requests. Please try again later.',
                429,
                [],
                $e->getHeaders()
            );
        });

        /*
        |--------------------------------------------------------------------------
        | 9. Do Not Report Expected Exceptions
        |--------------------------------------------------------------------------
        |
        | Laravel provides dontReport() specifically for this purpose.
        | This is cleaner than checking instanceof inside report().
        |
        */

        $exceptions->dontReport([
            NotFoundHttpException::class,
            MethodNotAllowedHttpException::class,
            TooManyRequestsHttpException::class,
            ModelNotFoundException::class,
            AuthenticationException::class,
            UnauthorizedHttpException::class,
            MissingAppKeyException::class,
            ValidationException::class,
            ImportException::class,
            AppException::class,
            ValidationBagsException::class,
        ]);

        /*
        |--------------------------------------------------------------------------
        | 10. Log Unhandled Exceptions
        |--------------------------------------------------------------------------
        |
        | Laravel already reports unhandled exceptions through its normal
        | exception handler. We only add our custom logging here.
        |
        */

        $exceptions->report(function (Throwable $e): void {

            Log::error('Unhandled Exception', [
                'exception' => $e,
                'message'   => $e->getMessage(),
                'file'      => $e->getFile(),
                'line'      => $e->getLine(),
                'url'       => request()->fullUrl(),
                'method'    => request()->method(),
            ]);
        });

    })->create();

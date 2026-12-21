<?php

use App\Http\Middleware\ClientLinkHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // Liveness. It skips the database, so an outage there does not restart the pods.
        health: '/up',
        then: function (): void {
            Route::middleware([ClientLinkHeaders::class])->group(__DIR__.'/../routes/shared.php');

            // Readiness: a pod gets traffic only while it can reach the database.
            Route::get('/ready', function () {
                DB::select('select 1');

                return response('ok');
            });
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

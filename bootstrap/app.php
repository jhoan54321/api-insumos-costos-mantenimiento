<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\IsAdministrator;
use App\Http\Middleware\CanRegisterSupplies;
use App\Http\Middleware\CanApproveCosts;
use App\Http\Middleware\CanAuthorizeClosure;
use App\Http\Middleware\CheckMethodPermission;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'is.admin'              => IsAdministrator::class,
            'can.register.supplies' => CanRegisterSupplies::class,
            'can.approve.costs'     => CanApproveCosts::class,
            'can.authorize.closure' => CanAuthorizeClosure::class,
            'check.method'          => CheckMethodPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

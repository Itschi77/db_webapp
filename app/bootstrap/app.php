<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Http\Middleware\AdIdentity;
use App\Http\Middleware\BlockWritesDuringCutover;
use App\Http\Middleware\RequireInvoiceAccess;
use App\Http\Middleware\RequireAdminAccess;
use App\Http\Middleware\RequireRecoveryAccess;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
->withMiddleware(function (Middleware $middleware): void {
    $middleware->trustProxies(at: '*');
    $middleware->append(AdIdentity::class);
    $middleware->append(BlockWritesDuringCutover::class);
    $middleware->alias([
        'invoice.access' => RequireInvoiceAccess::class,
        'admin.access' => RequireAdminAccess::class,
        'recovery.access' => RequireRecoveryAccess::class,
    ]);
})
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

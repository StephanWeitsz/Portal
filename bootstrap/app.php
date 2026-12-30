<?php

use App\Http\Middleware\EnsureCommitteePortfolio;
use App\Http\Middleware\PreventAuthenticatedPageCaching;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Universal\VisitorAnalytics\Http\Middleware\TrackVisitor;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../packages/Finance/src/Routes/payments.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->replace(
            \Illuminate\Http\Middleware\TrustProxies::class,
            \App\Http\Middleware\TrustHttpsProxy::class,
        );

        // The committee tunnel reaches the app through a loopback-only listener.
        if (env('PORTAL_TRUST_LOOPBACK_PROXY', false)) {
            $middleware->trustProxies(at: ['127.0.0.1', '::1']);
        }

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'committee.portfolio' => EnsureCommitteePortfolio::class,
        ]);

        $middleware->appendToGroup('web', \App\Http\Middleware\CheckHouseholdAccess::class);
        $middleware->appendToGroup('web', PreventAuthenticatedPageCaching::class);
        $middleware->appendToGroup('web', TrackVisitor::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();

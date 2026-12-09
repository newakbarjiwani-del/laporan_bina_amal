<?php

use App\Http\Middleware\EnsureAdmfakAccess;
use App\Http\Middleware\EnsureBprsAccess;
use App\Http\Middleware\EnsureKantinAccess;
use App\Http\Middleware\EnsureKasirAccess;
use App\Http\Middleware\EnsureYayasanAccess;
use App\Models\CyberKey;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'yayasan' => EnsureYayasanAccess::class,
            'admfak' => EnsureAdmfakAccess::class,
            'kantin' => EnsureKantinAccess::class,
            'kasir' => EnsureKasirAccess::class,
            'bprs' => EnsureBprsAccess::class,
        ]);

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo(function (Request $request): string {
            $user = $request->user();

            if ($user instanceof CyberKey) {
                if ($user->isYayasan()) {
                    return '/yayasan';
                }

                if ($user->isAdmfak()) {
                    return '/admfak';
                }

                if ($user->isKantin()) {
                    return '/kantin';
                }

                if ($user->isKasir()) {
                    return '/kasir';
                }

                if ($user->isBprs()) {
                    return '/bprs';
                }
            }

            return '/dashboard';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

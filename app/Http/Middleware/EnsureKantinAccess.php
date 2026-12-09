<?php

namespace App\Http\Middleware;

use App\Models\CyberKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureKantinAccess
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof CyberKey || ! $user->isKantin()) {
            abort(403, 'Akses portal kantin hanya untuk akun kantin.');
        }

        View::share('portal', 'kantin');

        return $next($request);
    }
}

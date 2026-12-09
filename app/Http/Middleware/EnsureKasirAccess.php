<?php

namespace App\Http\Middleware;

use App\Models\CyberKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureKasirAccess
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof CyberKey || ! $user->isKasir()) {
            abort(403, 'Akses portal kasir hanya untuk akun kasir.');
        }

        View::share('portal', 'kasir');

        return $next($request);
    }
}

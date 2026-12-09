<?php

namespace App\Http\Middleware;

use App\Models\CyberKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmfakAccess
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof CyberKey || ! $user->isAdmfak()) {
            abort(403, 'Akses portal sekolah hanya untuk akun admfak.');
        }

        View::share('portal', 'admfak');

        return $next($request);
    }
}

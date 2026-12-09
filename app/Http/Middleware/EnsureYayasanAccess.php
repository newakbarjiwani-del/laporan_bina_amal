<?php

namespace App\Http\Middleware;

use App\Models\CyberKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureYayasanAccess
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof CyberKey || ! $user->isYayasan()) {
            abort(403, 'Akses dashboard yayasan hanya untuk akun admyys.');
        }

        View::share('portal', 'yayasan');

        return $next($request);
    }
}

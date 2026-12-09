<?php

namespace App\Http\Middleware;

use App\Models\CyberKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureBprsAccess
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof CyberKey || ! $user->isBprs()) {
            abort(403, 'Akses portal BPRS hanya untuk akun BPRS/BMT.');
        }

        View::share('portal', 'bprs');

        return $next($request);
    }
}
